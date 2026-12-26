# RELATÓRIO LOTE 00 — LOGIGATE WHATSAPP ENTERPRISE

Data: **26/12/2026**, Africa/Luanda. Estado: **auditoria documental concluída com reservas; aguarda aprovação formal**. Desenvolvimento do produto autónomo e LOTE 01 não iniciados.

## A. Estado do ambiente

| Elemento | Resultado observado |
| --- | --- |
| Directório auditado | `C:\Users\USER\.codex\worktrees\e14c\logigate` |
| Repositório | `https://github.com/apo360/logigate.git` |
| Repositório Git comum | `C:\Users\USER\Projetos\logigate\.git` |
| Branch | HEAD destacado; não existe branch activa nesta worktree |
| Commit | `de464c6e01de943c34f5cfa8cf154457840d5a62` |
| Working tree inicial | Limpa; nenhuma alteração local por preservar encontrada |
| Instruções locais | Nenhum AGENTS.md localizado nos ancestrais consultados ou nesta árvore |
| Alterações deste lote | Apenas ficheiros novos em `docs/whatsapp-enterprise/lote-00/` |

Lock: Laravel 12.69.3, Livewire 3.8.10, Volt 1.11.2, Jetstream 5.5.3, Sanctum 4.3.3, Spatie Permission 6.25.0, Auditing 14.0.6, PHPUnit 11.5.57 e Pint 1.32.1. PHP declarado `^8.2`, mas dependências Symfony resolvidas exigem `>=8.4.1`; CLI observada 8.5.10. Tailwind 3.4.4, Alpine 3.15.12, DaisyUI 4.12.2 e Vite 5.4.21; Node local 24.21.0. SDK fiscal `hongayetu/logigate-sdk v1.0.0`; não confundir com SDK de identidade.

Sem vendor, node_modules, .env ou cache de configuração nesta worktree. MySQL é o driver SQL configurado; versão/instância/isolamento não confirmados. Redis previsto, utilização real desconhecida. Queue/cache por omissão database. Não há pipeline `.github/workflows` nem dependências Horizon/Reverb demonstradas. Detalhe: [WAE-002](WAE-002-auditoria.md).

## B. Estado do módulo existente

**Implementado em código:** transporte de templates pela Cloud API oficial, normalização de telefone, credenciais por empresa cifradas, configuração/activação, diagnóstico de remetente e aplicações subscritas, GET/POST de templates AUTHENTICATION, validação do template OTP, notificações do portal, job assíncrono, controlo de duplicados e resultado incerto, webhook assinado e actualização de estados. UI do portal usa polling.

**Testes existentes:** 80 métodos nas quatro suites de portal/review/webhook, além de testes de integrações e tenancy. **Testados historicamente:** documentos de 12/12 relatam 80/450 com mocks; bateria de 23/12 relata aprovação dos mesmos quatro ficheiros. **Executados agora:** nenhum PHPUnit, por falta de isolamento e runtime instalados.

**Demonstração documentada:** um hello_world em 08/12, iniciado no Logigate, com delivered do mesmo wamid observado no painel Meta e recepção confirmada pelo destinatário. Não existe vídeo nesse registo; não equivale a OTP ou webhook persistido no ERP.

**Pendentes/ausentes:** recepção/persistência de mensagens de clientes, inbox, multioperador, CRM do produto, campanhas, IA de atendimento, API/SDK Enterprise, multi-número nativo, outbox/inbox duráveis, histórico de tentativas e reconciliação. Aprovação final Meta, aprovação real do template OTP e disponibilidade produtiva não comprovadas.

## C. Inventário técnico

[WAE-003 — inventário](WAE-003-inventario.md) contém **151 ficheiros** com os quinze campos obrigatórios, incluindo dependências directas/indirectas, tabelas, configuração, permissões, testes, segurança, decisão e validação. [JSON estruturado](inventario.json) permite evolução da matriz. Os caminhos preliminares fornecidos no pedido foram localizados.

Núcleo: PortalWhatsAppService, MetaWhatsAppManagementService, IntegracaoResolverService, HandleWhatsAppWebhookAction, WhatsAppWebhookController, SendPortalAccessWhatsApp, EmpresaIntegracao e PortalAccessNotification. Dependências: serviços OTP/links/credenciais/delivery, ClientePortal, Customer, Empresa, User, TenantContext, CompanyRbac, Gate e policies. A integração central tem clientes OAuth/project e documentação de ambiente de teste, sem validação actual do serviço.

Tabelas principais: empresa_integracoes, portal_access_notifications, cliente_portals, empresas, customers, customers_empresas, empresa_users e RBAC; jobs/cache e tabelas Honga são infra-estrutura/dependências. Migrations principais: integração de 09/06/2026, notificações de 02/12, estados de 03/12 e OTP de 12/12. Nenhuma executada.

