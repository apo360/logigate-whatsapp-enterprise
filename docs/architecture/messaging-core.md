# Núcleo de comunicação — LOTE 03

```mermaid
flowchart LR
  O[Operador com MFA e tenant] --> S[Submissão idempotente]
  S --> M[Mensagem cifrada + tentativa + outbox]
  M --> P[Publicador com lease]
  P --> Q[Fila database: apenas IDs]
  Q --> W[Worker: claim durável]
  W --> G[MetaClient com HTTP simulado]
  G --> A[Aceite / rejeitado / incerto]
  H[Webhook próprio assinado] --> I[Inbox durável e deduplicado]
  I --> C[Correlação por conexão histórica]
  C --> R[Ledger de recibos e projecção]
  A --> C
```

## Persistência

| Tabela | Responsabilidade |
| --- | --- |
| provider_applications | Configuração própria da plataforma; segredo e token de verificação cifrados e ocultos; sem CRUD público |
| channel_connections | Snapshot imutável da aplicação, WABA, número, Graph e credencial; FK composta até tenant/canal/credencial |
| message_templates | Identidade por tenant/WABA/nome/idioma e revisão actual |
| template_versions | Definição/estado por revisão, sem alteração ou remoção pelo modelo |
| template_operations | Intenção durável de criação; unicidade por WABA mesmo entre números |
| outbound_messages | Identidade pública ULID, actor, idempotência e eixos submissão/entrega; payload cifrado |
| message_attempts | Claim, resultado e identificador do fornecedor por tentativa; nunca substitui tentativa anterior |
| message_outbox | IDs e lease de publicação; sem destinatário/conteúdo/segredo |
| meta_inbox_events | Evento canónico mínimo; tenant só após correlação; espera adiada e quarentena |
| message_receipts | Ledger imutável e idempotente por evento do inbox |

Os registos de negócio usam BelongsToTenant fechado por omissão e FKs compostas. Inbox e configuração de app são internos à plataforma e não são devolvidos pelas rotas de tenant. O worker instala/restaura o contexto e volta a validar a empresa, actor/permissão, canal, credencial e revisão do template antes da tentativa. A interface lista apenas metadados dos últimos 50 pedidos, nunca destinatários nem parâmetros.

## Estados

Submissão: queued → submitting → accepted | rejected | unknown. Uma nova tentativa só nasce após rejected e decisão explícita. Interrupções antigas de submitting tornam-se unknown. Apenas o resultado positivo tardio da mesma execução pode resolver a sua incerteza, sem um novo POST.

Entrega: sem recibo → sent | failed | delivered | read. delivered/read prevalecem sobre falhas e estados inferiores; timestamps de falha não ultrapassam evidência positiva posterior. Recibos não criam tentativas nem disparam mensagens. A agregação só usa a tentativa actual, mantendo o ledger das anteriores.

Publicação: pending → publishing (lease) → published; lease expirado permite republicação do job, não novo envio. Inbox: received → processed | waiting | quarantined. waiting tem nova janela de processamento e pode ser reconciliado imediatamente após o wamid ser guardado. Os comandos não são agendados neste lote.

As protecções de imutabilidade dos modelos não são triggers de DB. Escritas administrativas directas ficam fora do contrato e requerem controlo operacional. A suite prova interleavings sequenciais e recuperação, sem alegar concorrência MySQL real.
