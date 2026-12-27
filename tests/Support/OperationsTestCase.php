<?php

namespace Tests\Support;

use App\Application\Campaigns\Campaigns;
use App\Application\Crm\Crm;
use App\Application\Inbox\InboundMessages;
use App\Application\Messaging\Templates;
use App\Application\Support\ServiceDesk;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Department;
use App\Models\Membership;
use App\Models\MessageTemplate;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;

abstract class OperationsTestCase extends MessagingTestCase
{
    protected function incoming(string $text = 'Mensagem ficticia', string $id = 'wamid.Inbound001', ?int $timestamp = null, string $from = '15550000002', array $replace = []): array
    {
        return ['object' => 'whatsapp_business_account', 'entry' => [['id' => $this->connection->waba_id, 'changes' => [['field' => 'messages', 'value' => ['metadata' => ['phone_number_id' => $this->connection->phone_id], 'messages' => [array_replace(['id' => $id, 'from' => $from, 'timestamp' => (string) ($timestamp ?? now()->timestamp), 'type' => 'text', 'text' => ['body' => $text]], $replace)]]]]]]];
    }

    protected function receive(string $text = 'Mensagem ficticia', string $id = 'wamid.Inbound001', ?int $timestamp = null, string $from = '15550000002', array $replace = []): Conversation
    {
        $this->webhook($this->incoming($text, $id, $timestamp, $from, $replace))->assertOk();
        app(InboundMessages::class)->pending();

        return app(TenantContext::class)->run($this->tenant->id, fn () => Conversation::latest('id')->firstOrFail());
    }

    protected function member(string $role = 'operator'): User
    {
        $u = User::create(['issuer' => 'honga-yetu', 'subject' => (string) random_int(100000, 999999999), 'name' => 'Operador ficticio', 'email' => Str::uuid().'@example.test', 'two_factor_secret' => app(Google2FA::class)->generateSecretKey(32), 'two_factor_confirmed_at' => now(), 'two_factor_version' => 1]);
        Membership::create(['tenant_id' => $this->tenant->id, 'user_id' => $u->id, 'is_active' => true, 'is_owner' => false]);
        app(TenantContext::class)->run($this->tenant->id, fn () => $u->assignRole(Role::where('tenant_id', $this->tenant->id)->where('name', $role)->firstOrFail()));

        return $u;
    }

    protected function contact(string $phone = '15550000003'): Contact
    {
        return app(Crm::class)->contact($this->actor, ['name' => 'Contacto comercial ficticio', 'phone' => $phone, 'tags' => ['interessado'], 'custom_fields' => ['origem' => 'ficticia']]);
    }

    protected function department(): Department
    {
        return app(ServiceDesk::class)->department($this->actor, ['name' => 'Suporte', 'timezone' => 'Africa/Luanda', 'schedule' => ['days' => [1, 2, 3, 4, 5, 6, 7], 'start' => '00:00', 'end' => '23:59'], 'first_response_seconds' => 60, 'resolution_seconds' => 3600]);
    }

    protected function marketTemplate(): MessageTemplate
    {
        $this->fakeHttp(['https://graph.facebook.com/*' => Http::response(['data' => [['id' => '888888', 'name' => 'marketing_notice', 'language' => 'pt_PT', 'category' => 'MARKETING', 'status' => 'APPROVED', 'components' => [['type' => 'BODY', 'text' => 'Ola {{1}}']]]]])]);
        app(Templates::class)->sync($this->sender);
        $t = MessageTemplate::where('name', 'marketing_notice')->firstOrFail();
        $this->fakeHttp(['https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.Campaign001']]])]);

        return $t;
    }

    protected function campaign(?Contact $contact = null, int $budget = 1000): Campaign
    {
        $contact ??= $this->contact();
        $t = $this->marketTemplate();
        $s = app(Crm::class)->segment($this->actor, 'Interessados', ['tag' => 'interessado', 'suppressed' => false]);

        return app(Campaigns::class)->create($this->actor, ['name' => 'Campanha ficticia', 'channel' => $this->sender->public_id, 'segment' => $s->public_id, 'template' => $t->public_id, 'parameters' => ['{{contact.name}}'], 'excluded_contacts' => [], 'budget_cents' => $budget, 'unit_cost_cents' => 10, 'currency' => 'AOA', 'scheduled_at' => now()->subSecond()]);
    }
}