Rotas: GET/POST `/api/webhooks/whatsapp`; `/admin/integracoes` e `/integracoes`; validação OTP e definição de senha no grupo `/portal-cliente`. Permissões: manageIntegrations/empresas.update e managePortalCredentials/customers.manage_portal_credentials, com contexto de empresa. Segredos de webhook globais em services.whatsapp; credenciais de envio na integração da empresa. Detalhe de relações: [WAE-004](WAE-004-dependencias.md).

## D. Matriz de extracção

| Decisão | Ficheiros | Interpretação |
| --- | ---: | --- |
| EXTRACT | 1 | Reutilizar verificação do controller de webhook com dependências próprias |
| REFACTOR | 29 | Separar transporte/gestão/estados de dados do portal e integração multi-serviço |
| ADAPTER | 11 | Substituir resolução de empresa/canais e contratos centrais específicos do ERP |
| KEEP | 80 | Preservar autenticação/importadores, rotas, dados e evidências do ERP |
| SHARED | 27 | Avaliar semântica de erro, testes, manifests e contratos; não copiar segredos/configuração |
| DEPRECATE | 0 | Nenhuma remoção proposta antes da drenagem e aprovação |
| UNKNOWN | 3 | Job/model/migration de TaskNotification, cujo envio externo permanece TODO |

As contagens incluem configuração, documentação e testes; não significam 151 classes a copiar. EXTRACT também necessita de adaptação de namespaces/configuração e testes. Nenhum ficheiro foi extraído, movido ou eliminado.

## E. Arquitectura

[WAE-004](WAE-004-dependencias.md) apresenta o diagrama actual; [WAE-006](WAE-006-arquitectura.md), o futuro. Proposta: monólito modular independente com API, módulos progressivos, base própria, adapter Meta, outbox/inbox, ledger de tentativas e observabilidade. Provider de envio separado de gestão/verificação/tradução de webhook.

ERP conserva clientes, processos, credenciais e geração/validação/consumo OTP. Enterprise gere canais, credenciais Meta, transporte, estados e futuros contactos/conversas/atendimento. Central fornece identidade/empresas/entitlements através de contratos a confirmar. O produto não recebe APP_KEY do ERP nem autentica o importador.

[WAE-007](WAE-007-dados.md) define entidades, campos, relações, índices, isolamento e retenção preliminar; [WAE-008](WAE-008-contratos.md), API versionada, idempotência, scopes, correlação, estados e callbacks. OTP será obtido de forma efémera ou por mecanismo cifrado com TTL a decidir; nenhuma dessas opções está implementada. Estrutura futura respeita Laravel e só cria módulos necessários ao lote.

## F. Segurança

Controlos existentes: cifra Laravel, filtros de empresa, membership, autorização por operação, propriedades Livewire bloqueadas, assinatura de corpo bruto, locks, job sem payload sensível, uso único OTP/grant e ausência de retry cego do POST.

Riscos prioritários: credencial literal em phpunit.xml (valor omitido); isolamento de DB não comprovado; autenticação e transporte misturados; último wamid apagado na repetição; resolução de tenant pela configuração actual; janela commit/dispatch sem outbox; sending sem reconciliação completa; auditoria de credenciais a confirmar. Não se afirma fuga de auditoria só por faltar exclusão explícita.

