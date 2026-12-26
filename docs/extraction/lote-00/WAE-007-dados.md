# WAE-007 — Modelo preliminar de dados

Proposta lógica; nenhuma tabela ou migration criada. IDs locais UUID/ULID opacos; IDs Meta como strings opacas, sem conversão numérica. Datas UTC com apresentação regional. `tenant_id` é obrigatório em todas as entidades operacionais; nenhum tenant é aceite apenas por um campo do pedido do cliente.

## Legado observado

`empresa_integracoes`: empresa/tipo/provedor/estado, config JSON, credenciais cifradas, resultado de teste, criador/actualizador, timestamps e soft delete. FK empresa com cascade, unicidade empresa/tipo/provedor. `portal_access_notifications`: UUID, empresa/customer/cliente_portal, operação, versão/hash de credencial, destinatário, tentativa, estado de operação, provider_message_id, timestamps e falha; migration seguinte acrescenta entrega e índice empresa+wamid, sem unique; migration OTP acrescenta auth_method, geração/falhas/hash OTP e autorização de senha. IDs do portal são indexados, sem FKs declaradas nessa migration. `cliente_portals` e `customers` permanecem no ERP.

## Núcleo prioritário

| Entidade | Campos essenciais e relações | Restrições/índices propostos | Retenção proposta |
| --- | --- | --- | --- |
| tenants | id, external_organization_id, nome, estado, região | unique autoridade+external_id | Vigência contratual + prazo legal aprovado |
| users / tenant_memberships | subject externo, tenant, estado, roles | unique emissor+subject; unique tenant+user | Desactivar e eliminar PII conforme política |
| departments / teams / team_members | tenant, nome, membros | FK composta tenant+member | Até desactivação, histórico mínimo |
| roles / permissions | tenant, role, grants | Isolamento em cada atribuição; privilégios mínimos | Auditoria de mudanças |
| provider_applications | provedor, app externo, segredo referenciado, versão | Identidade global da app controlada; acesso só administrativo | Enquanto receber callbacks de mensagens antigas |
| business_accounts | tenant, app, external_account_id, account_kind | unique provedor+app+conta na associação autorizada | Preservar associação histórica |
| channel_accounts / phone_numbers | tenant, conta, app, número externo, versão da ligação, estado | unique provedor+app+phone_id activo; índice de resolução de callback | Não apagar durante mensagens pendentes |
| provider_credentials | tenant, channel, versão, ciphertext/secret_ref, expira_em, revogado_em | Nenhum token em config comum; leitura restrita | Revogar e destruir após prazo de correlação aprovado |
| connection_events | tenant, channel_version, tipo, código sanitizado, data | índice tenant+channel+data | Prazo operacional aprovado |
| message_requests | tenant, api_client, idempotency_key, fingerprint, external_reference, finalidade | unique tenant+client+key; conflito se payload semântico diferente | Mínimo necessário para deduplicação e auditoria |
| messages | tenant, request, channel_version, template_version, direcção, estado | FK composta; índice tenant+channel+created_at | Por finalidade e configuração aprovada |
| message_attempts | tenant, message, attempt_no, owner, claim, started_at, accepted_at, outcome, provider_id | unique tenant+message+attempt; índice app+channel+provider_id com igualdade exacta | Nunca substituir tentativas antigas; prazo de callback/contestação |
| message_status_events | tenant, attempt, status, provider_timestamp, received_at, dedupe_key | unique app+channel+dedupe_key; índice tenant+attempt+data | Mínimo para reconciliação e métricas |
| message_templates / template_versions | tenant, conta, nome, idioma, categoria, estado, componentes, rejeição | unique conta+nome+idioma; versão imutável por envio | Preservar referência usada em envios |
| template_sync_events | tenant, template, fonte, data, resultado | Eventos sem token nem conteúdo sensível | Prazo de operação |
| outbox_events / inbox_events | tenant resolvido, schema_version, referência, lease, tentativas, published_at | unique event_id; índice pending+next_attempt | Limpeza após publicação e janela aprovada |

Invariantes: tentativa aponta para versão do canal e aplicação usada no envio; callback não depende da configuração corrente. Relacionamentos entre entidades tenant-aware usam `(tenant_id,id)` e FKs compostas para impedir associações cruzadas. ID do fornecedor deve ser comparado com case sensitivity ou collation binária adequada; unicidade global só quando garantida pelo contrato do fornecedor. Ambiguidade vai para quarentena, não para o primeiro tenant encontrado. Mudança de número/provedor gera nova versão, preservando a anterior.

O novo modelo de contas anunciado pela Meta distingue WAAC e Messaging account; guardar `account_kind` e identificadores separados quando aplicável. Não reinterpretar WABA legado nem fazer migração antecipada de funcionalidade beta sem confirmação do contrato oficial no lote de canais. Fonte: [Embedded Signup](https://developers.facebook.com/documentation/business-messaging/whatsapp/embedded-signup/overview), consultada em 26/12/2026.

## Domínios posteriores

| Domínio | Entidades | Relacionamentos e regras |
| --- | --- | --- |
| Atendimento | contacts, contact_identifiers, conversations, conversation_assignments, conversation_events, conversation_notes, conversation_tags, operator_availability | Contacto+canal dentro do tenant; participantes/operadores autorizados; índices tenant+estado+equipa; atribuição sob lock |
| Multimédia | message_attachments | FK mensagem+tenant, object key privada, MIME/tamanho/checksum, estado de análise; URL assinada curta após policy |
| CRM | leads, pipelines, pipeline_stages, deals, activities, custom_fields, contact_consents | Deal/contacto/pipeline sempre da mesma empresa; consentimento por finalidade, fonte, versão, recolha e revogação |
| Automação | workflow_definitions, workflow_versions, workflow_instances, workflow_executions, scheduled_actions | Definições versionadas; execução idempotente por trigger; cancelamento e revalidação antes do envio |
| Campanhas | campaigns, campaign_recipients, campaign_messages, campaign_metrics | unique campanha+contacto; prova de autorização e bloqueio verificados na selecção e no envio |
| IA | ai_agents, knowledge_bases, knowledge_sources, knowledge_chunks, ai_conversations, ai_execution_logs, ai_usage_records | tenant+ACL em documentos, chunks e índices; logs redigidos; sem OTP, senha ou token; aprovação humana conforme risco |
| Integrações | api_clients, api_credentials, webhook_endpoints, webhook_events, webhook_deliveries, integration_events | Scopes por tenant; chaves de API com hash quando só verificadas; segredo de assinatura guardado em cofre; dedupe event+endpoint |
| Governação | audit_events, usage_records, subscription_entitlements | Auditoria por lista positiva; medição imutável com correcções; unique evento de medição; entitlements com versão/validade/origem |

`messages` representa a comunicação; `ai_conversations` representa sessões de execução de IA, não uma segunda cópia indiscriminada do histórico. `webhook_events` será o envelope de saída pública; `inbox_events` é a entrada técnica; evitar tabelas redundantes com a mesma responsabilidade. Métricas são projecções derivadas, não outra fonte de verdade.

A tabela de retenção deve ser transformada numa política com prazos concretos aprovados antes do piloto. Backups, réplicas, objectos, embeddings e exportações seguem os mesmos direitos de eliminação e legal hold. Para OTP: nenhuma coluna de texto/JSON com o valor; guardar só referência opaca e metadados de transporte. Material efémero é consumido em memória; eventual cofre cifrado exige ADR e TTL definido, sem cópia em outbox ou failed_jobs.
