> Estado actual após consolidação em 29/12/2026: o código e as ferramentas foram integrados em `logigate-whatsapp-enterprise`, branch `codex/interfaces-meta-review`. A antiga worktree de teste foi removida após a verificação. O perfil privado usa `storage/app/meta-review/local.env` e `database/meta-review.sqlite`, preservando o `.env` e a base de desenvolvimento do Enterprise. `npm run review:check` valida o perfil; `npm run review:serve` inicia apenas o ensaio em memória no loopback 8012. Não executar `tools/migrate-local.php` para actualizar a base de revisão: esse executor pertence à base de desenvolvimento. A instalação EC2 permanece separada. As instruções abaixo documentam a preparação anterior e não devem recriar a pasta eliminada.

# Ambiente Meta Test separado â€” operaÃ§Ã£o

Estado em 27/12/2026: preparado para ensaios locais das duas gravaÃ§Ãµes; transporte real bloqueado. As interfaces foram aprovadas. Esta fase nÃ£o provisiona activos Meta, nÃ£o regista callbacks e nÃ£o efectua envios reais.

## LocalizaÃ§Ã£o e separaÃ§Ã£o

| Elemento | Valor |
| --- | --- |
| DirectÃ³rio | C:/Users/USER/Projetos/logigate-whatsapp-meta-test |
| Branch | codex/meta-review-environment |
| Base aprovada | 817fd024b813172462bb95e66092075de4df2be8 |
| Acesso | http://127.0.0.1:8012, com URL temporÃ¡rio de entrada |
| ConfiguraÃ§Ã£o | .env gerado neste ambiente, nunca copiado |
| Chave | Exclusiva, aleatÃ³ria, nÃ£o versionada |
| Base local | database/development.sqlite exclusiva, 67 tabelas e zero dados operacionais |
| Dados do ensaio | Apenas testing SQLite :memory:, apagados ao encerrar o worker |
| SessÃ£o de acesso | Cookie wae_meta_review_access, separado do ensaio 8011 |
| SessÃ£o normal/cache | Cookie wae_meta_review_session e prefixo wae_meta_review_ |
| Ficheiros de gravaÃ§Ã£o | storage/app/ui-evidence, apenas nesta worktree |

Ã‰ uma worktree com branch/Ã­ndice prÃ³prios; os objectos Git sÃ£o partilhados com o repositÃ³rio Enterprise. vendor, node_modules, configuraÃ§Ã£o, SQLite, caches e logs pertencem ao novo directÃ³rio. O ERP original, o adapter 04 e o Enterprise existente nÃ£o recebem configuraÃ§Ãµes ou alteraÃ§Ãµes funcionais desta entrega. NÃ£o foi parado ou reconfigurado o servidor anterior da porta 8011.

## Utilizar o ambiente jÃ¡ preparado

```
npm run review:check
npm run review:serve
```

Se o servidor jÃ¡ estiver em execuÃ§Ã£o, abrir o URL temporÃ¡rio actual em storage/logs/interface-demo.json. O arranque imprime esse URL. A entrada inicia apenas a sessÃ£o fictÃ­cia; nÃ£o Ã© login alternativo na aplicaÃ§Ã£o normal. O navegador mostra META TEST Â· SEM ENVIOS e o aviso de simulaÃ§Ã£o. NÃ£o publicar nem encaminhar esta porta para a Internet.

O arranque exige o preflight. O inspector verifica o directÃ³rio/branch, a chave, a base exclusiva vazia, os bloqueios de HTTP/filas/email/broadcast/central e o inventÃ¡rio de activos vazio ou apenas com IDs nÃ£o verificados, mantendo os bloqueios. Um segundo arranque nÃ£o substitui o processo existente nem os seus logs: a porta Ã© reservada antes de criar o worker.

O wrapper lÃª sÃ³ configuraÃ§Ã£o local desta worktree. O worker de ensaio usa o bootstrap de testes e chave efÃ©mera, remove todas as ligaÃ§Ãµes persistentes antes dos providers e intercepta HTTP. O inventÃ¡rio storage/app/meta-review/assets.json nÃ£o contÃ©m segredos e nÃ£o Ã© publicado por HTTP. .env, storage, tests, tools, deploy e vendor nÃ£o sÃ£o recursos web do bridge.

