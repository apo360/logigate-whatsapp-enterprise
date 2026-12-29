# Ambiente Meta Test separado — operação

Estado em 27/12/2026: preparado para ensaios locais das duas gravações; transporte real bloqueado. As interfaces foram aprovadas. Esta fase não provisiona activos Meta, não regista callbacks e não efectua envios reais.

## Localização e separação

| Elemento | Valor |
| --- | --- |
| Directório | C:/Users/USER/Projetos/logigate-whatsapp-meta-test |
| Branch | codex/meta-review-environment |
| Base aprovada | 817fd024b813172462bb95e66092075de4df2be8 |
| Acesso | http://127.0.0.1:8012, com URL temporário de entrada |
| Configuração | .env gerado neste ambiente, nunca copiado |
| Chave | Exclusiva, aleatória, não versionada |
| Base local | database/development.sqlite exclusiva, 67 tabelas e zero dados operacionais |
| Dados do ensaio | Apenas testing SQLite :memory:, apagados ao encerrar o worker |
| Sessão de acesso | Cookie wae_meta_review_access, separado do ensaio 8011 |
| Sessão normal/cache | Cookie wae_meta_review_session e prefixo wae_meta_review_ |
| Ficheiros de gravação | storage/app/ui-evidence, apenas nesta worktree |

É uma worktree com branch/índice próprios; os objectos Git são partilhados com o repositório Enterprise. vendor, node_modules, configuração, SQLite, caches e logs pertencem ao novo directório. O ERP original, o adapter 04 e o Enterprise existente não recebem configurações ou alterações funcionais desta entrega. Não foi parado ou reconfigurado o servidor anterior da porta 8011.

## Utilizar o ambiente já preparado

```
npm run review:check
npm run review:serve
```

Se o servidor já estiver em execução, abrir o URL temporário actual em storage/logs/interface-demo.json. O arranque imprime esse URL. A entrada inicia apenas a sessão fictícia; não é login alternativo na aplicação normal. O navegador mostra META TEST · SEM ENVIOS e o aviso de simulação. Não publicar nem encaminhar esta porta para a Internet.

O arranque exige o preflight. O inspector verifica o directório/branch, a chave, a base exclusiva vazia, os bloqueios de HTTP/filas/email/broadcast/central e o inventário de activos vazio ou apenas com IDs não verificados, mantendo os bloqueios. Um segundo arranque não substitui o processo existente nem os seus logs: a porta é reservada antes de criar o worker.

O wrapper lê só configuração local desta worktree. O worker de ensaio usa o bootstrap de testes e chave efémera, remove todas as ligações persistentes antes dos providers e intercepta HTTP. O inventário storage/app/meta-review/assets.json não contém segredos e não é publicado por HTTP. .env, storage, tests, tools, deploy e vendor não são recursos web do bridge.

## Testar e ensaiar os vídeos

Com o servidor acabado de arrancar, com fixtures limpas:

```
npm run review:test:ui
npm run record:ui
```

A suite de revisão executa oito percursos aprovados e quatro provas específicas do ambiente. O script de gravação cria os dois ficheiros ENSAIO em storage/app/ui-evidence: management e messaging. São gravações fictícias para praticar; não comprovam entrega no WhatsApp ou uso real das permissões. A suite de escrita espera fixtures limpas: parar e reiniciar antes de a repetir.

Para encerrar, Ctrl+C no terminal do servidor. O worker filho termina e a memória desaparece. Não apagar ledgers de aplicações existentes nem usar comandos genéricos para parar todos os processos PHP. Se for necessário terminar um PID, confirmar antes a linha de comando e o directório logigate-whatsapp-meta-test. O ficheiro interface-demo.json contém o PID do servidor deste ambiente.

## Recriar noutro momento

O ambiente actual já está provisionado; não repetir o bootstrap sobre o .env existente. Numa worktree nova com o nome/branch dedicados e sem configuração anterior:

1. Instalar os locks com composer install e npm ci; instalar Chromium de QA com npx playwright install chromium.
2. Executar npm run review:prepare, que gera chave/configuração próprias e recusa substituições ou outro directório.
3. Executar composer validate --strict, composer check e npm run build.
4. Aplicar schema apenas com php tools/migrate-local.php; o runner só aceita o SQLite exclusivo desta worktree.
5. Executar npm run review:check e arrancar o servidor.

Não copiar .env, APP_KEY, bases, tokens, credenciais ou vendor do ERP. A configuração actual da central permanece desactivada e sem credenciais reais. O callback local de autenticação central reservado nesta configuração não é um callback Meta registado.

