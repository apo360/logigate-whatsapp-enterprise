<?php

namespace Tests\Support;

use App\Application\Crm\Crm;
use App\Application\Inbox\DispatchReply;
use App\Application\Inbox\Replies;
use App\Application\Messaging\Templates;
use App\Application\Support\ServiceDesk;
use App\Models\BusinessAccount;
use App\Models\Contact;
use App\Models\ConversationReply;
use App\Models\CrmStage;
use App\Models\QuickReply;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Test-only browser fixture. Never registered in production routes/providers. */
final class InterfaceDemoFixture extends OperationsTestCase
{
    private array $catalog = [];

    private string $origin = 'http://127.0.0.1:8011';

    public function fixture(): void {}

    public function boot(): void
    {
        parent::setUp();
        $this->withVite();
        $this->origin = getenv('WAE_DEMO_ORIGIN') ?: 'http://127.0.0.1:8011';
        abort_unless(in_array($this->origin, ['http://127.0.0.1:8011', 'http://127.0.0.1:8012'], true), 403);
        URL::forceRootUrl($this->origin);
        config(['app.url' => $this->origin, 'session.secure' => false, 'session.domain' => null]);
        if (getenv('WAE_DEMO_PROFILE') === 'meta-review') {
            config(['platform.review_label' => 'META TEST · SEM ENVIOS']);
        }
        $this->tenant->update(['name' => 'Logigate · Demonstração']);
        $this->actor->update(['name' => 'Ana Martins (demo)']);
        $this->sender->update(['name' => 'Atendimento comercial', 'phone_e164' => '+15550000002']);
        [$account,$number] = $this->channel($this->tenant, 'Apoio ao cliente');
        $account->update(['name' => 'Logigate Business · Teste']);
        $number->update(['phone_e164' => '+15550000003']);
        BusinessAccount::findOrFail($this->sender->business_account_id)->update(['name' => 'Logigate · Comercial']);
        $department = $this->department();
        $department->update(['name' => 'Comercial']);
        $operator = $this->member();
        $operator->update(['name' => 'Paulo Silva (demo)']);
        $member = app(ServiceDesk::class)->operator($this->actor, $department, $operator, [$this->sender->id]);
        app(ServiceDesk::class)->availability($operator, $member->id, true);
        $peer = $this->member();
        $peer->update(['name' => 'Inês Lopes (demo)']);
        $peerMember = app(ServiceDesk::class)->operator($this->actor, $department, $peer, [$this->sender->id]);
        app(ServiceDesk::class)->availability($peer, $peerMember->id, true);
        $crm = app(Crm::class);
        foreach ([['Ana Costa (demo)', '15550000011', 'Gostaria de saber mais sobre o serviço de acompanhamento.'], ['Manuel Dias (demo)', '15550000012', 'Podem confirmar o estado do meu pedido?'], ['Sofia Mendes (demo)', '15550000013', 'Obrigada pelo atendimento. Aguardo a proposta.']] as $i => [$name,$phone,$text]) {
            $c = $this->receive($text, 'wamid.DemoInbound'.$i, now()->subMinutes(12 - $i)->timestamp, $phone);
            $contact = Contact::findOrFail($c->contact_id);
            $contact->update(['name' => $name, 'tags' => [$i === 0 ? 'interessado' : 'cliente']]);
            app(ServiceDesk::class)->move($this->actor, $c->public_id, $c->version, 'queue', $department->id);
            if ($i === 0) {
                app(Replies::class)->note($this->actor, $c->public_id, 'Cliente interessado no plano empresarial. Preparar proposta personalizada.');
            }
            $crm->lead($this->actor, $contact->public_id, ['Plano empresarial', 'Acompanhamento de pedido', 'Renovação de serviço'][$i]);
        }
        $pipeline = $crm->pipeline($this->actor, 'Funil comercial', [['name' => 'Qualificação', 'probability' => 20], ['name' => 'Proposta enviada', 'probability' => 60], ['name' => 'Decisão', 'probability' => 90]]);
        foreach (Contact::get() as $i => $contact) {
            $opportunity = $crm->opportunity($this->actor, ['contact' => $contact->public_id, 'pipeline' => $pipeline->public_id, 'title' => ['Plano empresarial · Ana', 'Serviço de acompanhamento', 'Renovação anual'][$i], 'amount_cents' => [15000000, 4500000, 9000000][$i], 'currency' => 'AOA']);
            if ($i > 0) {
                $stage = CrmStage::where('crm_pipeline_id', $pipeline->id)->where('position', $i)->firstOrFail();
                $crm->move($this->actor, $opportunity->public_id, $stage->public_id, $opportunity->version);
            }
            $crm->activity($this->actor, ['contact' => $contact->public_id, 'assigned_user_id' => $this->actor->id, 'kind' => 'task', 'subject' => ['Enviar proposta comercial', 'Confirmar documentação', 'Agendar reunião'][$i], 'due_at' => now()->addDays($i + 1)]);
        }
        QuickReply::create(['name' => 'Saudação', 'body' => 'Olá! Obrigado pelo contacto. Como podemos ajudar?']);
        QuickReply::create(['name' => 'Acompanhamento', 'body' => 'Estamos a acompanhar o seu pedido. Partilharemos uma actualização em breve.']);
        $this->catalog = [
            ['id' => '800001', 'name' => 'actualizacao_pedido', 'language' => 'pt_PT', 'category' => 'UTILITY', 'status' => 'APPROVED', 'components' => [['type' => 'BODY', 'text' => 'Olá {{1}}, o seu pedido {{2}} está disponível para consulta. Obrigado pela preferência.']]],
            ['id' => '800002', 'name' => 'boas_vindas', 'language' => 'pt_PT', 'category' => 'MARKETING', 'status' => 'APPROVED', 'components' => [['type' => 'BODY', 'text' => 'Bem-vindo à Logigate, {{1}}. Conheça as soluções que preparámos para a sua empresa.']]],
            ['id' => '800003', 'name' => 'codigo_acesso', 'language' => 'pt_PT', 'category' => 'AUTHENTICATION', 'status' => 'APPROVED', 'components' => [['type' => 'BODY', 'text' => 'O seu código de acesso é {{1}}. Não partilhe este código.'], ['type' => 'BUTTONS', 'buttons' => [['type' => 'OTP', 'otp_type' => 'COPY_CODE', 'text' => 'Copiar código']]]]],
            ['id' => '800004', 'name' => 'order_update', 'language' => 'en_US', 'category' => 'UTILITY', 'status' => 'PENDING', 'components' => [['type' => 'BODY', 'text' => 'Hello {{1}}, your order is ready.']]],
            ['id' => '800005', 'name' => 'oferta_especial', 'language' => 'pt_PT', 'category' => 'MARKETING', 'status' => 'REJECTED', 'rejected_reason' => 'Motivo fictício: rever a classificação e a clareza da mensagem.', 'components' => [['type' => 'BODY', 'text' => 'Consulte as condições da nossa oferta empresarial.']]],
        ];
        $this->installHttp();
        app(Templates::class)->sync($this->sender);
        $this->organization('Empresa Beta · Demo', $this->actor);
        $this->signIn($this->actor, $this->tenant);
        $this->installHttp();
    }

