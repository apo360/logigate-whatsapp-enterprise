<?php

namespace App\Console\Commands;

use App\Models\AuditEvent;
use App\Models\ExternalSession;
use App\Models\Membership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ResetSecondFactor extends Command
{
    protected $signature = 'wae:reset-mfa {subject} {--issuer=honga-yetu} {--reference=} {--confirm-verified}';

    protected $description = 'Recuperar MFA após verificação externa e revogar todas as sessões locais da conta.';

    public function handle(TenantContext $context): int
    {
        if (! $this->option('confirm-verified') || ! is_string($this->option('reference')) || ! preg_match('/^[A-Za-z0-9_-]{3,80}$/D', $this->option('reference'))) {
            $this->error('Confirme a verificação de identidade e indique uma referência de processo válida.');

            return self::FAILURE;
        }
        DB::transaction(function () use ($context): void {
            $user = User::where('issuer', $this->option('issuer'))->where('subject', $this->argument('subject'))->lockForUpdate()->firstOrFail();
            $user->update(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_timestamp' => null, 'two_factor_version' => $user->two_factor_version + 1]);
            ExternalSession::where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            foreach (Membership::where('user_id', $user->id)->pluck('tenant_id') as $tenantId) {
                $context->run((int) $tenantId, fn () => AuditEvent::create(['actor_id' => null, 'event' => 'identity.mfa_reset', 'subject_type' => 'user', 'subject_id' => $user->id, 'metadata' => ['reference' => $this->option('reference')], 'created_at' => now()]));
            }
        });
        $this->info('MFA reposto e sessões locais revogadas. A conta deve entrar novamente pela central.');

        return self::SUCCESS;
    }
}
