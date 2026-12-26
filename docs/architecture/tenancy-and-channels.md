# Modelo e limites do LOTE 02

```mermaid
erDiagram
    USERS ||--o{ MEMBERSHIPS : belongs
    TENANTS ||--o{ MEMBERSHIPS : grants
    TENANTS ||--o{ ROLES : owns
    MEMBERSHIPS ||--o{ MODEL_HAS_ROLES : receives
    ROLES ||--o{ MODEL_HAS_ROLES : assigns
    USERS ||--o{ EXTERNAL_SESSIONS : authenticates
    TENANTS ||--o{ BUSINESS_ACCOUNTS : owns
    BUSINESS_ACCOUNTS ||--o{ CHANNEL_ACCOUNTS : contains
    CHANNEL_ACCOUNTS ||--o{ CHANNEL_CREDENTIALS : versions
    TENANTS ||--o{ AUDIT_EVENTS : records
```

Identidade global mínima em users; acesso local em memberships, não no email. Roles pertencem obrigatoriamente a tenant; permissions é o catálogo de capacidades comum. As FKs `(tenant_id, role_id)` e `(tenant_id, model_id)` do pivot exigem papel e membership da mesma empresa. Recursos usam a FK composta `(tenant_id, business_account_id)` ou `(tenant_id, channel_account_id)`. Não há papel global de superadministrador nem bypass por nome de perfil.

BelongsToTenant filtra leitura e valida gravações pelo TenantContext; ausência de contexto devolve zero registos e impede criação. Query Builder/SQL directo não recebe esse escopo: só deve ser usado em operações internas explícitas, com tenant/identidade delimitados, como inbox de avisos e migrations. Contexto não substitui autenticação, membership ou policy.

O sistema de mensagens não foi criado. Estado configured/disabled é administrativo local; provider_verified permanece false. As tabelas de credenciais não são histórico de conversas e não recebem OTP do importador. As futuras tentativas, mensagens, outbox/inbox Meta e índices de correlação serão introduzidos no LOTE 03.

Tokens centrais e Meta são cifrados com a chave exclusiva do produto, ocultados na serialização e não são incluídos na auditoria. O segredo MFA também é cifrado. A inbox central guarda somente event_id, tipo, issuer, hash, resultado e data; sem corpo de perfil. Não partilhar APP_KEY, DB ou cookie do ERP. A retenção operacional e gestão de chaves de produção exigem definição antes do piloto.
