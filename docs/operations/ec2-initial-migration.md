# Migração inicial para a EC2 de teste — 29/12/2026

Estado: servidor preparado, código migrado e instalação privada validada. Não publicado no domínio, login central ainda não configurado, sem credenciais Meta nem envios reais.

## Destino e runtime

- Instância criada pelo utilizador: logigate-cpaas, i-03d4b80131e6be6cc, us-east-1d.
- IP inicial: 13.217.107.247; IPv4 automático, pode mudar após stop/start.
- Ubuntu 24.04 ARM64, t4g.micro, 1 GiB RAM, disco de 8 GiB; sem redimensionamento. Configurado 1 GiB de swap; cerca de 2,7 GiB livres após a instalação.
- VPC padrão vpc-08b86c0349f621ede e SG próprio logigate-cpaas-test-sg. Servidor e processo separados; VPC dedicada continua pendente.
- Origem validada por 213 checksums em /srv/logigate-cpaas/releases/73dc03873edd6ece40ec8f2a54f1df8f266f2ec6; ligação current no mesmo projecto.
- PHP 8.4.29 e dependências dos locks instalados para ARM; imagem oficial PHP, Docker e Nginx dos repositórios Ubuntu.
- PHP em container network=none, UID/GID 33, filesystem de origem read-only, 384 MiB de memória; comunicação com Nginx por socket Unix. Sem portas publicadas pelo container.
- Nginx só escuta 127.0.0.1:8080. Acesso local pelo túnel SSH em http://127.0.0.1:8013, verificado no browser. O túnel é um processo local temporário, não um serviço público.

## Dados e integrações preservados

A chave SSH indicada em Downloads teve ACL restringida; não foi copiada para a EC2 nem incluída no Git. A identidade do host foi comparada com a consola AWS e fixada num known_hosts exclusivo. .env, tokens, APP_KEY e bases anteriores não foram transferidos. A EC2 gerou configuração e chave novas; a base exclusiva tem 67 tabelas, zero linhas operacionais e nenhuma violação de FKs. Não existem utilizadores, tenants ou credenciais de provider importados.

ERP, adapter e Enterprise original permanecem nos seus locais e com os estados Git/configuração/base anteriores. O domínio logigate.hongayetu.com e o callback https://aduaneiro.hongayetu.com/api/webhooks/whatsapp não foram alterados. Nenhuma subscrição, template, credencial ou envio Meta foi executado nesta migração. Não foram iniciados workers ou scheduler.

## Validação

- Composer validate, Pint, PHPStan e PHPUnit: 251 testes, 2170 verificações; ambiente local SQLite em memória e HTTP simulado.
- npm ci e build aprovados; os assets compilados correspondem ao pacote transferido.
- Base na EC2: 67 tabelas, zero dados operacionais, zero violações de FKs.
- Guards de migração recusam APP_ENV=production e caminho SQLite externo com exit 1; hash da base permanece igual após ambas as provas negativas.
- SimulationOnly recusa staging com 503; transporte HTTP geral e central desactivados.
- HTTP privado: /, /login e /up = 200; /workspace/channels = 302 para autenticação; /auth/central/redirect e /webhooks/meta/probe = 503; /.env = 403.
- Página e aviso de configuração pendente do login confirmados no browser. Não se testaram operações autenticadas das interfaces nesta EC2, pois o login central ainda não está configurado.

## Próximas etapas

Definir a autenticação de teste sem reutilizar credenciais de produção, preparar o ingresso HTTPS e a configuração final do domínio para revisão, confirmar a app Meta dedicada e só então preparar o callback próprio. As rotas actuais Meta/central estão bloqueadas no Nginx privado. Não publicar o harness local de demonstração nem enfraquecer SimulationOnly.

Se for exigido isolamento completo da rede, planear uma VPC própria antes da publicação; não é possível mudar simplesmente a VPC desta instância. A instalação privada actual permite concluir a preparação sem tocar em produção. HTTPS, DNS, acesso externo e gravações reais de aprovação permanecem pendentes.
