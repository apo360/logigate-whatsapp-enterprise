# WAE-012 — Modelo preliminar de ameaças

Limites de confiança: navegador → aplicação; ERP → Enterprise; Enterprise → Meta; Meta → webhook público; worker → base/cofre; operador/IA → dados do tenant; Enterprise → callbacks de integradores; central → identidade/entitlements. Activos: tokens, OTP, mensagens, contactos, ficheiros, permissões, referências de envio e facturação.

Classificação qualitativa preliminar; probabilidade e risco residual devem ser revistos com o ambiente real. Não foram exploradas contas, dados ou sistemas.

| ID | Ameaça e risco inicial | Controlo actual ou lacuna | Mitigação proposta / prova |
| --- | --- | --- | --- |
| T01 | IDOR entre empresas — crítico | Filtros/Gate no portal; novos domínios ausentes | Tenant em FK/policy/consulta e teste cruzado em todos os recursos |
| T02 | Confusão de app/número — alto | Varre credenciais; ambíguo é ignorado | Mapping histórico único; quarentena; duas apps e dois tenants em contrato |
| T03 | Webhook forjado — alto | HMAC de corpo bruto existente | Preservar verificador; testes de bytes/assinatura/segredo ausente |
| T04 | Replay/duplicados — alto | Estados têm precedência; sem ledger | Inbox/event_id, dedupe e idempotência; replay não dispara efeitos |
| T05 | Corrida, reentrega e timeout — alto | Locks/tries=1/unknown | Claims duráveis e reconciliação; falha após POST não reenvia |
| T06 | OTP em logs/filas/IA — crítico | Job legado só tem ID; migração pode introduzir payload | Referência efémera, redacção, teste de DB/failed_jobs/tracing/exportação |
| T07 | Credencial exposta em repositório — alto | Literal em phpunit.xml | Remover valor e avaliar rotação; não copiar ambiente/histórico indiscriminadamente |
| T08 | Token em auditoria ou UI — alto | Cifrado/hidden; exclusão de auditoria a confirmar | Cofre e lista positiva; teste real da serialização e auditoria |
| T09 | Atribuição indevida de conversa — alto | Inbox/multioperador inexistentes | Policy tenant+equipa+atribuição; revogação imediata e testes negativos |
| T10 | SSRF por callback/multimédia — alto | Callbacks públicos futuros | Destinos HTTPS aprovados, bloqueio de redes internas/redirects e validação DNS |
| T11 | Prompt injection e ferramenta indevida — alto | IA futura | Conteúdo externo sem autoridade, ACL de retrieval, ferramentas limitadas e aprovação humana |
| T12 | Pesquisa/embedding entre tenants — crítico | RAG futuro | Namespace+tenant+ACL por fonte/chunk, testes de fuga e eliminação |
| T13 | Abuso/campanha sem permissão — alto | Campanhas futuras | Consentimento por finalidade, supressão, limites e revalidação ao enviar |
| T14 | Indisponibilidade da central — alto | Contrato do novo produto por confirmar | Cache limitada, política de revogação e modo degradado aprovado |
| T15 | Perda de callbacks no rollback — alto | Último wamid pode ser limpo | Histórico imutável e router por proprietário/epoch; teste de mensagem antiga |
| T16 | Ficheiro malicioso ou URL pública — alto | Multimédia não implementada | Quarentena, tipo/tamanho, análise e policy antes de assinar URL |
| T17 | Exaustão de webhook/filas — alto | Handler síncrono e scan de credenciais | Limites de corpo/tempo, inbox rápida, índices, filas e quotas por tenant |
| T18 | Custos indevidos e métricas duplicadas — médio/alto | Metering ausente | Ledger de utilização idempotente, budgets/alertas, ajustes sem sobrescrever eventos |

Responsáveis propostos: arquitectura (T02/T05/T15), segurança (T01/T03/T04/T06/T07/T08/T10/T11/T12/T16), produto/conformidade (T09/T13), operação (T14/T17/T18). Os nomes das pessoas e a aceitação do risco residual devem ser definidos antes do piloto. T01, T05, T06 e T15 bloqueiam a migração até existir prova de controlo.
