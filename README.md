# Logigate WhatsApp Enterprise

Produto autónomo com os LOTES 01 a 08 implementados e validados localmente. Laravel 12, PHP 8.4.1+, Livewire 3, Blade, Tailwind 3 e Spatie Permission. O ERP e a integração Meta existentes não foram alterados.

## Estado

Disponíveis: fundação modular, identidade central preparada, MFA, empresas/memberships, permissões por tenant e gestão local de contas/números/credenciais cifradas. A integração central é testada com mocks e está desactivada por omissão, à espera de credenciais exclusivas. O vínculo inicial a empresas tem provisionamento manual verificado, sem directório central inventado.

O núcleo Meta está implementado exclusivamente para testes isolados: templates, submissão idempotente, fila/outbox/inbox e estados. Há API/adapter ERP exclusivamente simulados, preparados numa worktree separada, sem aplicação ao ERP original. Inbox, atendimento multioperador, CRM, fluxos e campanhas estão implementados para simulação isolada. Não há envios reais ou caixa de clientes activada. Não é uma release pronta para produção. Ver os [relatórios 05–08](docs/progress/LOTE-08.md), a [operação 05–08](docs/operations/lotes-05-08.md) e o [relatório LOTE 04](docs/progress/LOTE-04.md) e a [operação](docs/operations/lote-04.md).

## Preparação local

Requisitos: PHP 8.4.1+ com extensões indicadas pelo Composer, Node 24 e Composer 2. Os locks fixam a resolução exacta.

1. Executar `composer install` e `npm ci`.
2. Numa instalação nova, criar `.env` a partir **deste** `.env.example`, sem importar ambientes de outros projectos.
3. Apenas numa instalação nova sem APP_KEY, executar `php artisan key:generate` para gerar uma chave exclusiva, nunca versionada. Não substituir um .env existente nem regenerar a chave de uma instalação com segredos cifrados.
4. Criar um ficheiro SQLite vazio em `database/development.sqlite`, caso ainda não exista. Para o schema local, executar `php tools/migrate-local.php`; o executor só aceita este SQLite local.
5. Executar `npm run build` e `php artisan serve --host=127.0.0.1 --port=8010`.

A chave e o SQLite locais são ignorados pelo Git. A porta 8010 evita a porta 8000 documentada para o ERP. O servidor não é iniciado automaticamente por este lote.

## Verificação

`composer check` executa Pint, Larastan/PHPStan e PHPUnit. `npm run build` compila os assets; `composer audit --locked` e `npm audit --audit-level=moderate` verificam advisories. Testes sempre em SQLite **:memory:**; não usar credenciais MySQL do ERP. O bootstrap recusa cache de configuração e substitui ligações herdadas antes de registar providers.

SQLite serve o desenvolvimento inicial e o isolamento dos testes; MySQL é o alvo de persistência empresarial a provisionar separadamente no lote de dados. Os testes em memória não certificam concorrência ou comportamento específico de MySQL.

## Operação e evolução

HTTP de saída pelo cliente Laravel é bloqueado por omissão; email usa array, fila null e broadcasting null. Esta protecção não é uma firewall do sistema operativo. O adapter Meta exige testes com SQLite :memory: isolado e Http::fake; não existe modo real activável por configuração. Os comandos de fila/inbox não são agendados. Não activar OUTBOUND_HTTP_ENABLED sem autorização específica.

Ver [relatório do LOTE 01](docs/progress/LOTE-01.md), [decisões](docs/decisions/ADR-001-foundation.md), [operação](docs/operations/local-development.md), [roadmap](ROADMAP.md) e [segurança](SECURITY.md). Laravel 12 recebe correcções de segurança até 24/02/2027 segundo a fonte oficial consultada; planear actualização antes do lançamento. A escolha da app Meta, o contrato central e a estratégia de transporte OTP continuam pendentes dos lotes próprios.

## Interfaces e demonstração M01–M04

Nova navegação, contas, inbox, CRM e biblioteca de templates: [estado/testes](docs/progress/INTERFACES-M01-M04.md). O harness de [demonstração local](docs/operations/interface-demo.md) abre fixtures em memória sem ligar à Meta. `npm run test:ui` executa os oito percursos Chromium; `npm run record:ui` grava dois ensaios. Os [roteiros de App Review](docs/meta/APP-REVIEW-ROTEIROS.md) distinguem ensaio de evidência final. Não existe activação real nem submissão Meta nesta entrega.

## Perfil Meta Test no Enterprise

O desenvolvimento e os testes decorrem nesta pasta `logigate-whatsapp-enterprise`. O perfil privado usa `storage/app/meta-review/local.env`, `database/meta-review.sqlite` e loopback 8012, sem transportes reais. A antiga pasta de teste foi consolidada e removida. Executar `npm run review:check` e `npm run review:serve`; testes com `npm run review:test:ui`. Ver [operação](docs/operations/meta-test-environment.md) e [relatório](docs/progress/META-TEST-ENVIRONMENT.md). Os activos Meta permanecem por configurar e a preparação não altera o ERP, o Enterprise existente ou callbacks reais.


## Independência do ERP

A aplicação tem Composer, frontend, configuração, chave e base próprios. `config/erp.php` mantém o adapter opcional desactivado; M01–M04 não requerem registos, credenciais ou disponibilidade do Aduaneiro. A identidade central Honga Yetu é um serviço separado, com contrato e credenciais próprios por configurar; não corresponde ao ERP. O ensaio em memória permite trabalhar nas interfaces localmente. Ver [comparação e separação](docs/operations/erp-separation.md). A app Meta dedicada e o callback HTTPS de teste continuam pendentes. A remoção local no ERP está numa branch distinta, sem deploy em produção.
