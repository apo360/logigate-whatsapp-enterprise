# Logigate WhatsApp Enterprise

ComunicaÃ§Ã£o e documentaÃ§Ã£o em portuguÃªs de Angola; identificadores tÃ©cnicos em inglÃªs.

## Limites

- Este repositÃ³rio Ã© independente do Logigate Aduaneiro. NÃ£o escrever na worktree original do ERP nem copiar .env, credenciais, dados ou APP_KEY. O adapter do LOTE 04 sÃ³ pode ser alterado na worktree isolada aprovada.
- LOTES 01 a 08 autorizados: fundaÃ§Ã£o, identidade/MFA, empresas/RBAC, canais, integraÃ§Ã£o ERP isolada, inbox, atendimento, CRM, automaÃ§Ãµes e campanhas. ComunicaÃ§Ã£o exclusivamente simulada. NÃ£o iniciar LOTE 09 nem activar transporte Meta real sem autorizaÃ§Ã£o.
- NÃ£o enviar mensagens, criar templates, mudar apps/nÃºmeros/WABA/callbacks ou consultar configuraÃ§Ãµes Meta sem autorizaÃ§Ã£o especÃ­fica.
- NÃ£o executar migrations ou testes sobre bases persistentes sem confirmar isolamento e escopo autorizado. A suite deste repositÃ³rio sÃ³ usa a ligaÃ§Ã£o testing SQLite :memory: e recusa cache de configuraÃ§Ã£o.
- NÃ£o publicar, criar remoto ou fazer push sem autorizaÃ§Ã£o.
- Nunca persistir OTP em claro em filas, outbox, logs, histÃ³rico ou IA; OTP continua a pertencer ao ERP.

## OrganizaÃ§Ã£o

DomÃ­nio em app/Domain/<Module>, casos de uso em app/Application/<Module>, adapters em app/Infrastructure quando necessÃ¡rios. Controllers/Livewire sÃ£o entradas. NÃ£o criar mÃ³dulos vazios nem implementar abstracÃ§Ãµes de fornecedores antes do lote correspondente. Bindings em Providers.

## ValidaÃ§Ã£o

Executar composer validate --strict, composer check, npm ci e npm run build. Tests/bootstrap.php e Tests/TestCase impÃµem ambiente testing, retiram todas as ligaÃ§Ãµes persistentes e bloqueiam HTTP nÃ£o simulado. NÃ£o enfraquecer estas protecÃ§Ãµes para passar testes. Rever docs/decisions e docs/progress antes de avanÃ§ar lotes.

## Estado LOTE 02

Consultar ADR-002 e docs/progress/LOTE-02.md. Identidade central sÃ³ com credenciais prÃ³prias e contratos confirmados; nÃ£o associar contas por email/NIF. Contexto de tenant validado em cada pedido e limpo ao sair. Global scopes nÃ£o substituem policies/FKs. A aplicaÃ§Ã£o usa MFA local; o OTP do importador nÃ£o pertence a este repositÃ³rio. O executor tools/migrate-local.php sÃ³ aceita o SQLite exclusivo de desenvolvimento, nunca produÃ§Ã£o.

## Estado LOTE 03

Consultar ADR-003 e docs/progress/LOTE-03.md. SimulationOnly exige testing e SQLite :memory: exclusivo, mesmo com HTTP geral activo. NÃ£o remover este bloqueio. Jobs/outbox sÃ³ transportam IDs; tentativas incertas nÃ£o sÃ£o reenviadas. Manter snapshots, credenciais histÃ³ricas e recibos. OTP/ERP permanecem fora deste mÃ³dulo atÃ© ao LOTE 04.

## Estado LOTE 04

Consultar ADR-004 e docs/progress/LOTE-04.md. OTP continua no ERP; sÃ³ referÃªncias persistem no Enterprise. NÃ£o remover os guards de memÃ³ria/simulaÃ§Ã£o. Owner/epoch sÃ£o por tentativa e nÃ£o mudam com flags. NÃ£o repetir provider unknown nem usar fallback legado. Preservar estados/callbacks e bindings histÃ³ricos; patch ERP nunca inclui a antiga configuraÃ§Ã£o de testes com credencial literal.

