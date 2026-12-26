# WAE-008 — Contratos de integração propostos

Propostas versionadas, sem rotas novas implementadas e sem equivalência presumida com contratos da central.

## API de comunicação

| Endpoint proposto | Scope | Semântica |
| --- | --- | --- |
| POST /api/v1/messages | messages:send | Validar canal/template/autorização; devolver 202 com ID e estado received/queued |
| GET /api/v1/messages/{id} | messages:read | Metadados autorizados; payload OTP nunca exposto |
| GET /api/v1/messages/{id}/status | messages:read | Estado de submissão e entrega separados, timestamps e versão |
| GET /api/v1/channels | channels:read | Só canais autorizados, sem tokens |
| GET /api/v1/templates | templates:read | Nome, idioma, categoria, estado e versão por conta |
| GET /api/v1/contacts | contacts:read | Posterior ao núcleo; pesquisa paginada e limitada |
| GET /api/v1/conversations | conversations:read | Posterior; equipa/operador/tenant autorizados |
| POST /api/v1/webhooks | webhooks:manage | Registar endpoint validado; defesa contra SSRF e secrets não reexibidos |

Autenticação de aplicações separada do SSO do operador: credencial com tenant e scopes atribuídos no servidor, rotação/revogação, TLS e limites por cliente/empresa/canal. A aplicação não escolhe arbitrariamente o tenant em JSON. Integradores com vários tenants devem usar concessões explícitas verificáveis por pedido.

Exemplo fictício do envelope de OTP, sem código:

```json
{
  "channel_id": "channel_demo",
  "purpose": "authentication",
  "template": {"name": "portal_code_demo", "language": "pt_PT", "version": "1"},
  "recipient": "+15550000002",
  "external_reference": "notification_demo:attempt_1",
  "sensitive_material_reference": "opaque_demo_reference",
  "expires_at": "2026-12-26T15:10:00Z"
}
```

`Idempotency-Key` obrigatório em envio; `X-Correlation-Id` gerado/validado; unique `(tenant,api_client,key)`. Mesma chave e mesmo pedido semântico retornam o mesmo ID, incluindo após falha de rede. Mesma chave com payload diferente devolve 409. Fingerprint exclui material OTP em claro. Retenção da chave deve cobrir a janela máxima de retries/migração, a aprovar. A chave impede duplicação na plataforma; não torna o POST Meta exactamente uma vez.

Erros normalizados: `code`, `message` sanitizada, `correlation_id`, `retryable` e, quando relevante, `outcome=unknown`; sem request body ou excepção bruta. 401 autenticação, 403 scope, 404 recurso não visível, 409 conflito de idempotência, 422 validação, 429 limite com Retry-After, 503 indisponibilidade. Retry de submissão usa a mesma chave; um resultado incerto do fornecedor nunca gera novo envio automático.

Estados: received → queued → submitting → provider_accepted; projecção de entrega sent/delivered/read/failed. Rejeição antes de aceitação é distinta de falha de entrega posterior; unknown requer reconciliação. API e UI mostram esses eixos separadamente. Ordem de chegada não define a precedência de entrega.

## Callbacks Enterprise → ERP

Envelope: `event_id`, `type`, `schema_version`, `occurred_at`, `message_id`, `attempt_id`, `external_reference`, `channel_version_id`, `status`, `status_version`, código sanitizado e correlação. Nunca OTP/texto sensível. Assinatura sobre bytes exactos, timestamp e ID com segredo por endpoint/versão; validação com biblioteca estabelecida. Deduplicar por event_id, rejeitar replay fora da janela aprovada, permitir reentrega legítima assinada. Ack apenas após gravação durável. Retry com backoff/jitter e limite; fila de falhas com recuperação auditada. SSRF: HTTPS, destinos aprovados, bloquear redes internas/metadados e redirects, rever DNS no momento de ligação.

ERP mantém `notification_id + attempt`, mapping para message/attempt do Enterprise e estado retornado. Confirmação não redefine senha nem emite outro OTP. Callback antigo tem de localizar a tentativa antiga, mesmo depois de nova configuração ou rollback.

## OTP e confidencialidade

ERP gera, valida e consome o código. Proposta preferida para avaliação: worker recebe referência curta autenticada de material efémero, obtém o código do ERP somente imediatamente antes de enviar e descarta-o da memória após a chamada. Não registar corpo do pedido nem resposta em tracing, middleware ou ferramentas de erro. Jobs/outbox contêm apenas referências. Antes de chamada ao fornecedor, confirmar finalidade, tentativa, validade e que o OTP não foi já validado/revogado. Falha de obtenção impede envio, preserva integridade da credencial e produz erro controlado. Segurança e disponibilidade desta opção exigem contrato e teste próprios; não implementar antes de ADR aprovado.

## Central do ecossistema

Evidências locais: `docs/central-de-teste-local.md`, `config/honga.php`, clientes em `app/Infrastructure/Honga`, actions Honga, rotas `entrada.php`, testes `Feature/Honga` e migrations de sessões/avisos/operações. Existe SDK de facturação no lock (`hongayetu/logigate-sdk v1.0.0`); o documento diz que `hongayetu/auth-sdk` não estava disponível e descreve cliente OAuth próprio. A pasta de central de teste é documentada, mas não foi arrancada ou consultada nesta intervenção.

Ports propostos: `IdentityDirectory`, `OrganizationDirectory`, `MembershipReader`, `EntitlementReader`. Confirmar issuer/audience, subject estável, identificador de empresa, concessões por produto, logout/revogação, versão de membership, versão de subscrição, assinatura de avisos e disponibilidade. Autorização local não pode depender apenas de email ou NIF. Cache de entitlements tem validade limitada e modo degradado aprovado; revogação sensível não pode ser ignorada indefinidamente. Não reutilizar segredo OAuth, token de facturação, sessão ou endpoints do Aduaneiro como contrato automaticamente válido para o novo produto.

OpenAPI e SDK PHP serão produzidos após aprovação dos envelopes e política de compatibilidade. Alterações incompatíveis requerem nova versão; campos aditivos opcionais e eventos desconhecidos devem ter comportamento documentado.
