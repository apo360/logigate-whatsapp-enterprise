# Logigate WhatsApp Enterprise

Comunicação e documentação em português de Angola; identificadores técnicos em inglês.

## Limites

- Este repositório é independente do Logigate Aduaneiro. Não escrever na worktree original do ERP nem copiar .env, credenciais, dados ou APP_KEY. O adapter do LOTE 04 só pode ser alterado na worktree isolada aprovada.
- LOTES 01 a 08 autorizados: fundação, identidade/MFA, empresas/RBAC, canais, integração ERP isolada, inbox, atendimento, CRM, automações e campanhas. Comunicação exclusivamente simulada. Não iniciar LOTE 09 nem activar transporte Meta real sem autorização.
- Não enviar mensagens, criar templates, mudar apps/números/WABA/callbacks ou consultar configurações Meta sem autorização específica.
- Não executar migrations ou testes sobre bases persistentes sem confirmar isolamento e escopo autorizado. A suite deste repositório só usa a ligação testing SQLite :memory: e recusa cache de configuração.
- Não publicar, criar remoto ou fazer push sem autorização.
- Nunca persistir OTP em claro em filas, outbox, logs, histórico ou IA; OTP continua a pertencer ao ERP.

## Organização

Domínio em app/Domain/<Module>, casos de uso em app/Application/<Module>, adapters em app/Infrastructure quando necessários. Controllers/Livewire são entradas. Não criar módulos vazios nem implementar abstracções de fornecedores antes do lote correspondente. Bindings em Providers.

## Validação

Executar composer validate --strict, composer check, npm ci e npm run build. Tests/bootstrap.php e Tests/TestCase impõem ambiente testing, retiram todas as ligações persistentes e bloqueiam HTTP não simulado. Não enfraquecer estas protecções para passar testes. Rever docs/decisions e docs/progress antes de avançar lotes.

## Estado LOTE 02

Consultar ADR-002 e docs/progress/LOTE-02.md. Identidade central só com credenciais próprias e contratos confirmados; não associar contas por email/NIF. Contexto de tenant validado em cada pedido e limpo ao sair. Global scopes não substituem policies/FKs. A aplicação usa MFA local; o OTP do importador não pertence a este repositório. O executor tools/migrate-local.php só aceita o SQLite exclusivo de desenvolvimento, nunca produção.

## Estado LOTE 03

Consultar ADR-003 e docs/progress/LOTE-03.md. SimulationOnly exige testing e SQLite :memory: exclusivo, mesmo com HTTP geral activo. Não remover este bloqueio. Jobs/outbox só transportam IDs; tentativas incertas não são reenviadas. Manter snapshots, credenciais históricas e recibos. OTP/ERP permanecem fora deste módulo até ao LOTE 04.

## Estado LOTE 04

Consultar ADR-004 e docs/progress/LOTE-04.md. OTP continua no ERP; só referências persistem no Enterprise. Não remover os guards de memória/simulação. Owner/epoch são por tentativa e não mudam com flags. Não repetir provider unknown nem usar fallback legado. Preservar estados/callbacks e bindings históricos; patch ERP nunca inclui a antiga configuração de testes com credencial literal.

## Estado LOTES 05–08

Consultar os relatórios LOTE-05.md a LOTE-08.md em docs/progress e docs/operations/lotes-05-08.md. Acesso inclui canal e departamento, além do tenant. Inbox por polling autenticado; anexos privados cifrados. Campanhas exigem aprovação independente e consentimento fixado; rever novamente antes do transporte. Não repetir mensagens unknown nem contornar a gestão de retries por ERP/campanha/fluxo. Fluxos declarativos, sem código ou destinos arbitrários. Todos os processadores continuam exclusivamente em memória e com HTTP simulado; nenhum scheduler/worker operacional é iniciado.

## Interfaces M01–M04 e ensaios Meta

