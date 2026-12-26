# WAE-004 — Mapa de dependências

As setas representam chamadas/dependências identificadas no código, não tráfego observado nesta auditoria.

```mermaid
flowchart LR
  UI[Modal de credenciais] --> A[Actions de Customer e Gate]
  A --> C[CustomerPortalCredentialService]
  C --> P[ClientePortal e Customer]
  C --> N[PortalAccessNotificationService]
  N --> DB[(Base do ERP)]
  N --> Q[Fila após commit]
  Q --> J[SendPortalAccessWhatsApp]
  J --> O[OTP e links do portal]
  O --> P
  J --> S[PortalWhatsAppService]
  S --> R[IntegracaoResolverService]
  R --> I[EmpresaIntegracao cifrada]
  S --> M[Meta Graph API]
  M --> H[WhatsAppWebhookController]
  H --> W[HandleWhatsAppWebhookAction]
  W --> I
  W --> DB
  U[WhatsAppReview] --> G[MetaWhatsAppManagementService]
  G --> M
  G --> S
```

| Limite | Dependências directas | Acoplamento indirecto a preservar/controlar |
| --- | --- | --- |
| Aduaneiro | Customer, ClientePortal, empresas, credenciais | Cliente partilhado entre despachantes; processos, licenciamento e documentos pertencem ao ERP |
| Portal | OTP, links, senha, notificação e controllers Auth | Sessão, CSRF, throttle, ordem de locks, versão da credencial e APP_KEY |
| Empresa | EmpresaIntegracao, repositório, TenantContext | empresa_users, permissões por empresa, sessão activa, subscrições |
| Autenticação | User, Gate, BusinessAuthorization, CompanyRbac | Jetstream/Fortify, Spatie teams, middleware empresa.active e membership |
| Infra-estrutura | HTTP Laravel, DB, Crypt, Cache, Queue, Mail | MySQL, backend de locks, worker, retry_after, logging, key rotation e segredos |
| Meta | número, WABA, token, templates, webhook | App Secret global, permissões, revisão, qualidade, limites e custos |
| Central | HongaAuthClient, HongaProjectClient, sessões e avisos | OAuth/PKCE, empresa remota, subscrição e operações idempotentes do ERP |

O OTP não depende do Enterprise para ser validado. A futura integração do ERP deve depender de um port de transporte; o produto não deve depender de `App\Models\ClientePortal`, da base do ERP, do seu APP_KEY ou de um cookie de sessão do despachante.

As dependências directas por ficheiro e as dependências transitivas identificáveis por imports constam da matriz WAE-003. A análise de imports não resolve automaticamente service container, relações Eloquent dinâmicas, includes Blade ou chamadas via `app()`; os grupos e este mapa complementam essa limitação. Não se afirma um grafo completo de todo o ERP.
