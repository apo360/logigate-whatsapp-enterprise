# WAE-009 — Estratégia de migração Strangler Fig

Proposta sujeita à aprovação do LOTE 00 e dos gates de cada fase. Nenhuma extracção física neste lote.

| Etapa | Trabalho futuro | Critério de saída |
| --- | --- | --- |
| 1 Auditoria | Este pacote, inventário e testes identificados | Aprovação do relatório; baseline executável ainda pendente |
| 2 Isolamento | Port de transporte no ERP, contratos, mapa de tentativas | Regressão do ERP em sandbox; comportamento equivalente |
| 3 Fundação | Repositório/base/segredos/CI próprios e tenancy | Tenant negativo em HTTP, jobs, storage, cache e API |
| 4 Extracção | Adapter Meta, templates, estados, filas e testes reutilizados | Mocks equivalentes; nenhuma dependência ClientePortal no produto |
| 5 Integração experimental | Adapter ERP, OTP efémero, callbacks, falhas | Pedido idempotente e OTP sem persistência em claro |
| 6 Coexistência | Autoridade única por empresa/canal e epoch | Um único POST ao fornecedor por tentativa simulada |
| 7 Transição | Empresas-piloto autorizadas, métricas, reconciliação | Critérios de operação e rollback aprovados; pendentes rastreados |
| 8 Descontinuação | Drenar histórico, jobs e callbacks | Sem pendentes no legado e aprovação explícita de remoção |

## Roteamento e feature flags

Propor `messaging_transport=legacy|enterprise` por empresa/canal, `transport_epoch` e `enterprise_enabled` subordinado a rollout autorizado. Flags são lidas no momento da criação do pedido e a decisão fica imutável na tentativa. Um job antigo não decide novamente o backend pela flag corrente. Guardar proprietário e canal/app/version do envio. Alterações de flag são auditadas; o interruptor de emergência suspende novos dispatches sem apagar dados.

Na mudança: suspender novas reclamações do canal, aguardar claims em curso, listar queued/sending/accepted/unknown e separar quem ainda pode ser enviado de quem pode já ter chegado ao fornecedor. Conferir o ledger de idempotência, atribuir a nova epoch e só então reabrir pedidos novos. Nem dual-write nem envio paralelo. Comparação de implementação só com fixtures/mocks ou projecções sem envio real.

Antes do piloto, criar mapping de cada tentativa existente: tenant, notification_id, attempt, backend, app, número/versão, provider_message_id e estado. O legado hoje guarda apenas o último wamid; recuperar referências anteriores de fontes autorizadas, quando disponíveis, ou declarar desconhecido e manter o receptor legado. Não inventar IDs perdidos. Mensagens já aceites continuam a receber estados no proprietário original.

## Eventos, dados e proveniência

Manter callback existente e a sua verificação enquanto houver tráfego antigo. Encaminhamento futuro só depois de validação de bytes/assinatura na aplicação de origem, envelope interno autenticado e idempotência no destino. Não trocar globalmente o callback durante revisão. Guardar associação app/número/tenant mesmo que a ligação fique inactiva; soft delete não deve destruir correlação pendente.

Não migrar customers, passwords, OTP hashes ou autorizações de senha para o Enterprise. Transferir apenas configurações/canais autorizados por procedimento próprio de segredo, contactos necessários com base de tratamento e metadados de transporte permitidos. Não copiar `.env`, APP_KEY ou dumps indiscriminados.

Para código reutilizado: manifesto por ficheiro, commit de origem e hash, licença e autoria; registar refactor e testes correspondentes. Avaliar `git log --follow`/cherry-pick selectivo numa futura branch autorizada. Não exportar todo o histórico do ERP. A branch sugerida pelo pedido é uma decisão futura; nenhuma branch foi criada neste lote.

Rollback e critérios detalhados em WAE-017. A migração só é aprovada após regressão isolada, contrato de OTP, equivalência de estados, resolução de pendentes e cenário Meta escolhido formalmente.