Autorizados construção e testes das interfaces e preparação de dois percursos para whatsapp_business_management/whatsapp_business_messaging. Não equivale a autorização de transporte/submissão real. O harness tools/interface-demo só usa bootstrap de testes, loopback e dados fictícios em memória; nunca registar o seu login/fixture como rota do produto. Preservar middleware LivewireWorkspace, que envolve o pedido inteiro e limpa o contexto, e as regressões HTTP de revogação. Vídeos ENSAIO não são prova real para App Review; ver docs/meta/APP-REVIEW-ROTEIROS.md. Imagens de referência não recebidas nesta entrega.

## Ambiente separado Meta Review

Interfaces aprovadas; autorizado preparar um ambiente próprio para gravar dois vídeos, sem envios reais nesta fase. Worktree logigate-whatsapp-meta-test, branch codex/meta-review-environment, porta loopback 8012. Não importar .env, APP_KEY, bases ou credenciais do ERP/Enterprise original. Não provisionar/alterar activos Meta nem registar callbacks nesta preparação. O bootstrap recusa outro directório/branch e não substitui instalações existentes. SimulationOnly continua intacto; não existe flag para activar transporte real.

## Recolha de activos Meta — 29/12/2026

Autorizada a configuração dos activos no ambiente de teste, sem envios reais e preservando a integração existente. A recolha local admite IDs/metadados fornecidos pelo utilizador, ainda não verificados. Não implica autorização para substituir callback de app partilhada, criar/sincronizar templates reais ou activar transporte. Confirmar app_relationship antes de alterações externas. Nenhum segredo deve entrar em inputs JSON, inventário, logs ou Git; os guards de envio permanecem intactos.

## Validação Meta apenas por consultas — 29/12/2026

Autorizada explicitamente a validação do token privado e dos activos fornecidos apenas por GET. tools/meta-review/readonly.py é independente do transporte Laravel, usa o host Graph fixo e uma lista fechada de consultas, não segue redirects e não regista token, URLs autenticadas nem mensagens brutas de erro. O relatório filtrado fica em storage/app/meta-review/meta-readonly-validation.json, ignorado pelo Git. Esta autorização não permite envios, registos, subscrições, alterações de permissões/callbacks ou activação de transporte. SimulationOnly e os bootstraps de teste permanecem intactos.

## Preparação da transferência do teste Enterprise — 29/12/2026

Autorizado localizar o callback actual por GET e preparar exclusivamente o teste WhatsApp Enterprise para logigate.hongayetu.com. Não alterar o ERP nem a integração/app/callback actuais. tools/meta-review/transfer.py produz apenas um pacote local sem segredos, bases ou harness público; não publica nem instala no servidor. O callback confirmado permanece https://aduaneiro.hongayetu.com/api/webhooks/whatsapp. A configuração remota depende de inventário autenticado do virtual host; não assumir que o domínio está livre. Ver docs/operations/logigate-test-transfer.md.

## Migração inicial para a EC2 de teste — 29/12/2026

O utilizador criou logigate-cpaas e autorizou preparar o servidor e começar a migrar o Enterprise. Autorizados instalação do runtime, directório exclusivo, chave/configuração novas e base de teste vazia apenas nessa EC2. Preservar ERP, app Meta, callbacks e DNS actuais; nenhum envio real. A instância está na VPC padrão, com SG próprio; não afirmar VPC exclusiva. deploy/ec2 prepara ingresso só em loopback e PHP sem rede, mantendo SimulationOnly intacto. Não publicar o harness local nem importar credenciais/bases. A chave SSH permanece em Downloads, fora de pacotes e Git.

## Fluxo Windows → GitHub → EC2 — 29/12/2026

O utilizador esclareceu que não pretende apontar qualquer subdomínio nesta fase. Windows é a origem do desenvolvimento, GitHub serve o versionamento/CI e a EC2 é o teste online. Esta orientação substitui o destino de domínio previsto na preparação anterior; não alterar DNS. A instalação privada inicial não equivale a callback público nem a deploy integrado com GitHub. Identificar o repositório remoto antes de publicar código. Preservar segredos fora do Git, shared exclusivo da EC2, SimulationOnly e o callback da app actual. Ver deploy/ec2/README.md para o estado e as etapas pendentes.
