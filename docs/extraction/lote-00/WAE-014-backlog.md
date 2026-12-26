# WAE-014 — Roadmap e backlog

Não é autorização para iniciar desenvolvimento. Esforço/prazos comerciais dependem de equipa, volumes e decisões; não foram inventadas estimativas.

| Épico / lote | Funcionalidades e entrega | Prioridade | Dependências | Critérios de aceitação |
| --- | --- | --- | --- | --- |
| E00 / 00 Auditoria | Inventário, contratos propostos, riscos, regressão e decisões | P0 | Código/documentação/fonte oficial | Relatório aprovado; baseline executado identificado como pendente |
| E01 / 01 Fundação | Repositório Laravel autónomo, segredos/DB próprios, CI, módulos iniciais e checks | P0 | Aprovação 00 e localização | Instalação reprodutível isolada, sem dados/segredos ERP, CI sem Meta real |
| E02 / 02 Identidade/canais | Tenant, membership, RBAC, MFA administrativo, central, apps/contas/números/credenciais | P0 | E01 e contratos central/Meta | Dois tenants e múltiplos números sem fuga; revogação demonstrada |
| E03 / 03 Comunicação | Adapter Meta, templates, mensagens/tentativas, fila, outbox/inbox, estados e dedupe | P0 | E02 e desenho de dados | CT-03…09, CT-17…18 em sandbox; unknown sem reenvio |
| E04 / 04 ERP | Adapter, OTP efémero, API/callbacks, flags, owner/epoch e rollback | P0 | E03 e ADR OTP | CT-01/02/11…14/17/18 e regressão do portal; um backend por envio |
| E05 / 05 Inbox | Inbound, contactos, conversas, multimédia, pesquisa, notas, etiquetas e realtime | P1 | E03/04; protótipo | Deduplicação inbound, media privada, pesquisa e canais privados isolados |
| E06 / 06 Atendimento | Equipas, departamentos, operadores, filas, assignments, horários, transferências e SLA | P1 | E05; protótipo | CT-10, concorrência de atribuição e escalonamento humano |
| E07 / 07 CRM | Leads, oportunidades, pipelines, actividades, campos e segmentos | P2 | E05/06; design | Relações tenant-aware e histórico comercial autorizado |
| E08 / 08 Automações/campanhas | Fluxos versionados, gatilhos, agenda, consentimento, revisão, limites e cancelamento | P2 | E05/07; política de consentimentos | CT-16, cancelamento e revogação no instante do envio |
| E09 / 09 IA | Knowledge base/RAG, assistente, classificação, resumos, agente e handoff | P2 | E05/06; termos/dados aprovados | CT-15, nenhum OTP no contexto, tools autorizadas e fallback humano |
| E10 / 10 Developer Center | OpenAPI pública, SDK PHP, apps/scopes, sandbox, webhooks e monitorização | P1 | API interna E04 estável | Contratos publicados/versionados e testes de compatibilidade; SSRF bloqueado |
| E11 / 11 Planos/relatórios | Entitlements, quotas, ledger de utilização, custos e dashboards | P1 | E02/03; contratos comerciais | Custos por fonte/versão e uso idempotente; segurança igual em todos os planos |
| E12 / 12 Lançamento | Segurança/conformidade, revisão Meta, piloto, operação e documentação | P0 para produção | Gates anteriores aplicáveis | Provas reais autorizadas, restore/rollback e decisão formal de lançamento |

## Itens de preparação prioritários

| Item | Problema concreto | Aceitação |
| --- | --- | --- |
| B01 | Baseline sem execução nesta cópia | Sandbox comprovada e JUnit dos 80 testes focados por commit |
| B02 | Credencial literal em phpunit.xml | Remoção segura e decisão de rotação pelo responsável; segredo fora do Git |
| B03 | Tentativa antiga perde provider ID | Ledger de tentativas/canais e teste de callback anterior após retry |
| B04 | Intervalo afterCommit→dispatch | Outbox recuperável sem dados OTP e crash test em cada fronteira |
| B05 | Resultado incerto sem reconciliador | Playbook/estado explícito, operador não consegue provocar novo envio sem resolução aprovada |
| B06 | Uma integração por empresa/provider | Modelo multi-número e migration futura testada em sandbox |
| B07 | Contratos central específicos do ERP | Documento de issuer/subject/empresa/entitlements validado com central de teste autorizada |
| B08 | OTP no novo limite de rede | ADR com obtenção efémera/cofre, threat model, TTL e prova de não persistência |
| B09 | Revisão Meta com documentos de épocas diferentes | Estado actual confirmado pelo proprietário e evidências novas autorizadas, sem apagar as antigas |
| B10 | Auditoria de credenciais por confirmar | Teste efectivo do Auditing e configuração de lista positiva |
| B11 | Gateway/roteiro de link não serve OTP | Adaptação futura isolada e prova das rotas OTP sem enviar mensagens reais automaticamente |

B01–B11 estão abertos; nenhum foi corrigido em código neste lote. O próximo lote autorizado deve ser apenas E01, sem ativar serviços/canais reais ou assumir aprovação dos ADRs pendentes.
