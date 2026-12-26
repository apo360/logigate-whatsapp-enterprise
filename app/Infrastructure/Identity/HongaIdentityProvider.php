<?php

namespace App\Infrastructure\Identity;

use App\Domain\Identity\CentralAccount;
use App\Domain\Identity\CentralIdentityProvider;
use App\Domain\Identity\CentralLogin;
use App\Domain\Identity\CentralUnavailable;
use App\Domain\Identity\IdentityRejected;
use Illuminate\Support\Facades\Http;

final class HongaIdentityProvider implements CentralIdentityProvider
{
    private function base(): string
    {
        $url = rtrim((string) config('central.url'), '/');
        $parts = parse_url($url);
        $local = app()->environment(['local', 'testing']) && in_array($parts['host'] ?? '', ['127.0.0.1', 'localhost', '[::1]'], true);
        if (! config('central.enabled') || ! config('central.client_id') || ! config('central.client_secret')
            || ! is_array($parts) || empty($parts['host']) || (isset($parts['user']) || isset($parts['pass'])) || isset($parts['query']) || isset($parts['fragment'])
            || (($parts['scheme'] ?? '') !== 'https' && ! ($local && ($parts['scheme'] ?? '') === 'http'))) {
            throw new CentralUnavailable;
        }

        return $url;
    }

    private function redirectUri(): string
    {
        return (string) (config('central.redirect_uri') ?: rtrim((string) config('app.url'), '/').'/auth/central/callback');
    }

    public function authorizationUrl(string $state, #[\SensitiveParameter] string $verifier): string
    {
        return $this->base().'/oauth/authorize?'.http_build_query([
            'response_type' => 'code', 'client_id' => config('central.client_id'), 'redirect_uri' => $this->redirectUri(),
            'state' => $state, 'code_challenge_method' => 'S256',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
        ]);
    }

    public function exchange(#[\SensitiveParameter] string $code, #[\SensitiveParameter] string $verifier): CentralLogin
    {
        $data = $this->request('/oauth/token', [
            'grant_type' => 'authorization_code', 'code' => $code, 'code_verifier' => $verifier,
            'client_id' => config('central.client_id'), 'client_secret' => config('central.client_secret'), 'redirect_uri' => $this->redirectUri(),
        ]);
        if (! is_string($data['access_token'] ?? null) || $data['access_token'] === '' || strlen($data['access_token']) > 8192
            || ($data['token_type'] ?? null) !== 'Bearer' || ! is_int($data['expires_in'] ?? null) || $data['expires_in'] < 1 || $data['expires_in'] > 86400
            || (! is_null($data['honga_session_id'] ?? null) && (! is_string($data['honga_session_id']) || strlen($data['honga_session_id']) > 100))) {
            throw new IdentityRejected;
        }

        return new CentralLogin($this->account($data['user'] ?? null), $data['access_token'], $data['expires_in'], $data['honga_session_id'] ?? null);
    }

    public function validate(#[\SensitiveParameter] string $token): CentralAccount
    {
        $data = $this->request('/api/v1/auth/validate', [], $token);
        if (($data['valid'] ?? null) !== true) {
            throw new IdentityRejected;
        }

        return $this->account($data['user'] ?? null);
    }

    public function registerSession(#[\SensitiveParameter] string $token, string $centralId, string $clientId): void
    {
        $data = $this->request('/api/v1/auth/sessions', ['honga_session_id' => $centralId, 'client_session_id' => $clientId], $token);
        if (($data['estado'] ?? null) !== 'ok') {
            throw new IdentityRejected;
        }
    }

    public function revoke(#[\SensitiveParameter] string $token): void
    {
        $this->request('/api/v1/auth/revoke', [], $token);
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function request(string $path, #[\SensitiveParameter] array $data, #[\SensitiveParameter] ?string $token = null): array
    {
        $url = $this->base().$path;
        try {
            $request = Http::acceptJson()->connectTimeout(3)->timeout(10)->withoutRedirecting();
            $response = $token === null ? $request->asForm()->post($url, $data) : $request->withToken($token)->post($url, $data);
        } catch (\Throwable) {
            throw new CentralUnavailable;
        }
        if (in_array($response->status(), [400, 401, 403], true)) {
            throw new IdentityRejected;
        }
        if (! $response->successful() || ! is_array($response->json())) {
            throw new CentralUnavailable;
        }

        return $response->json();
    }

    private function account(mixed $data): CentralAccount
    {
        if (! is_array($data) || (! is_int($data['id'] ?? null) && ! is_string($data['id'] ?? null))
            || ! preg_match('/^[1-9][0-9]{0,19}$/D', (string) $data['id']) || ! is_string($data['nome'] ?? null) || trim($data['nome']) === '' || strlen($data['nome']) > 255
            || (! is_null($data['email'] ?? null) && (! is_string($data['email']) || strlen($data['email']) > 255 || ! filter_var($data['email'], FILTER_VALIDATE_EMAIL)))) {
            throw new IdentityRejected;
        }

        return new CentralAccount((string) $data['id'], $data['nome'], $data['email'] ?? null);
    }
}
