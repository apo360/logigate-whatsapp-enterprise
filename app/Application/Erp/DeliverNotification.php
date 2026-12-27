<?php

namespace App\Application\Erp;

use App\Application\Messaging\Templates;
use App\Domain\Erp\MaterialProvider;
use App\Domain\Erp\MaterialUnavailable;
use App\Domain\Messaging\MessagingProvider;
use App\Domain\Messaging\ProviderResult;
use App\Models\ChannelConnection;
use App\Models\ChannelCredential;
use App\Models\ErpCredential;
use App\Models\ErpIntegration;
use App\Models\ErpSubmission;
use App\Models\MessageAttempt;
use App\Models\MessageTemplate;
use App\Models\OutboundMessage;
use App\Models\TemplateVersion;

final class DeliverNotification
{
    public function __construct(private MaterialProvider $materials, private MessagingProvider $provider) {}

    public function send(ErpSubmission $submission, OutboundMessage $message, MessageAttempt $attempt, ChannelConnection $connection, ChannelCredential $metaCredential, MessageTemplate $template): ProviderResult
    {
        $integration = ErpIntegration::findOrFail($submission->erp_integration_id);
        $credential = ErpCredential::findOrFail($submission->erp_credential_id);
        if ($credential->erp_integration_id !== $integration->id || ! in_array('notifications.submit', $credential->scopes, true) || ! $integration->is_active || $integration->dispatch_paused || ! $submission->expires_at->isFuture() || $credential->revoked_at || ($credential->expires_at && ! $credential->expires_at->isFuture())) {
            return new ProviderResult('rejected', errorCode: 'erp_preflight_rejected');
        }
        $version = TemplateVersion::findOrFail($attempt->template_version_id);
        if ($submission->purpose === 'authentication') {
            $components = $version->components;
            $body = array_values(array_filter($components, fn ($c) => ($c['type'] ?? null) === 'BODY'));
            $buttons = array_values(array_filter($components, fn ($c) => ($c['type'] ?? null) === 'BUTTONS'));
            $button = $buttons[0]['buttons'][0] ?? [];
            $copy = (($button['type'] ?? null) === 'OTP' && ($button['otp_type'] ?? null) === 'COPY_CODE') || (($button['type'] ?? null) === 'URL' && str_starts_with($button['url'] ?? '', 'https://www.whatsapp.com/otp/code/'));
            if ($version->category !== 'AUTHENTICATION' || count($body) !== 1 || count($buttons) !== 1 || count($buttons[0]['buttons']) !== 1 || ! $copy) {
                return new ProviderResult('rejected', errorCode: 'unsupported_authentication_template');
            }
        } else {
            app(Templates::class)->sendable($template);
        }
        try {
            $material = $this->materials->fetch($integration->base_url, $credential->shared_secret, $credential->version, ['integration_id' => $integration->public_id, 'notification_id' => $submission->notification_id, 'attempt' => $submission->attempt, 'epoch' => $submission->epoch, 'material_reference' => $submission->material_reference, 'message_id' => $message->public_id, 'purpose' => $submission->purpose, 'expires_at' => $submission->expires_at->toIso8601String()]);
        } catch (MaterialUnavailable $e) {
            return new ProviderResult('rejected', errorCode: $e->failureCode);
        }
        try {
            return $material->consume(function (#[\SensitiveParameter] string $recipient, #[\SensitiveParameter] ?string $code, #[\SensitiveParameter] array $parameters) use ($submission, $connection, $metaCredential, $template, $version): ProviderResult {
                if ($submission->purpose === 'authentication') {
                    if ($code === null) {
                        return new ProviderResult('rejected', errorCode: 'material_invalid');
                    }

                    return $this->provider->sendAuthentication($connection->phone_id, $connection->graph_version, $metaCredential->access_token, $recipient, $template->name, $template->language, $code);
                }
                app(Templates::class)->validateParameters($version, $parameters);

                return $this->provider->send($connection->phone_id, $connection->graph_version, $metaCredential->access_token, $recipient, $template->name, $template->language, $parameters);
            });
        } finally {
            unset($material);
        }
    }
}
