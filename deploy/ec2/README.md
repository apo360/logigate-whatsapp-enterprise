# EC2 de teste isolada

Instalação inicial autorizada em 29/12/2026 na instância i-03d4b80131e6be6cc, nome logigate-cpaas. A chave permanece no computador; o servidor não recebe credenciais do ERP nem da Meta.

A instância foi criada pelo utilizador na VPC padrão, com grupo de segurança próprio, t4g.micro e disco de 8 GiB. Isto separa o servidor e o processo, mas não constitui uma VPC exclusiva. Não foram modificadas redes ou servidores existentes.

O PHP 8.4 usa imagem oficial e extensões compiladas para ARM. O processo da aplicação corre como UID/GID 33, sem privilégios, com filesystem de origem apenas de leitura, limites de memória e network=none. Não tem ligação à Meta, central, metadata AWS ou outros servidores. Composer usa acesso temporário à rede antes de gerar a configuração própria; não são iniciados workers ou scheduler.

Nginx escuta apenas 127.0.0.1:8080. O acesso inicial é por túnel SSH. Não abrir portas 80/443, alterar DNS ou registar callbacks nesta instalação privada. As rotas Meta e central devolvem 503 neste ingresso. SimulationOnly e os bootstraps de testes permanecem inalterados.

Base SQLite nova e vazia, storage e chave próprios em /srv/logigate-cpaas/shared. O bootstrap migrate-staging.php só admite esse caminho dedicado em ambiente staging. O pacote de origem não inclui base, .env, token ou vendor copiados de outra instalação.

O login central continua por configurar; não publicar fixtures ou o harness de demonstração. A migração inicial confirma a página base, login e health privados. As gravações e a recepção real da app dedicada exigem etapas posteriores.

## Acesso inicial e estado

IP inicial 13.217.107.247, utilizador ubuntu; o IPv4 não é elástico e pode mudar após stop/start. A identidade SSH ED25519 do host foi comparada com o log da consola AWS: SHA256:YF8bAswWgv34SeJdr6qnfCDbP5NsK5rxie8vZvHRFF4. Não desactivar StrictHostKeyChecking. A chave de acesso descarregada mantém-se no computador com ACL restrita.

O encaminhamento local previsto usa 127.0.0.1:8013 para 127.0.0.1:8080 da EC2; não liga a 0.0.0.0 e não publica portas no SG. Nunca encaminhar o SSH para a máquina do ERP. As evidências de instalação, hashes e PID do túnel ficam em storage/app/meta-review/transfer, ignorados pelo Git.

O script provision-private.sh verifica o Instance ID via IMDSv2 antes de alterações. Configura 1 GiB de swap para o servidor de 1 GiB RAM, instala Docker/Nginx dos repositórios Ubuntu e compila o PHP oficial ARM. Não amplia EBS ou EC2. O bootstrap verify-private.php é somente de leitura e confirma 67 tabelas, zero linhas operacionais e bloqueio do transporte em staging.

## Fluxo de desenvolvimento definido — 29/12/2026

O fluxo acordado é Windows → GitHub (versionamento e CI) → EC2 (ambiente de teste online). O desenvolvimento continua na worktree Windows logigate-whatsapp-meta-test. A EC2 recebe versões identificadas por commit; não é a origem do código. Não apontar logigate.hongayetu.com nem qualquer outro subdomínio nesta fase. O subdomínio definitivo será tratado posteriormente.

O repositório local ainda não tem remoto configurado. A workflow .github/workflows/ci.yml executa as verificações de qualidade em push e pull request; não faz deploy. O destino GitHub precisa de ser identificado antes de configurar o remoto ou publicar código. Não colocar a chave SSH, .env, tokens, bases, storage ou relatórios privados no GitHub.

A instalação inicial na EC2 foi transferida directamente do Windows. Esse carregamento inicial não constitui ainda o circuito GitHub → EC2. As actualizações deverão usar o commit escolhido e validado no GitHub, mantendo releases separadas e preservando shared (configuração, chave, base e storage exclusivos da EC2). O provisionamento inicial não deve ser tratado como actualizador de releases. Não abrir SSH a todos os IPs para permitir deploy por runners do GitHub; o acesso actual permanece limitado ao endereço administrativo autorizado.

O túnel SSH local permite ver a instalação privada, mas não é um callback público utilizável pela Meta. Para os testes online será necessário preparar um endpoint HTTPS temporário, com endereço próprio do serviço escolhido, sem alteração do DNS existente. A escolha e activação desse serviço ainda estão pendentes. A configuração deve usar a app dedicada do Enterprise e um receptor de teste separado, preservando a app e o callback existentes. Não contornar SimulationOnly nem publicar o harness local para receber eventos reais. Não activar respostas automáticas ou envios nesta fase.

Estado: instalação privada concluída; destino GitHub, actualização por commit, autenticação própria e endpoint HTTPS de teste ainda pendentes. ERP, integração Meta actual e DNS permanecem preservados.
