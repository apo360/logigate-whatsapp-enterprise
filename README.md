# Logigate WhatsApp Enterprise

Fundação autónoma do produto, LOTE 01. Laravel 12, PHP 8.4.1+, Livewire 3, Blade, Tailwind 3 e Spatie Permission. O ERP e a integração Meta existentes não foram alterados.

## Estado

Disponíveis: página inicial, GET /up e GET /api/v1/status, organização modular inicial, ambiente independente, testes isolados, análise estática e pipeline de qualidade. Nenhuma autenticação empresarial, canal Meta, envio, webhook de negócio ou integração central está activa. Não é uma release pronta para produção.

## Preparação local

Requisitos: PHP 8.4.1+ com extensões indicadas pelo Composer, Node 24 e Composer 2. Os locks fixam a resolução exacta.

1. Executar `composer install` e `npm ci`.
2. Criar `.env` a partir **deste** `.env.example`, sem importar ambientes de outros projectos.
3. Executar `php artisan key:generate` para gerar uma chave exclusiva, nunca versionada.
4. Criar um ficheiro SQLite vazio em `database/development.sqlite`, caso ainda não exista. Não há necessidade de migrar para abrir a página inicial.
5. Executar `npm run build` e `php artisan serve --host=127.0.0.1 --port=8010`.

A chave e o SQLite locais são ignorados pelo Git. A porta 8010 evita a porta 8000 documentada para o ERP. O servidor não é iniciado automaticamente por este lote.

## Verificação

`composer check` executa Pint, Larastan/PHPStan e PHPUnit. `npm run build` compila os assets; `composer audit --locked` e `npm audit --audit-level=moderate` verificam advisories. Testes sempre em SQLite **:memory:**; não usar credenciais MySQL do ERP. O bootstrap recusa cache de configuração e substitui ligações herdadas antes de registar providers.

SQLite serve o desenvolvimento inicial e o isolamento dos testes; MySQL é o alvo de persistência empresarial a provisionar separadamente no lote de dados. Os testes em memória não certificam concorrência ou comportamento específico de MySQL.

## Operação e evolução

HTTP de saída pelo cliente Laravel é bloqueado por omissão; email usa array, fila null e broadcasting null. Esta protecção não é uma firewall do sistema operativo. Não existem adapters de fornecedor. Não activar OUTBOUND_HTTP_ENABLED antes do lote de integração autorizado.

Ver [relatório do LOTE 01](docs/progress/LOTE-01.md), [decisões](docs/decisions/ADR-001-foundation.md), [operação](docs/operations/local-development.md), [roadmap](ROADMAP.md) e [segurança](SECURITY.md). Laravel 12 recebe correcções de segurança até 24/02/2027 segundo a fonte oficial consultada; planear actualização antes do lançamento. A escolha da app Meta, o contrato central e a estratégia de transporte OTP continuam pendentes dos lotes próprios.
