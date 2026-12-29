# EC2 de teste isolada

InstalaÃ§Ã£o inicial autorizada em 29/12/2026 na instÃ¢ncia i-03d4b80131e6be6cc, nome logigate-cpaas. A chave permanece no computador; o servidor nÃ£o recebe credenciais do ERP nem da Meta.

A instÃ¢ncia foi criada pelo utilizador na VPC padrÃ£o, com grupo de seguranÃ§a prÃ³prio, t4g.micro e disco de 8 GiB. Isto separa o servidor e o processo, mas nÃ£o constitui uma VPC exclusiva. NÃ£o foram modificadas redes ou servidores existentes.

O PHP 8.4 usa imagem oficial e extensÃµes compiladas para ARM. O processo da aplicaÃ§Ã£o corre como UID/GID 33, sem privilÃ©gios, com filesystem de origem apenas de leitura, limites de memÃ³ria e network=none. NÃ£o tem ligaÃ§Ã£o Ã  Meta, central, metadata AWS ou outros servidores. Composer usa acesso temporÃ¡rio Ã  rede antes de gerar a configuraÃ§Ã£o prÃ³pria; nÃ£o sÃ£o iniciados workers ou scheduler.

Nginx escuta apenas 127.0.0.1:8080. O acesso inicial Ã© por tÃºnel SSH. NÃ£o abrir portas 80/443, alterar DNS ou registar callbacks nesta instalaÃ§Ã£o privada. As rotas Meta e central devolvem 503 neste ingresso. SimulationOnly e os bootstraps de testes permanecem inalterados.

Base SQLite nova e vazia, storage e chave prÃ³prios em /srv/logigate-cpaas/shared. O bootstrap migrate-staging.php sÃ³ admite esse caminho dedicado em ambiente staging. O pacote de origem nÃ£o inclui base, .env, token ou vendor copiados de outra instalaÃ§Ã£o.

O login central continua por configurar; nÃ£o publicar fixtures ou o harness de demonstraÃ§Ã£o. A migraÃ§Ã£o inicial confirma a pÃ¡gina base, login e health privados. As gravaÃ§Ãµes e a recepÃ§Ã£o real da app dedicada exigem etapas posteriores.

## Acesso inicial e estado

IP inicial 13.217.107.247, utilizador ubuntu; o IPv4 nÃ£o Ã© elÃ¡stico e pode mudar apÃ³s stop/start. A identidade SSH ED25519 do host foi comparada com o log da consola AWS: SHA256:YF8bAswWgv34SeJdr6qnfCDbP5NsK5rxie8vZvHRFF4. NÃ£o desactivar StrictHostKeyChecking. A chave de acesso descarregada mantÃ©m-se no computador com ACL restrita.

O encaminhamento local previsto usa 127.0.0.1:8013 para 127.0.0.1:8080 da EC2; nÃ£o liga a 0.0.0.0 e nÃ£o publica portas no SG. Nunca encaminhar o SSH para a mÃ¡quina do ERP. As evidÃªncias de instalaÃ§Ã£o, hashes e PID do tÃºnel ficam em storage/app/meta-review/transfer, ignorados pelo Git.

O script provision-private.sh verifica o Instance ID via IMDSv2 antes de alteraÃ§Ãµes. Configura 1 GiB de swap para o servidor de 1 GiB RAM, instala Docker/Nginx dos repositÃ³rios Ubuntu e compila o PHP oficial ARM. NÃ£o amplia EBS ou EC2. O bootstrap verify-private.php Ã© somente de leitura e confirma 67 tabelas, zero linhas operacionais e bloqueio do transporte em staging.

## Fluxo de desenvolvimento definido â€” 29/12/2026

O fluxo acordado Ã© Windows â†’ GitHub (versionamento e CI) â†’ EC2 (ambiente de teste online). O desenvolvimento continua na pasta Windows logigate-whatsapp-enterprise. A EC2 recebe versÃµes identificadas por commit; nÃ£o Ã© a origem do cÃ³digo. NÃ£o apontar logigate.hongayetu.com nem qualquer outro subdomÃ­nio nesta fase. O subdomÃ­nio definitivo serÃ¡ tratado posteriormente.

O repositÃ³rio local ainda nÃ£o tem remoto configurado. A workflow .github/workflows/ci.yml executa as verificaÃ§Ãµes de qualidade em push e pull request; nÃ£o faz deploy. O destino GitHub precisa de ser identificado antes de configurar o remoto ou publicar cÃ³digo. NÃ£o colocar a chave SSH, .env, tokens, bases, storage ou relatÃ³rios privados no GitHub.

A instalaÃ§Ã£o inicial na EC2 foi transferida directamente do Windows. Esse carregamento inicial nÃ£o constitui ainda o circuito GitHub â†’ EC2. As actualizaÃ§Ãµes deverÃ£o usar o commit escolhido e validado no GitHub, mantendo releases separadas e preservando shared (configuraÃ§Ã£o, chave, base e storage exclusivos da EC2). O provisionamento inicial nÃ£o deve ser tratado como actualizador de releases. NÃ£o abrir SSH a todos os IPs para permitir deploy por runners do GitHub; o acesso actual permanece limitado ao endereÃ§o administrativo autorizado.

O tÃºnel SSH local permite ver a instalaÃ§Ã£o privada, mas nÃ£o Ã© um callback pÃºblico utilizÃ¡vel pela Meta. Para os testes online serÃ¡ necessÃ¡rio preparar um endpoint HTTPS temporÃ¡rio, com endereÃ§o prÃ³prio do serviÃ§o escolhido, sem alteraÃ§Ã£o do DNS existente. A escolha e activaÃ§Ã£o desse serviÃ§o ainda estÃ£o pendentes. A configuraÃ§Ã£o deve usar a app dedicada do Enterprise e um receptor de teste separado, preservando a app e o callback existentes. NÃ£o contornar SimulationOnly nem publicar o harness local para receber eventos reais. NÃ£o activar respostas automÃ¡ticas ou envios nesta fase.

Estado: instalaÃ§Ã£o privada concluÃ­da; destino GitHub, actualizaÃ§Ã£o por commit, autenticaÃ§Ã£o prÃ³pria e endpoint HTTPS de teste ainda pendentes. ERP, integraÃ§Ã£o Meta actual e DNS permanecem preservados.
