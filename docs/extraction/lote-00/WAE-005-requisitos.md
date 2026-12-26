# WAE-005 — Especificação preliminar de requisitos

Cada requisito é proposta até aprovação. Prioridade P0: bloqueia segurança/equivalência; P1: necessário ao núcleo/piloto; P2: evolução. Os módulos completos não serão implementados no LOTE 01.

| ID / módulo | Requisito e critério de aceitação | Prioridade / lote | Evidência actual |
| --- | --- | --- | --- |
| RF-01 / M01 Dashboard | Indicadores por tenant de volume, entregas, conversas, operadores, custos e ligações; totais conciliáveis com eventos e sem cruzamento de empresas | P2 / 05, 11 | Não localizado dashboard WhatsApp dedicado |
| RF-02 / M02 Canais | Várias contas/números por empresa, onboarding, credenciais, estado, diagnóstico e separação teste/produção; dois números do mesmo tenant e outro tenant isolados | P0 / 02–03 | Uma integração por empresa/provider; diagnóstico parcial |
| RF-03 / M03 Inbox | Receber/enviar, pesquisar, multimédia, respostas rápidas, notas, etiquetas, estados e encaminhamento; inbound duplicado cria só uma mensagem | P1 / 05 | Só recibos de estados, sem inbox |
| RF-04 / M04 Atendimento | Equipas/departamentos, filas, disponibilidade, horários, prioridades, SLA e transferências; atribuições concorrentes não criam dois proprietários activos | P1 / 06 | Não localizado |
| RF-05 / M05 CRM | Contactos, empresas, leads, oportunidades, pipeline, segmentos, campos, actividades/tarefas e consentimentos; relações não atravessam tenants | P2 / 07 | Customer aduaneiro não equivale a CRM do produto |
| RF-06 / M06 Templates | Catálogo, criação, sync, categorias/idiomas/variáveis, preview, aprovação/rejeição e versões; envio aponta à versão exacta e rejeita modelo não utilizável | P1 / 03 | GET/POST e validação OTP; paginação/versões ausentes |
| RF-07 / M07 Transaccionais | API para OTP, pagamentos, confirmações, lembretes, processos e documentos; ERP autoriza e gera OTP, produto só transporta; falha não corrompe credencial | P0 / 03–04 | Fluxo OTP/links do portal, não API genérica |
| RF-08 / M08 Automação | Gatilho, condição, acção, horário, agendamento, pausa/retoma, distribuição e webhooks; trigger repetido não envia duas vezes e cancelamento trava acções pendentes | P2 / 08 | Não localizado motor de comunicação |
| RF-09 / M09 Campanhas | Segmentos, opt-in, agenda, personalização, revisão, limites, cancelamento, supressão e custos; revalidar autorização imediatamente antes do envio | P2 / 08 | Não localizado; vedado spam/evasão |
| RF-10 / M10 IA | Agente e assistente de operador, intenções, RAG, resumos, sugestões, leads e handoff; dados/ACL por tenant e nenhum OTP em contexto | P2 / 09 | Dependência OpenAI JS não comprova atendimento IA |
| RF-11 / M11 Relatórios | Volumes, entregas/leituras/falhas, resposta/resolução, equipa/operador, templates, custos e IA; reconciliar ledger e permitir filtros autorizados | P2 / 11 | Só apresentação de estado no portal |
| RF-12 / M12 Developer Center | API REST/OpenAPI, apps/scopes, chaves, webhooks, sandbox, SDK PHP, quotas e histórico; integrador só consulta recursos concedidos | P1 / 04, 10 | Sem API Enterprise |
| RF-13 / M13 Administração | Empresas, utilizadores, perfis/permissões, departamentos, subscrições, entitlements/quotas, auditoria e região; revogação impede operações protegidas | P0 / 02, 11 | ERP tem modelos/central; produto novo sem implementação |

| ID | Requisito transversal / critério verificável | Prioridade |
| --- | --- | --- |
| RNF-01 | Tenant em recursos, relações, jobs, cache, storage, websocket e pesquisa; testes negativos independentes do plano | P0 |
| RNF-02 | Segredos cifrados/cofre, rotação e RBAC/MFA; teste de ausência de valores em serialização/auditoria | P0 |
| RNF-03 | Sem OTP em claro em persistência, filas, erros, IA ou histórico; inspecção dos sinks com fixtures | P0 |
| RNF-04 | Idempotência de pedido, tentativa e evento; nenhum retry indiscriminado após resultado incerto | P0 |
| RNF-05 | Separar received/queued/accepted/sent/delivered/read/failed/unknown na API/UI | P0 |
| RNF-06 | Outbox/inbox duráveis, recovery de crash e callbacks antigos durante mudança/rollback | P0 |
| RNF-07 | Observabilidade com correlação, métricas e alertas sem payload sensível; reconciliação auditável | P1 |
| RNF-08 | Consentimento/finalidade, minimização, retenção/eliminação e exportação conforme política aprovada | P0 antes do piloto |
| RNF-09 | UI responsiva, teclado, contraste, modo claro/escuro; pt-AO, en, fr; protótipos aprovados antes do CRM/atendimento | P1 |
| RNF-10 | CI isolada, locks reproduzíveis, PHPUnit/Pint e análise estática; nenhuma chamada externa não simulada nos testes | P1 |
| RNF-11 | Capacidade, RPO/RTO, SLO e custos com valores definidos por carga e orçamento aprovados; ensaio antes de produção | P1 |
| RNF-12 | Proveniência de ficheiros e decisões em ADR; rastreabilidade requisito→código→teste→evidência por release | P1 |
| RNF-13 | API com scopes, limites, erros sanitizados, correlação e versionamento; compatibilidade coberta por contratos | P0 |
| RNF-14 | Só Cloud API oficial; nenhum adapter de WhatsApp Web ou canal adicional sem necessidade aprovada | P0 |

Dependências: central/identidade antes de concessões multiempresa; canais/credenciais antes de transporte; transporte antes de adapter ERP/inbox; contactos/conversas antes de CRM/IA; consentimentos e medição antes de campanhas comerciais. As 18 condições de regressão exigidas pelo pedido têm IDs CT-01…CT-18 em [rastreabilidade](rastreabilidade.md).

Pendências de requisitos: proprietário de cada processo; volumes/concorrência; prazos de retenção; política de revogação/indisponibilidade central; residência de dados/subprocessadores; política de multimédia; metas operacionais; limites comerciais e tarifário. A falta destas decisões não autoriza valores fixos arbitrários.