## Testar e ensaiar os vÃ­deos

Com o servidor acabado de arrancar, com fixtures limpas:

```
npm run review:test:ui
npm run record:ui
```

A suite de revisÃ£o executa oito percursos aprovados e quatro provas especÃ­ficas do ambiente. O script de gravaÃ§Ã£o cria os dois ficheiros ENSAIO em storage/app/ui-evidence: management e messaging. SÃ£o gravaÃ§Ãµes fictÃ­cias para praticar; nÃ£o comprovam entrega no WhatsApp ou uso real das permissÃµes. A suite de escrita espera fixtures limpas: parar e reiniciar antes de a repetir.

Para encerrar, Ctrl+C no terminal do servidor. O worker filho termina e a memÃ³ria desaparece. NÃ£o apagar ledgers de aplicaÃ§Ãµes existentes nem usar comandos genÃ©ricos para parar todos os processos PHP. Se for necessÃ¡rio terminar um PID, confirmar antes a linha de comando e o directÃ³rio logigate-whatsapp-meta-test. O ficheiro interface-demo.json contÃ©m o PID do servidor deste ambiente.

## Recriar noutro momento

O ambiente actual jÃ¡ estÃ¡ provisionado; nÃ£o repetir o bootstrap sobre o .env existente. Numa worktree nova com o nome/branch dedicados e sem configuraÃ§Ã£o anterior:

1. Instalar os locks com composer install e npm ci; instalar Chromium de QA com npx playwright install chromium.
2. Executar npm run review:prepare, que gera chave/configuraÃ§Ã£o prÃ³prias e recusa substituiÃ§Ãµes ou outro directÃ³rio.
3. Executar composer validate --strict, composer check e npm run build.
4. Aplicar schema apenas com php tools/migrate-local.php; o runner sÃ³ aceita o SQLite exclusivo desta worktree.
5. Executar npm run review:check e arrancar o servidor.

NÃ£o copiar .env, APP_KEY, bases, tokens, credenciais ou vendor do ERP. A configuraÃ§Ã£o actual da central permanece desactivada e sem credenciais reais. O callback local de autenticaÃ§Ã£o central reservado nesta configuraÃ§Ã£o nÃ£o Ã© um callback Meta registado.

## PreparaÃ§Ã£o futura da gravaÃ§Ã£o final Meta

O inventÃ¡rio deploy/meta-review/assets.example.json define os campos ainda por confirmar: app, business portfolio, WABA, nÃºmero, destinatÃ¡rio de teste autorizado, origem HTTPS e callback prÃ³prios do ambiente. O ficheiro activo Ã© privado/ignorado pelo Git. Todos os IDs permanecem nulos; callback_registered, transport_enabled e approved_real_send permanecem false.

NÃ£o preencher esse ficheiro para tentar activar envios: ele nÃ£o Ã© uma configuraÃ§Ã£o do provider. SimulationOnly estÃ¡ intacto e nÃ£o existe activaÃ§Ã£o de transporte por flag .env. A fase de operaÃ§Ã£o real exigirÃ¡ autorizaÃ§Ã£o separada e homologaÃ§Ã£o dos activos/destinos e credenciais exclusivos, preservando o ERP e a integraÃ§Ã£o actual.

Para os dois ficheiros finais de aprovaÃ§Ã£o ainda faltam evidÃªncia real de criaÃ§Ã£o de template e recepÃ§Ã£o visÃ­vel no cliente WhatsApp, num ambiente autorizado. HTTPS pÃºblico, registo de callback, acesso do revisor e submissÃ£o nÃ£o foram executados nesta preparaÃ§Ã£o. Ver ../meta/APP-REVIEW-ROTEIROS.md. NÃ£o se promete aprovaÃ§Ã£o da Meta.

## Recolha de activos autorizada â€” 29/12/2026

A configuraÃ§Ã£o dos activos de teste foi autorizada sem envios reais. O importador offline recebe apenas IDs/metadados fornecidos pelo utilizador; nÃ£o valida essas informaÃ§Ãµes na Meta, nÃ£o associa canais no provider e nÃ£o altera os callbacks.

Dados iniciais: App ID, Business Portfolio ID, WABA ID, Phone Number ID, telefone exibido e indicaÃ§Ã£o de a app/nÃºmero serem separados ou partilhados com o ERP. A origem HTTPS pode ficar pendente. O destinatÃ¡rio de teste sÃ³ serÃ¡ necessÃ¡rio numa fase de comunicaÃ§Ã£o autorizada.