## Preparação futura da gravação final Meta

O inventário deploy/meta-review/assets.example.json define os campos ainda por confirmar: app, business portfolio, WABA, número, destinatário de teste autorizado, origem HTTPS e callback próprios do ambiente. O ficheiro activo é privado/ignorado pelo Git. Todos os IDs permanecem nulos; callback_registered, transport_enabled e approved_real_send permanecem false.

Não preencher esse ficheiro para tentar activar envios: ele não é uma configuração do provider. SimulationOnly está intacto e não existe activação de transporte por flag .env. A fase de operação real exigirá autorização separada e homologação dos activos/destinos e credenciais exclusivos, preservando o ERP e a integração actual.

Para os dois ficheiros finais de aprovação ainda faltam evidência real de criação de template e recepção visível no cliente WhatsApp, num ambiente autorizado. HTTPS público, registo de callback, acesso do revisor e submissão não foram executados nesta preparação. Ver ../meta/APP-REVIEW-ROTEIROS.md. Não se promete aprovação da Meta.

## Recolha de activos autorizada — 29/12/2026

A configuração dos activos de teste foi autorizada sem envios reais. O importador offline recebe apenas IDs/metadados fornecidos pelo utilizador; não valida essas informações na Meta, não associa canais no provider e não altera os callbacks.

Dados iniciais: App ID, Business Portfolio ID, WABA ID, Phone Number ID, telefone exibido e indicação de a app/número serem separados ou partilhados com o ERP. A origem HTTPS pode ficar pendente. O destinatário de teste só será necessário numa fase de comunicação autorizada.

Usar o modelo deploy/meta-review/assets-input.example.json num ficheiro privado e executar `npm run review:assets -- --input CAMINHO_DO_FICHEIRO`. Os IDs devem ser strings numéricas, não números JSON. O resultado só actualiza storage/app/meta-review/assets.json, fora do Git. Estados: IDs ainda não fornecidos ou fornecidos/não verificados. O preflight nunca marca a submissão real como pronta.

Não incluir Access Token, App Secret, senhas ou códigos no JSON ou no chat. Esses segredos serão tratados separadamente em armazenamento local privado quando forem necessários; o verify token será gerado localmente. Não reutilizar credenciais do ERP.

Se a app for partilhada com o ERP ou essa relação for desconhecida, a decisão de separação de callbacks fica pendente. Não substituir o callback actual nem executar o botão de teste/envio no painel nesta recolha. Mesmo com IDs completos, os quatro flags de activação permanecem false e SimulationOnly mantém o bloqueio.

Referência dos activos e permissões: [colecção oficial Meta](https://www.postman.com/meta/whatsapp-business-platform/collection/wlk6lh4/whatsapp-cloud-api). Nenhuma chamada autenticada à Meta foi efectuada nesta preparação.

## Validação autorizada por GET — 29/12/2026

Após autorização expressa, executar `python tools/meta-review/readonly.py` apenas nesta worktree. O token é lido directamente de storage/app/meta-review/credentials.env; nunca o passar por argumentos, JSON, logs ou Git. O relatório privado filtrado está em storage/app/meta-review/meta-readonly-validation.json. O utilitário faz no máximo nove GET aos IDs do inventário, sem seguir redirects, sem arrancar Laravel e sem alterar a integração. Metadados que indiquem token inválido ou app diferente interrompem a execução. A falta de acesso a uma consulta deve ficar como não verificada; não corrigir permissões automaticamente.

Na consulta de 29/12/2026, o token USER estava válido, correspondia à app esperada e continha whatsapp_business_management e whatsapp_business_messaging. App, WABA, número e portefólio eram acessíveis; a associação do número à WABA foi confirmada. A propriedade da WABA pelo portefólio não foi confirmada: HTTP 403, código Meta 200. A app esperada não apareceu na lista de subscrições devolvida. Não foram alteradas subscrições.

O número devolveu code_verification_status=EXPIRED. Este é o estado de verificação do número, distinto da validade do token; não foi feito qualquer pedido de código ou registo. O callback observado ao nível da app aponta ao domínio aduaneiro.hongayetu.com; o relatório conserva apenas domínio e impressão SHA-256, sem caminho ou parâmetros. Não foi substituído ou registado callback.

Estas consultas não provam capacidade de entrega/recepção nem tornam o ambiente pronto para App Review. O transporte da aplicação continua bloqueado. O token é temporário e a validade deve ser novamente confirmada quando houver autorização para a fase seguinte; não o renovar ou activar operações automaticamente. Para testar o verificador sem rede: `python tools/meta-review/test_readonly.py`.