## Estado LOTES 05â€“08

Consultar os relatÃ³rios LOTE-05.md a LOTE-08.md em docs/progress e docs/operations/lotes-05-08.md. Acesso inclui canal e departamento, alÃ©m do tenant. Inbox por polling autenticado; anexos privados cifrados. Campanhas exigem aprovaÃ§Ã£o independente e consentimento fixado; rever novamente antes do transporte. NÃ£o repetir mensagens unknown nem contornar a gestÃ£o de retries por ERP/campanha/fluxo. Fluxos declarativos, sem cÃ³digo ou destinos arbitrÃ¡rios. Todos os processadores continuam exclusivamente em memÃ³ria e com HTTP simulado; nenhum scheduler/worker operacional Ã© iniciado.

## Interfaces M01â€“M04 e ensaios Meta

Autorizados construÃ§Ã£o e testes das interfaces e preparaÃ§Ã£o de dois percursos para whatsapp_business_management/whatsapp_business_messaging. NÃ£o equivale a autorizaÃ§Ã£o de transporte/submissÃ£o real. O harness tools/interface-demo sÃ³ usa bootstrap de testes, loopback e dados fictÃ­cios em memÃ³ria; nunca registar o seu login/fixture como rota do produto. Preservar middleware LivewireWorkspace, que envolve o pedido inteiro e limpa o contexto, e as regressÃµes HTTP de revogaÃ§Ã£o. VÃ­deos ENSAIO nÃ£o sÃ£o prova real para App Review; ver docs/meta/APP-REVIEW-ROTEIROS.md. Imagens de referÃªncia nÃ£o recebidas nesta entrega.

## Ambiente separado Meta Review

Interfaces aprovadas; autorizado preparar um ambiente prÃ³prio para gravar dois vÃ­deos, sem envios reais nesta fase. Worktree logigate-whatsapp-meta-test, branch codex/meta-review-environment, porta loopback 8012. NÃ£o importar .env, APP_KEY, bases ou credenciais do ERP/Enterprise original. NÃ£o provisionar/alterar activos Meta nem registar callbacks nesta preparaÃ§Ã£o. O bootstrap recusa outro directÃ³rio/branch e nÃ£o substitui instalaÃ§Ãµes existentes. SimulationOnly continua intacto; nÃ£o existe flag para activar transporte real.

## Recolha de activos Meta â€” 29/12/2026

Autorizada a configuraÃ§Ã£o dos activos no ambiente de teste, sem envios reais e preservando a integraÃ§Ã£o existente. A recolha local admite IDs/metadados fornecidos pelo utilizador, ainda nÃ£o verificados. NÃ£o implica autorizaÃ§Ã£o para substituir callback de app partilhada, criar/sincronizar templates reais ou activar transporte. Confirmar app_relationship antes de alteraÃ§Ãµes externas. Nenhum segredo deve entrar em inputs JSON, inventÃ¡rio, logs ou Git; os guards de envio permanecem intactos.

## ValidaÃ§Ã£o Meta apenas por consultas â€” 29/12/2026

Autorizada explicitamente a validaÃ§Ã£o do token privado e dos activos fornecidos apenas por GET. tools/meta-review/readonly.py Ã© independente do transporte Laravel, usa o host Graph fixo e uma lista fechada de consultas, nÃ£o segue redirects e nÃ£o regista token, URLs autenticadas nem mensagens brutas de erro. O relatÃ³rio filtrado fica em storage/app/meta-review/meta-readonly-validation.json, ignorado pelo Git. Esta autorizaÃ§Ã£o nÃ£o permite envios, registos, subscriÃ§Ãµes, alteraÃ§Ãµes de permissÃµes/callbacks ou activaÃ§Ã£o de transporte. SimulationOnly e os bootstraps de teste permanecem intactos.

## PreparaÃ§Ã£o da transferÃªncia do teste Enterprise â€” 29/12/2026

