# WAE-017 — Continuidade de serviço e rollback

O princípio operacional é **um proprietário de envio por tentativa**. Uma flag ou rollback não converte uma tentativa possivelmente enviada em novo pedido. Não é possível prometer exactamente uma entrega na Meta sem um contrato de idempotência/confirmacão correspondente do fornecedor.

## Antes do corte

Criar inventário autorizado de queued/sending/accepted/unknown e tentativas com estado de entrega pendente, chaves idempotentes, backend/epoch, app, número/versão e wamid. Confirmar permissões, backups, capacidade e sinais de saúde. Ensaiar em mocks o corte com callbacks atrasados, duplicados e fora de ordem. Suspender só novos dispatches do canal durante a transferência; não interromper geração/validação de credenciais ou regras aduaneiras.

## Procedimento proposto de rollback

1. Suspender novos claims no Enterprise para o tenant/canal afectado e registar incidente/epoch. Manter receptores de estados e callbacks activos.
2. Aguardar ou reconciliar claims em curso; preservar accepted/sent/delivered/read e unknown no backend original. Resultado incerto não regressa a queued.
3. Identificar pedidos ainda não submetidos ao fornecedor. Só transferir esses pedidos com prova de não envio, a mesma identidade de negócio e ledger de idempotência partilhado por contrato, sem dual-write.
4. Definir proprietário legado para **novos pedidos** numa nova epoch. Jobs antigos continuam a obedecer ao proprietário persistido na sua tentativa.
5. Preservar lookup de tentativas/canais antigos, aplicar callbacks no sistema de origem e projectar metadados ao ERP. Não trocar callback global nem revogar credenciais que ainda sejam necessárias sem análise do impacto.
6. Verificar duplicados, estado do portal, OTP/grants e entrega correlacionada. Registar motivo, contagens, pendentes e responsável; só retomar rollout após nova aprovação.

| Situação | Acção segura |
| --- | --- |
| Serviço indisponível antes de submissão | ERP mantém operação e outbox; repetir submissão com mesma chave quando recuperar |
| API respondeu 202 mas ERP perdeu resposta | Consultar/repetir com a mesma chave; não criar outra notificação |
| Worker caiu antes de POST com prova durável | Recuperar claim conforme contrato, respeitando validade do OTP |
| Worker caiu durante/depois de POST | Unknown, investigar e reconciliar; sem fallback automático de envio |
| Callback chegou antes de gravar ID | Inbox durável e reconciliação posterior; não depender só da janela de dois minutos do legado |
| Token/configuração mudaram | Preservar versão e associação histórica; novos envios usam versão nova autorizada |
| OTP validado/expirado durante espera | ERP recusa material para tentativa inválida; cancelar sem redefinir senha |

A operação aduaneira já gravada não deve ser revertida por falha de comunicação. O utilizador recebe estado claro e pode continuar operações autorizadas; renovação de OTP é uma acção do ERP, respeitando resultado incerto do envio anterior.

Gate para descontinuação: nenhum job antigo utilizável, nenhum link/grant em vigor dependente do componente, nenhum envio incerto sem tratamento aprovado, janela de callbacks encerrada ou receptor histórico preservado, histórico auditável e aprovação explícita. Não apagar models/controllers/migrations porque o novo fluxo já foi activado. Backups e restore devem ser ensaiados com o ledger; restaurar uma outbox não pode repetir mensagens já aceites.

Critérios de rollback antes do piloto: indisponibilidade persistente, divergência de tenant/estado, duplicação, fuga de dados ou falha de reconciliação; limiares numéricos e autoridade de decisão precisam de aprovação operacional. RPO/RTO permanecem por definir, sem promessa de continuidade ainda não testada.
