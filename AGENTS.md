# Logigate WhatsApp Enterprise

Comunicação e documentação em português de Angola; identificadores técnicos em inglês.

## Limites

- Este repositório é independente do Logigate Aduaneiro. Não escrever no ERP nem copiar .env, credenciais, dados ou APP_KEY.
- LOTES 01, 02 e 03 autorizados: fundação, identidade/MFA, empresas/RBAC, canais e núcleo de comunicação exclusivamente simulado. Não iniciar LOTE 04 ou activar transporte Meta real sem autorização.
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

## Estado LOTE 03

Consultar ADR-003 e docs/progress/LOTE-03.md. SimulationOnly exige testing e SQLite :memory: exclusivo, mesmo com HTTP geral activo. Não remover este bloqueio. Jobs/outbox só transportam IDs; tentativas incertas não são reenviadas. Manter snapshots, credenciais históricas e recibos. OTP/ERP permanecem fora deste módulo até ao LOTE 04.