Usar o modelo deploy/meta-review/assets-input.example.json num ficheiro privado e executar `npm run review:assets -- --input CAMINHO_DO_FICHEIRO`. Os IDs devem ser strings numÃ©ricas, nÃ£o nÃºmeros JSON. O resultado sÃ³ actualiza storage/app/meta-review/assets.json, fora do Git. Estados: IDs ainda nÃ£o fornecidos ou fornecidos/nÃ£o verificados. O preflight nunca marca a submissÃ£o real como pronta.

NÃ£o incluir Access Token, App Secret, senhas ou cÃ³digos no JSON ou no chat. Esses segredos serÃ£o tratados separadamente em armazenamento local privado quando forem necessÃ¡rios; o verify token serÃ¡ gerado localmente. NÃ£o reutilizar credenciais do ERP.

Se a app for partilhada com o ERP ou essa relaÃ§Ã£o for desconhecida, a decisÃ£o de separaÃ§Ã£o de callbacks fica pendente. NÃ£o substituir o callback actual nem executar o botÃ£o de teste/envio no painel nesta recolha. Mesmo com IDs completos, os quatro flags de activaÃ§Ã£o permanecem false e SimulationOnly mantÃ©m o bloqueio.

ReferÃªncia dos activos e permissÃµes: [colecÃ§Ã£o oficial Meta](https://www.postman.com/meta/whatsapp-business-platform/collection/wlk6lh4/whatsapp-cloud-api). Nenhuma chamada autenticada Ã  Meta foi efectuada nesta preparaÃ§Ã£o.

## ValidaÃ§Ã£o autorizada por GET â€” 29/12/2026

ApÃ³s autorizaÃ§Ã£o expressa, executar `python tools/meta-review/readonly.py` apenas nesta worktree. O token Ã© lido directamente de storage/app/meta-review/credentials.env; nunca o passar por argumentos, JSON, logs ou Git. O relatÃ³rio privado filtrado estÃ¡ em storage/app/meta-review/meta-readonly-validation.json. O utilitÃ¡rio faz no mÃ¡ximo nove GET aos IDs do inventÃ¡rio, sem seguir redirects, sem arrancar Laravel e sem alterar a integraÃ§Ã£o. Metadados que indiquem token invÃ¡lido ou app diferente interrompem a execuÃ§Ã£o. A falta de acesso a uma consulta deve ficar como nÃ£o verificada; nÃ£o corrigir permissÃµes automaticamente.

Na consulta de 29/12/2026, o token USER estava vÃ¡lido, correspondia Ã  app esperada e continha whatsapp_business_management e whatsapp_business_messaging. App, WABA, nÃºmero e portefÃ³lio eram acessÃ­veis; a associaÃ§Ã£o do nÃºmero Ã  WABA foi confirmada. A propriedade da WABA pelo portefÃ³lio nÃ£o foi confirmada: HTTP 403, cÃ³digo Meta 200. A app esperada nÃ£o apareceu na lista de subscriÃ§Ãµes devolvida. NÃ£o foram alteradas subscriÃ§Ãµes.

O nÃºmero devolveu code_verification_status=EXPIRED. Este Ã© o estado de verificaÃ§Ã£o do nÃºmero, distinto da validade do token; nÃ£o foi feito qualquer pedido de cÃ³digo ou registo. O callback observado ao nÃ­vel da app aponta ao domÃ­nio aduaneiro.hongayetu.com; o relatÃ³rio conserva apenas domÃ­nio e impressÃ£o SHA-256, sem caminho ou parÃ¢metros. NÃ£o foi substituÃ­do ou registado callback.

Estas consultas nÃ£o provam capacidade de entrega/recepÃ§Ã£o nem tornam o ambiente pronto para App Review. O transporte da aplicaÃ§Ã£o continua bloqueado. O token Ã© temporÃ¡rio e a validade deve ser novamente confirmada quando houver autorizaÃ§Ã£o para a fase seguinte; nÃ£o o renovar ou activar operaÃ§Ãµes automaticamente. Para testar o verificador sem rede: `python tools/meta-review/test_readonly.py`.
