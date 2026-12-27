# Contrato ERP v1

OpenAPI: [submissão/consulta](erp-v1.openapi.json) e [material/callback](erp-backchannel-v1.openapi.json). Exemplos e destinos são fictícios. Rotas reais estão bloqueadas fora dos testes isolados.

## Submissão

POST /api/erp/v1/notifications requer bearer exclusivo com notifications.submit e Idempotency-Key estável por tentativa. O corpo contém apenas notification_id UUID, attempt, epoch, purpose (authentication/utility), material_reference UUID e expires_at ISO 8601 com timezone. O prazo máximo admitido para novos pedidos é 90 minutos, coerente com o limite máximo configurável do ERP; a validade efectiva é sempre a do ERP. X-Correlation-Id UUID é opcional e devolvido/gerado pelo servidor.

202 significa registo durável no Enterprise, não aceitação pela Meta. O snapshot separa state e delivery_state. GET /api/erp/v1/notifications/{message_id} exige notifications.read e só devolve recursos da mesma integração. Mesma chave/envelope devolve o mesmo ID; chave/conteúdo diferente ou reutilização de identidade de negócio com outra chave dá 409. Repetição exacta pode consultar um pedido já expirado ou de epoch fechada, sem criar outra mensagem.

A credencial e o binding são provisionados exclusivamente no servidor; não se disponibiliza auto-registo neste lote. Revogação, expiração, tenant inactivo e actor sem acesso falham fechados. API desactivada por omissão. Respostas de erro contêm code, message sanitizada, correlation_id e retryable, sem eco do input.

## Material efémero

POST /api/enterprise/v1/material no ERP recebe integration_id, notification_id, attempt, epoch, material_reference, message_id, purpose e expires_at. Não recebe código. A resposta válida repete o binding, devolve validade actual e destinatário, mais code de oito dígitos para authentication ou parameters para utility. Nunca fica em outbox/job/histórico. O ERP não emite um código novo neste endpoint.

Cabeçalhos em ambos os backchannels: X-WAE-Integration, X-WAE-Key-Version, X-WAE-Event-Id, X-WAE-Timestamp e X-WAE-Signature. Timestamp em segundos Unix, janela de 300 segundos. Assinatura: sha256= + HMAC-SHA256(segredo exclusivo, domínio + ponto + timestamp + ponto + ID + ponto + bytes exactos do corpo). Domínio material para obtenção, status para retorno. Verificação antes do JSON; comparação constante e segredo seleccionado por binding/versão, sem adivinhar empresa.

Material exige nonce UUID não usado e referência ainda não libertada. Falha de validade/consumo/verificação dá 410; binding/replay dá 409; autenticação inválida dá 401/403. Uma resposta perdida não autoriza repetir material com outro nonce. O Enterprise termina essa tentativa antes de POST; o ERP decide uma nova tentativa de negócio sem fallback implícito. Cache-Control no-store, private e Pragma no-cache.

## Estados de retorno

POST /api/enterprise/v1/status-events recebe event_id, occurred_at, schema_version=1, type=notification.status, integration_id, notification_id, attempt, epoch, message_id, provider_attempt, channel_version_id, status_version, state, delivery_state, provider_message_id e failure_code sanitizado. Não inclui material_reference, destinatário, código ou texto.

O ERP confirma depois de deduplicar/gravar a projecção na mesma transacção. Event ID repetido com corpo diferente é 409. Versão antiga é ignorada; mesma versão com estado diferente é conflito. A tentativa anterior actualiza o ledger anterior e não a operação actual. Uma credencial de material revogada pode conservar a chave de callbacks históricos durante a janela aprovada.

A outbox de callback usa lease de um minuto, backoff exponencial limitado a uma hora e até dez tentativas. 5xx/429/transporte podem ser repetidos com o mesmo event_id; 4xx definitivo é retido como failed. O comando simulado não é agendado. Reprocessamento manual de failed, retenção e alertas precisam de runbook operacional antes de produção.