    private function installHttp(): void
    {
        $this->fakeHttp(['*' => function ($request) {
            if (str_starts_with($request->url(), 'https://central.example.test/')) {
                return Http::response(['valid' => true, 'user' => ['id' => $this->actor->subject, 'nome' => $this->actor->name, 'email' => $this->actor->email]]);
            }
            if (! str_starts_with($request->url(), 'https://graph.facebook.com/')) {
                throw new \RuntimeException('Destination refused');
            }
            if (str_contains($request->url(), '/message_templates')) {
                if ($request->method() === 'POST') {
                    $payload = $request->data();
                    $id = (string) (800000 + count($this->catalog) + 1);
                    $this->catalog[] = ['id' => $id, 'name' => $payload['name'], 'language' => $payload['language'], 'category' => $payload['category'], 'status' => 'PENDING', 'components' => $payload['components']];

                    return Http::response(['id' => $id, 'status' => 'PENDING']);
                }

                return Http::response(['data' => $this->catalog]);
            }

            return Http::response(['messages' => [['id' => 'wamid.Demo'.bin2hex(random_bytes(8))]]]);
        }]);
    }

    public function browser(array $command): array
    {
        $engine = app('view.engine.resolver')->resolve('blade');
        $engine->forgetCompiledOrNotExpired();
        $headers = ['HTTP_HOST' => parse_url($this->origin, PHP_URL_HOST).':'.parse_url($this->origin, PHP_URL_PORT), 'SERVER_NAME' => '127.0.0.1', 'SERVER_PORT' => parse_url($this->origin, PHP_URL_PORT)];
        foreach ($command['headers'] ?? [] as $name => $value) {
            $key = strtoupper(str_replace('-', '_', $name));
            if ($key !== 'COOKIE') {
                $headers[in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true) ? $key : 'HTTP_'.$key] = $value;
            }
        }
        $method = $command['method'];
        $body = $command['body'] ?? '';
        $parameters = [];
        if (str_contains($headers['CONTENT_TYPE'] ?? '', 'application/x-www-form-urlencoded')) {
            parse_str($body, $parameters);
        }
        $result = $this->call($method, $command['path'], $parameters, $this->prepareCookiesForRequest(), [], $headers, $body);
        $response = $result->baseResponse;
        $content = $response instanceof BinaryFileResponse ? file_get_contents($response->getFile()->getPathname()) : $response->getContent();
        // Apply only already-queued fictional replies. No outbound socket is possible.
        app(TenantContext::class)->run($this->tenant->id, function (): void {
            foreach (ConversationReply::where('state', 'queued')->get() as $reply) {
                app(DispatchReply::class)->handle($this->tenant->id, $reply->id);
            }
        });

        return ['status' => $response->getStatusCode(), 'headers' => $response->headers->all(), 'body' => base64_encode((string) $content)];
    }
}