Autorizado localizar o callback actual por GET e preparar exclusivamente o teste WhatsApp Enterprise para logigate.hongayetu.com. NÃ£o alterar o ERP nem a integraÃ§Ã£o/app/callback actuais. tools/meta-review/transfer.py produz apenas um pacote local sem segredos, bases ou harness pÃºblico; nÃ£o publica nem instala no servidor. O callback confirmado permanece https://aduaneiro.hongayetu.com/api/webhooks/whatsapp. A configuraÃ§Ã£o remota depende de inventÃ¡rio autenticado do virtual host; nÃ£o assumir que o domÃ­nio estÃ¡ livre. Ver docs/operations/logigate-test-transfer.md.

## MigraÃ§Ã£o inicial para a EC2 de teste â€” 29/12/2026

O utilizador criou logigate-cpaas e autorizou preparar o servidor e comeÃ§ar a migrar o Enterprise. Autorizados instalaÃ§Ã£o do runtime, directÃ³rio exclusivo, chave/configuraÃ§Ã£o novas e base de teste vazia apenas nessa EC2. Preservar ERP, app Meta, callbacks e DNS actuais; nenhum envio real. A instÃ¢ncia estÃ¡ na VPC padrÃ£o, com SG prÃ³prio; nÃ£o afirmar VPC exclusiva. deploy/ec2 prepara ingresso sÃ³ em loopback e PHP sem rede, mantendo SimulationOnly intacto. NÃ£o publicar o harness local nem importar credenciais/bases. A chave SSH permanece em Downloads, fora de pacotes e Git.

## Fluxo Windows â†’ GitHub â†’ EC2 â€” 29/12/2026

O utilizador esclareceu que nÃ£o pretende apontar qualquer subdomÃ­nio nesta fase. Windows Ã© a origem do desenvolvimento, GitHub serve o versionamento/CI e a EC2 Ã© o teste online. Esta orientaÃ§Ã£o substitui o destino de domÃ­nio previsto na preparaÃ§Ã£o anterior; nÃ£o alterar DNS. A instalaÃ§Ã£o privada inicial nÃ£o equivale a callback pÃºblico nem a deploy integrado com GitHub. Identificar o repositÃ³rio remoto antes de publicar cÃ³digo. Preservar segredos fora do Git, shared exclusivo da EC2, SimulationOnly e o callback da app actual. Ver deploy/ec2/README.md para o estado e as etapas pendentes.


## Consolidação no Enterprise — 29/12/2026

O utilizador autorizou integrar a worktree de teste no logigate-whatsapp-enterprise e remover a pasta logigate-whatsapp-meta-test. A raiz actual é logigate-whatsapp-enterprise, branch codex/interfaces-meta-review. As referências anteriores à worktree de teste são históricas. O perfil Meta local passa a usar storage/app/meta-review/local.env e database/meta-review.sqlite; nunca substituir .env nem database/development.sqlite. Os scripts review:check e review:serve usam este perfil, mantendo loopback 8012 e fixtures em memória. O arquivo privado em storage/app/consolidation conserva os ficheiros locais anteriores e os seus hashes, fora do Git. Manter ERP, EC2, DNS, integração Meta e SimulationOnly preservados. A consolidação não publica código nem activa transporte.


## Independência e retirada local no ERP — 29/12/2026

O utilizador solicitou comparar os produtos e retirar o WhatsApp do ERP. O desenvolvimento WhatsApp pertence exclusivamente a esta pasta Enterprise. Foi preparada a retirada no código do ERP numa branch isolada, sem publicação/deploy ou alterações externas. A proibição anterior de tocar no ERP aplica-se fora desse escopo específico. Não transferir credenciais, APP_KEY ou bases. O adapter LOTE 04 é opcional e desactivado, e o patch preservado é histórico, não deve ser aplicado ao ERP retirado. Independência do ERP não dispensa configurar a identidade central própria nem a app Meta dedicada. Não activar transporte ou alterar o callback actual. Ver docs/operations/erp-separation.md.
