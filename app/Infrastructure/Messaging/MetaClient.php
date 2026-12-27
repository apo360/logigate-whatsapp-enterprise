<?php

namespace App\Infrastructure\Messaging;

use App\Domain\Messaging\MessagingProvider;
use App\Domain\Messaging\ProviderResult;
use App\Domain\Messaging\TemplateProvider;
use App\Support\SimulationOnly;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

final class MetaClient implements MessagingProvider, TemplateProvider
{
    /** @param list<string> $parameters */
    public function send(string $phoneId, string $version, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $recipient, string $name, string $language, #[\SensitiveParameter] array $parameters): ProviderResult
    {
        SimulationOnly::ensure();
        $components = $parameters === [] ? [] : [['type' => 'body', 'parameters' => array_map(fn (string $value): array => ['type' => 'text', 'text' => $value], $parameters)]];

        return $this->sendComponents($phoneId, $version, $token, $recipient, $name, $language, $components);
    }

    public function sendAuthentication(string $phoneId, string $version, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $recipient, string $name, string $language, #[\SensitiveParameter] string $code): ProviderResult
    {
        SimulationOnly::ensure();
        abort_unless(preg_match('/^[0-9]{8}$/D', $code), 422, 'invalid_otp_material');

        return $this->sendComponents($phoneId, $version, $token, $recipient, $name, $language, [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $code]]], ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => $code]]]]);
    }

    /** @param list<array<string,mixed>> $components */
    private function sendComponents(string $phoneId, string $version, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $recipient, string $name, string $language, #[\SensitiveParameter] array $components): ProviderResult
    {
        try {
            $response = $this->request('post', $phoneId.'/messages', $version, $token, [
                'messaging_product' => 'whatsapp', 'to' => $recipient, 'type' => 'template',
                'template' => ['name' => $name, 'language' => ['code' => $language], 'components' => $components],
            ]);
            $id = $response->json('messages.0.id');
            if ($response->successful() && is_string($id) && strlen($id) <= 512 && $id !== '') {
                return new ProviderResult('accepted', $id);
            }
            $code = $response->json('error.code');

            return new ProviderResult($response->clientError() ? 'rejected' : 'unknown', errorCode: is_int($code) ? (string) $code : 'provider_response');
        } catch (ConnectionException) {
            return new ProviderResult('unknown', errorCode: 'transport_uncertain');
        }
    }

    public function sendText(string $phoneId, string $version, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $recipient, #[\SensitiveParameter] string $body): ProviderResult
    {
        SimulationOnly::ensure();
        try {
            $r = $this->request('post', $phoneId.'/messages', $version, $token, ['messaging_product' => 'whatsapp', 'to' => $recipient, 'type' => 'text', 'text' => ['body' => $body, 'preview_url' => false]]);
            $id = $r->json('messages.0.id');

            return $r->successful() && is_string($id) && strlen($id) > 0 && strlen($id) <= 512 ? new ProviderResult('accepted', $id) : new ProviderResult($r->clientError() ? 'rejected' : 'unknown', errorCode: 'provider_response');
        } catch (ConnectionException) {
            return new ProviderResult('unknown', errorCode: 'transport_uncertain');
        }
    }

    /** @param array<string,mixed> $data
     * @return array{state:string,data:array<string,mixed>} */
    public function templates(string $method, string $waba, string $version, #[\SensitiveParameter] string $token, array $data): array
    {
        SimulationOnly::ensure();
        try {
            $response = $this->request($method, $waba.'/message_templates', $version, $token, $data);
            $body = $response->json();
            $valid = is_array($body) && ($method === 'get' || (is_string($body['id'] ?? null) && preg_match('/^[0-9]+$/D', $body['id'])));

            return ['state' => $response->successful() && $valid ? 'accepted' : ($response->clientError() ? 'rejected' : 'unknown'), 'data' => is_array($body) ? $body : []];
        } catch (ConnectionException) {
            return ['state' => 'unknown', 'data' => []];
        }
    }

    /** @param array<string,mixed> $data */
    public function request(string $method, string $path, string $version, #[\SensitiveParameter] string $token, #[\SensitiveParameter] array $data = []): Response
    {
        SimulationOnly::ensure();
        abort_unless(preg_match('/^v[0-9]+\.[0-9]+$/D', $version) && preg_match('~^[0-9]+/(messages|message_templates)$~D', $path), 422, 'invalid_graph_path');
        $request = Http::withToken($token)->acceptJson()->connectTimeout(3)->timeout(15)->withoutRedirecting();
        $url = 'https://graph.facebook.com/'.$version.'/'.$path;

        return $method === 'get' ? $request->get($url, $data) : $request->post($url, $data);
    }
}
