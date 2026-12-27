# ADR-006 — Filas, capacidade e SLA

Data: 27/12/2026. Estado: aceite para simulação local.

Departamentos têm horário por dias da semana, fuso, disponibilidade de operadores, capacidade e destino opcional de escalonamento. Atribuições revalidam membership, canal, departamento e disponibilidade; versões optimistas da conversa impedem sobrescrever uma alteração concorrente. O actor só transfere a própria conversa, salvo permissão de gestão.

Distribuição explícita por prioridade e menor carga, limitada a 100 conversas por execução. Bloqueiam-se departamento, utilizador e linhas de atribuição; índices/FKs por tenant complementam os serviços. Concorrência MySQL real continua por homologar.

SLA usa segundos decorridos para primeira resposta e resolução. Horário limita a distribuição; não pausa o relógio SLA fora do expediente. Ao vencer, eleva prioridade, regista evento e encaminha para a fila de escalonamento configurada, removendo o operador anterior. Sem destino, conserva a fila e assinala a violação. Não há aviso externo. A acção é idempotente por ciclo.

Nenhum scheduler ou worker foi activado. Resposta aceite simulada mede o tempo de resposta; novo inbound reabre conversa fechada preservando o histórico. Indicadores são operacionais locais, sem certificação do SLA contratual.
