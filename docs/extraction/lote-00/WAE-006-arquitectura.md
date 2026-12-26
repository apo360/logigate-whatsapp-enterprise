# WAE-006 — Arquitectura proposta

Estado: proposta. Nada implementado; ADRs em WAE-018 aguardam aprovação.

```mermaid
flowchart LR
  ERP[Logigate Aduaneiro] --> EO[Outbox do ERP sem OTP em claro]
  EO --> API[API Enterprise e idempotência]
  CORE[Central do ecossistema] --> ID[Adapter de identidade e empresas]
  ID --> API
  API --> DB[(Base própria por tenant)]
  API --> OUT[Outbox de transporte e referências]
  OUT --> WK[Workers e leases]
  WK --> SP[Port de material sensível no ERP]
  SP --> ERP
  WK --> META[Adapter Meta Cloud API]
  META --> CLOUD[Meta]
  CLOUD --> WH[Webhook por aplicação]
  WH --> IN[Inbox durável e deduplicação]
  IN --> DB
  IN --> RET[Outbox de callbacks ao ERP]
  RET --> ERP
  DB --> INBOX[Inbox e operadores futuros]
  DB --> CRM[CRM futuro]
  DB --> AI[IA futura com políticas por tenant]
```

A seta do worker para o ERP representa uma opção de obtenção efémera do OTP, não um contrato implementado. O acesso ocorre apenas no envio, com autenticação de serviço, referência opaca, prazo e tentativa. Nenhum worker transporta APP_KEY do ERP. Se esta opção não cumprir a disponibilidade exigida, a alternativa é um cofre cifrado com TTL e acesso restrito; decidir no ADR-004. O requisito mínimo mantém-se: nenhum OTP em claro em DB, outbox, filas, logs, histórico ou IA.

Adoptar monólito modular independente: módulos de Organization/Identity, Channels/Onboarding, Messaging/Templates, Contacts/Conversations, Security/Audit/Integrations. CRM, Automation/Campaigns, Intelligence/KnowledgeBase, Analytics/Billing entram quando o respectivo lote começar. Mensageria tem transacções locais e publicação por outbox; eventos recebidos têm inbox e projecções idempotentes. Evitar microserviços, broker adicional e adapters de outros canais sem necessidade demonstrada.

## Ports propostos

| Port | Responsabilidade | Exclusões |
| --- | --- | --- |
| MessagingProvider | `send(MessageRequest): MessageResult` com channel explícito | Não gera OTP nem conhece importadores |
| ProviderManagement | Consultar canais/templates/estado e criar templates permitidos | Não converte consulta em aprovação de conta |
| WebhookVerifier | Validar corpo bruto para a aplicação identificada pela rota | Não aceita segredo escolhido pelo payload |
| ProviderEventTranslator | Converter eventos validados em eventos internos | Não altera permissões ou tenant |
| SensitiveMaterialSource | Obter material de autenticação efémero da origem autorizada | Não expõe segredos a operadores ou IA |
| IdentityDirectory / EntitlementReader | Traduzir identidade, membership e direitos da central | Não usa o token de facturação como login |

Separar verificação, tradução e execução do webhook evita pôr entrada HTTP no mesmo contrato que o envio. `MessageRequest` contém tenant, canal, finalidade, template/version, idioma, destinatário, referência externa e correlação; conteúdo sensível é resolvido somente na borda de envio. `MessageResult` diferencia aceitação, rejeição e incerteza; nunca presume entrega. `getConnectionStatus` deve separar estado administrativo de evidência técnica.

## Organização e stack

Propor `C:\Users\USER\Projetos\logigate-whatsapp-enterprise`, como irmão do ERP; localização ainda por aprovar, não criada. Usar convenções Laravel, `app/Domain/<Module>`, `app/Application/<Module>`, `app/Infrastructure/Providers/Meta`, `app/Http`, `app/Livewire`, `config`, `database`, `resources`, `routes`, `tests` e `docs`. Criar cada directório apenas quando contiver trabalho real. A diferença `Domains` existente versus `Domain` futura não deve levar a renomear o ERP.

Manter a família Laravel 12, Livewire 3, Blade, Tailwind 3, Alpine e Spatie para reduzir risco de adaptação. Baseline exacto em WAE-002. Para o novo projecto, usar PHP compatível com o lock (mínimo efectivo observado 8.4.1) e validar uma release suportada no LOTE 01, em CI, antes de fixar versões. Não basta copiar `php:^8.2`. Não se recomenda uma actualização maior sem estudo.

MySQL para persistência inicial, Redis para filas/locks quando houver operação preparada, Horizon se Redis for aprovado, S3 privado para multimédia e Nginx/Ubuntu como alvo a validar. Reverb é opção posterior para atendimento, com canais privados autorizados por tenant. Estas peças não estão demonstradas como instaladas nesta worktree. OpenAPI, PHPUnit, Pint e análise estática progressiva; ambientes e chaves totalmente separados.

Isolamento inicialmente numa base partilhada do produto com tenant_id obrigatório, índices e FKs compostas em todas as relações de negócio, e policies explícitas. Testar consultas HTTP, filas, exportações, websockets, caches, ficheiros e pesquisa semântica. Separar DB do ERP é obrigatório; DB por empresa no produto pode ser avaliada por requisitos de escala/contrato, sem prometer isolamento físico já implementado.