[WAE-010](WAE-010-seguranca.md) propõe controlos e levantamento de protecção de dados; [WAE-012](WAE-012-ameacas.md) trata 18 ameaças, incluindo IDOR, duplicação, replay, SSRF, abuso, prompt injection e pesquisa entre tenants. A análise considera a [Lei 22/11 publicada pela APD](https://apd.ao/fotos/frontend_1/editor2/110617_lei_22-11_de_17_junho-proteccao_dados_pessoais.pdf), sem declarar conformidade ou certificação. Prazos, transferências, subprocessadores e formalidades exigem validação própria antes do piloto.

## G. Integração Meta

App conceptual documentada: Logigate Aduaneiro; permissões messaging/management; callback documentado `https://aduaneiro.hongayetu.com/api/webhooks/whatsapp`; conta própria e de teste distintas. Os documentos relatam Business Verification e revisão em análise no início de Dezembro; não foi consultado o estado actual.

O webhook actual **processa apenas estados**, não a inbox de clientes. A gestão lista/cria templates, mas não edita/elimina/versiona/sincroniza integralmente. hello_world não comprova AUTHENTICATION do portal. O gateway temporário de demonstração só cobre links antigos, não o fluxo OTP actual.

[WAE-011](WAE-011-meta.md) compara A (reutilizar app), B (app dedicada) e C (transição faseada), sem decisão definitiva. A [documentação Meta de revisão](https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/app-review) distingue o uso próprio do uso por outras empresas; não presumir herança de aprovação. A consulta oficial também assinalou mudanças de [Embedded Signup](https://developers.facebook.com/documentation/business-messaging/whatsapp/embedded-signup/overview), que devem ser revalidadas no lote de onboarding. Não houve mudanças em apps, números, WABAs, callbacks ou permissões reais.

## H. Testes

[WAE-013](WAE-013-testes.md) separa contagens estáticas, resultados históricos e execução actual. [Rastreabilidade](rastreabilidade.md) cobre CT-01…CT-18, com método original quando existe, dependências, adaptação e teste/contrato proposto.

As 450 verificações são históricas; JUnit/logs dessa execução não estão nesta cópia. O nome logigate_testing e transacções não provam isolamento. Não foram executados testes com DB, migrations, jobs, comandos de demo ou chamadas reais. A verificação deste lote restringe-se à consistência documental, existência de fontes, JSON, referências e preservação do Git, registada em verificacao.json.

Lacunas bloqueantes para migração: concorrência/crash duráveis, API multi-tenant, persistência sem OTP, histórico por tentativa, owner/epoch, rollback e callbacks antigos. Operadores, IA e campanhas têm gates próprios antes dos seus lotes. Nenhuma aprovação de teste futuro é presumida.

## I. Migração

[WAE-009](WAE-009-migracao.md) propõe Strangler Fig: auditoria → isolamento → fundação → extracção → integração simulada → coexistência → piloto → descontinuação aprovada. Uma única autoridade por tentativa, flag por empresa/canal e epoch persistidas. Não usar dual-write ou envio paralelo.

Preservar número/app/canal e todos os wamids de tentativas; não destruir receptor ou mappings antigos enquanto houver pendentes. Unknown não pode ser convertido em novo envio no rollback. [WAE-017](WAE-017-continuidade.md) define suspensão de novos claims, reconciliação, retorno só para pedidos comprovadamente não submetidos e manutenção dos callbacks antigos. RPO/RTO e limiares operacionais continuam por aprovar.

## J. Backlog

[WAE-014](WAE-014-backlog.md) organiza os 13 lotes e onze itens prioritários, com dependências e aceitação. Prioridades imediatas: baseline isolado, configuração segura de testes, fronteira OTP, histórico de tentativas, outbox/reconciliação, contratos centrais e decisão Meta. Inbox/multioperador/CRM/automação/IA/developer center avançam nos lotes próprios, com protótipos antes do atendimento/CRM. Brief e operação em [WAE-015](WAE-015-design.md) e [WAE-016](WAE-016-operacao.md).

## K. Decisões para aprovação

| Decisão | Proposta / estado |
| --- | --- |
| Nome do repositório | logigate-whatsapp-enterprise; por aprovar |
| Local do novo projecto | `C:\Users\USER\Projetos\logigate-whatsapp-enterprise`; não criado |
| Arquitectura | Monólito modular/API-first com DB/segredos próprios e outbox/inbox |
| Stack | Compatibilidade Laravel 12/Livewire 3; PHP compatível com lock; validar suporte/CI no LOTE 01 |
| Autenticação | Adapter central com subject/tenant/membership/entitlements confirmados |
| Estratégia Meta | Escolher A, B ou C depois de confirmar impacto no App Review |
| OTP | Escolher obtenção efémera ou cofre cifrado/TTL; nunca persistir em claro |
| Migração | Strangler Fig, proprietário/epoch, sem duplicação e rollback provado |
| Próximo lote | Autorizar apenas LOTE 01 após aprovação deste relatório e decisões necessárias |

[WAE-018](WAE-018-decisoes.md) mantém onze ADRs propostos; nenhum é tratado como aceite automaticamente.

## L. Conclusão

LOTE 00 produziu os dezoito documentos preliminares WAE, inventário de 151 ficheiros, diagramas, requisitos, modelo de dados, contratos, ameaças, cenários Meta, estratégia de extracção/rollback, backlog e matriz dos 18 casos obrigatórios. Apenas documentação nova foi escrita na localização previamente proposta.

Reservas: baseline executado não reproduzido; estado Meta/produção não consultado; contratos centrais do novo produto não confirmados; decisões de OTP, retenção, operação e cenário Meta abertas. Estas reservas estão explicitadas e não foram contornadas. Não há código do produto autónomo, Laravel novo, nova branch, commit, push, operação em DB ou mensagem real deste lote.

Próximo passo: aprovação formal do relatório, selecção das decisões necessárias e autorização do LOTE 01. Até lá, o desenvolvimento do novo produto permanece suspenso conforme o pedido.
