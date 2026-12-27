<?php

namespace App\Application\Messaging;

use App\Domain\Messaging\TemplateProvider;
use App\Models\BusinessAccount;
use App\Models\ChannelAccount;
use App\Models\ChannelCredential;
use App\Models\MessageTemplate;
use App\Models\TemplateOperation;
use App\Models\TemplateVersion;
use App\Support\SimulationOnly;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class Templates
{
    public function __construct(private TemplateProvider $provider, private Connections $connections) {}

    /**
     * @return array{templates:int,next_cursor:?string} */
    public function sync(ChannelAccount $channel, ?string $cursor = null): array
    {
        SimulationOnly::ensure();
        abort_if($cursor !== null && (strlen($cursor) > 1024 || preg_match('/[\x00-\x1f]/', $cursor)), 422, 'invalid_cursor');
        $connection = $this->connections->current($channel);
        $result = $this->provider->templates('get', $connection->waba_id, $connection->graph_version, ChannelCredential::findOrFail($connection->channel_credential_id)->access_token,
            array_filter(['limit' => 50, 'fields' => 'id,name,language,category,status,components,rejected_reason', 'after' => $cursor], fn ($v) => $v !== null));
        abort_unless($result['state'] === 'accepted', 503, 'template_sync_unavailable');
        $data = $result['data'];
        $rows = $data['data'] ?? null;
        abort_unless(is_array($rows) && array_is_list($rows) && count($rows) <= 100, 502, 'invalid_template_page');
        $validated = [];
        foreach ($rows as $row) {
            abort_unless(is_array($row), 502, 'invalid_template');
            $validated[] = $this->definition($row);
        }
        $next = data_get($data, 'paging.cursors.after');
        if (! isset($data['paging']['next'])) {
            $next = null;
        }
        abort_unless($next === null || (is_string($next) && strlen($next) <= 1024 && ! preg_match('/[\x00-\x1f]/', $next)), 502, 'invalid_cursor');
        DB::transaction(function () use ($validated, $channel): void {
            BusinessAccount::whereKey($channel->business_account_id)->lockForUpdate()->firstOrFail();
            foreach ($validated as $row) {
                $this->record($channel, $row);
            }
        });

        // Nunca seguir paging.next: contém URL e pode conter um token.
        return ['templates' => count($rows), 'next_cursor' => $next];
    }

    /** @param array<string,mixed> $input */
    public function create(ChannelAccount $channel, array $input): TemplateOperation
    {
        SimulationOnly::ensure();
        abort_unless(DB::transactionLevel() === 0, 503, 'template_creation_requires_committed_intent');
        $data = Validator::make($input, [
            'name' => ['required', 'regex:/^[a-z][a-z0-9_]{0,127}$/D'], 'language' => ['required', 'regex:/^[a-z]{2,3}(?:_[A-Z]{2})?$/D'],
            'body' => ['required', 'string', 'max:1024'],
            'category' => ['sometimes', 'in:UTILITY,MARKETING'], 'examples' => ['sometimes', 'array', 'list', 'max:20'], 'examples.*' => ['required', 'string', 'max:256'],
        ])->validate();
        $connection = $this->connections->current($channel);
        $payload = ['name' => $data['name'], 'language' => $data['language'], 'category' => $data['category'] ?? 'UTILITY', 'components' => [['type' => 'BODY', 'text' => $data['body']]]];
        $examples = $data['examples'] ?? [];
        abort_if(str_contains($data['body'], '{{') && $examples === [], 422, 'template_examples_required');
        $this->validateParameters(new TemplateVersion(['components' => $payload['components']]), $examples);
        if ($examples !== []) {
            $payload['components'][0]['example'] = ['body_text' => [$examples]];
        }
        $fingerprint = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
        $operation = DB::transaction(function () use ($channel, $connection, $data, $fingerprint): TemplateOperation {
            BusinessAccount::whereKey($channel->business_account_id)->lockForUpdate()->firstOrFail();
            // Abrange rotações de credencial: não repetir POST com uma conexão nova.
            $existing = TemplateOperation::where('business_account_id', $channel->business_account_id)->where('name', $data['name'])->where('language', $data['language'])->first();
            if ($existing) {
                abort_unless(hash_equals($existing->fingerprint, $fingerprint), 409, 'template_operation_conflict');

                return $existing;
            }

            return TemplateOperation::create(['business_account_id' => $channel->business_account_id, 'channel_connection_id' => $connection->id, 'name' => $data['name'], 'language' => $data['language'], 'fingerprint' => $fingerprint, 'state' => 'submitting']);
        });
        if (! $operation->wasRecentlyCreated) {
            return $operation;
        }
        try {
            $result = $this->provider->templates('post', $connection->waba_id, $connection->graph_version, ChannelCredential::findOrFail($connection->channel_credential_id)->access_token, $payload);
            $operation->update(['state' => $result['state'], 'error_code' => $result['state'] === 'accepted' ? null : 'provider_response']);
        } catch (\Throwable) {
            $operation->update(['state' => 'unknown', 'error_code' => 'transport_uncertain']);
        }

        return $operation->refresh();
    }

    /** @param array<string,mixed> $row
     * @return array<string,mixed> */
    private function definition(array $row): array
    {
        abort_if(Validator::make($row, [
            'id' => ['required', 'regex:/^[0-9]{1,64}$/D'], 'name' => ['required', 'regex:/^[a-z][a-z0-9_]{0,127}$/D'],
            'language' => ['required', 'regex:/^[a-z]{2,3}(?:_[A-Z]{2})?$/D'], 'category' => ['required', 'in:UTILITY,MARKETING,AUTHENTICATION'],
            'status' => ['required', 'string', 'max:32', 'regex:/^[A-Z_]+$/D'], 'components' => ['required', 'array', 'max:20'], 'rejected_reason' => ['nullable', 'string', 'max:1000'],
        ])->fails(), 502, 'invalid_template');
        $result = array_intersect_key($row, array_flip(['id', 'name', 'language', 'category', 'status', 'components', 'rejected_reason']));
        $result['id'] = (string) $result['id'];
        abort_if(strlen(json_encode($result, JSON_THROW_ON_ERROR)) > 32768, 502, 'template_too_large');

        return $result;
    }

    /** @param array<string,mixed> $row */
    private function record(ChannelAccount $channel, array $row): void
    {
        $template = MessageTemplate::firstOrCreate(['business_account_id' => $channel->business_account_id, 'name' => $row['name'], 'language' => $row['language']], ['revision' => 0]);
        $hash = hash('sha256', json_encode($this->canonical($row), JSON_THROW_ON_ERROR));
        $current = TemplateVersion::where('message_template_id', $template->id)->where('revision', $template->revision)->first();
        if ($current && hash_equals($current->definition_hash, $hash)) {
            return;
        }
        $template->increment('revision');
        $template->refresh();
        TemplateVersion::create(['message_template_id' => $template->id, 'revision' => $template->revision, 'external_id' => $row['id'], 'category' => $row['category'], 'status' => $row['status'], 'components' => $row['components'], 'definition_hash' => $hash, 'rejection_reason' => $row['rejected_reason'] ?? null]);
    }

    public function sendable(MessageTemplate $template): TemplateVersion
    {
        $version = TemplateVersion::where('message_template_id', $template->id)->where('revision', $template->revision)->firstOrFail();
        abort_unless($version->status === 'APPROVED' && $version->category === 'UTILITY', 422, 'template_not_sendable');
        $components = $version->components;
        abort_unless(count($components) === 1 && ($components[0]['type'] ?? null) === 'BODY' && is_string($components[0]['text'] ?? null), 422, 'unsupported_template_components');

        return $version;
    }

    /** @param list<string> $parameters */
    public function validateParameters(TemplateVersion $version, array $parameters): void
    {
        $remaining = preg_replace('/\{\{[1-9][0-9]*\}\}/', '', $version->components[0]['text']);
        abort_if($remaining === null || str_contains($remaining, '{{') || str_contains($remaining, '}}'), 422, 'unsupported_template_parameters');
        preg_match_all('/\{\{([0-9]+)\}\}/', $version->components[0]['text'], $matches);
        $indexes = array_values(array_unique(array_map('intval', $matches[1])));
        sort($indexes);
        abort_unless($indexes === ($indexes === [] ? [] : range(1, count($indexes))) && count($parameters) === count($indexes), 422, 'template_parameter_mismatch');
    }

    /** @param array<array-key,mixed> $data
     * @return array<array-key,mixed> */
    private function canonical(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->canonical($value);
            }
        }
        if (! array_is_list($data)) {
            ksort($data);
        }

        return $data;
    }
}
