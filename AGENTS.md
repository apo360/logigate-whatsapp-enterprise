# Logigate WhatsApp Enterprise

Comunicação e documentação em português de Angola; identificadores técnicos em inglês.

## Limites

- Este repositório é independente do Logigate Aduaneiro. Não escrever no ERP nem copiar .env, credenciais, dados ou APP_KEY.
- LOTES 01 e 02 autorizados: fundação, identidade/MFA, empresas/RBAC e gestão local de canais. Não iniciar LOTE 03, transporte Meta ou integração ERP sem autorização.
- Não enviar mensagens, criar templates, mudar apps/números/WABA/callbacks ou consultar configurações Meta sem autorização específica.
- Não executar migrations ou testes sobre bases persistentes sem confirmar isolamento e escopo autorizado. A suite deste repositório só usa a ligação testing SQLite :memory: e recusa cache de configuração.
- Não publicar, criar remoto ou fazer push sem autorização.
- Nunca persistir OTP em claro em filas, outbox, logs, histórico ou IA; OTP continua a pertencer ao ERP.

## Organização

Domínio em app/Domain/<Module>, casos de uso em app/Application/<Module>, adapters em app/Infrastructure quando necessários. Controllers/Livewire são entradas. Não criar módulos vazios nem implementar abstracções de fornecedores antes do lote correspondente. Bindings em Providers.

## Validação

Executar composer validate --strict, composer check, npm ci e npm run build. Tests/bootstrap.php e Tests/TestCase impõem ambiente testing, retiram todas as ligações persistentes e bloqueiam HTTP não simulado. Não enfraquecer estas protecções para passar testes. Rever docs/decisions e docs/progress antes de avançar lotes.

## Estado LOTE 02

Consultar ADR-002 e docs/progress/LOTE-02.md. Identidade central só com credenciais próprias e contratos confirmados; não associar contas por email/NIF. Contexto de tenant validado em cada pedido e limpo ao sair. Global scopes não substituem policies/FKs. A aplicação usa MFA local; o OTP do importador não pertence a este repositório. O executor tools/migrate-local.php só aceita o SQLite exclusivo de desenvolvimento, nunca produção.
