<?php

namespace App\Infrastructure\Erp;

use App\Domain\Erp\MaterialProvider;
use App\Domain\Erp\MaterialUnavailable;
use App\Domain\Erp\SensitiveMaterial;
use App\Support\ErpEndpoint;
use App\Support\SimulationOnly;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class HttpMaterialProvider implements MaterialProvider
{
    /** @param array<string,mixed> $context */
    public function fetch(string $baseUrl, #[\SensitiveParameter] string $secret, int $keyVersion, array $context): SensitiveMaterial
    {
        SimulationOnly::ensure();
        $raw = json_encode($context, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $nonce = (string) Str::uuid();
        $time = (string) time();
        try {
            $response = Http::withHeaders(['X-WAE-Integration' => $context['integration_id'], 'X-WAE-Event-Id' => $nonce, 'X-WAE-Timestamp' => $time, 'X-WAE-Key-Version' => (string) $keyVersion, 'X-WAE-Signature' => 'sha256='.hash_hmac('sha256', 'material.'.$time.'.'.$nonce.'.'.$raw, $secret)])->acceptJson()->withBody($raw, 'application/json')->connectTimeout(3)->timeout(5)->withoutRedirecting()->post(ErpEndpoint::url($baseUrl, '/api/enterprise/v1/material'));
            if (! $response->successful() || strlen($response->body()) > 8192) {
                throw new MaterialUnavailable('material_rejected');
            }
            $data = $response->json();
            if (! is_array($data) || array_diff(array_keys($data), ['integration_id', 'notification_id', 'attempt', 'epoch', 'material_reference', 'message_id', 'purpose', 'expires_at', 'recipient', 'code', 'parameters']) !== []) {
                throw new MaterialUnavailable('material_invalid');
            }
            foreach (['integration_id', 'notification_id', 'attempt', 'epoch', 'material_reference', 'message_id', 'purpose'] as $key) {
                if (($data[$key] ?? null) !== $context[$key]) {
                    throw new MaterialUnavailable('material_binding_mismatch');
                }
            }
            if (! is_string($data['expires_at'] ?? null) || ! Carbon::parse($data['expires_at'])->isFuture() || Carbon::parse($data['expires_at'])->gt(Carbon::parse($context['expires_at'])) || ! is_string($data['recipient'] ?? null) || ! preg_match('/^[1-9][0-9]{7,14}$/D', $data['recipient'])) {
                throw new MaterialUnavailable('material_expired_or_invalid');
            }
            if ($context['purpose'] === 'authentication') {
                if (! is_string($data['code'] ?? null) || ! preg_match('/^[0-9]{8}$/D', $data['code']) || isset($data['parameters'])) {
                    throw new MaterialUnavailable('material_invalid');
                }

                return new SensitiveMaterial($data['recipient'], $data['code'], []);
            }
            $parameters = $data['parameters'] ?? null;
            if (isset($data['code']) || ! is_array($parameters) || ! array_is_list($parameters) || count($parameters) > 20) {
                throw new MaterialUnavailable('material_invalid');
            }
            foreach ($parameters as $p) {
                if (! is_string($p) || strlen($p) > 1024) {
                    throw new MaterialUnavailable('material_invalid');
                }
            }

            return new SensitiveMaterial($data['recipient'], null, $parameters);
        } catch (MaterialUnavailable $e) {
            throw $e;
        } catch (\Throwable) {
            throw new MaterialUnavailable;
        }
    }
}
