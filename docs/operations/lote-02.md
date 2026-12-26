# Operação local — LOTE 02

## Preparar o schema

`php tools/migrate-local.php` só aceita APP_ENV=local, sem cache de configuração, a ligação SQLite sem DB_URL e o caminho exacto database/development.sqlite dentro deste projecto. Recusa MySQL, produção e caminhos/symlinks para fora. Nunca é um executor de produção. O schema foi aplicado apenas nesse ficheiro exclusivo; não foram criados utilizadores, empresas, canais ou credenciais reais.

Testes continuam em SQLite :memory:, com as ligações persistentes retiradas antes dos providers. O rollback foi provado apenas nessa base efémera. MySQL deve ser provisionado/testado em sandbox própria antes de produção, incluindo concorrência e locks.

## Ligar uma aplicação central própria

A configuração fornecida é desactivada. Não copiar valores do Aduaneiro. O responsável deve registar uma **nova aplicação** autorizada e colocar os seus valores no .env deste projecto: HONGA_AUTH_URL, HONGA_AUTH_CLIENT_ID, HONGA_AUTH_CLIENT_SECRET, HONGA_AUTH_ISSUER e HONGA_WEBHOOK_SECRET. Só depois de confirmar os contratos e ambientes, activar HONGA_AUTH_ENABLED e OUTBOUND_HTTP_ENABLED. Esta última flag controla o cliente HTTP Laravel, não uma firewall.

Callback próprio: `http://127.0.0.1:8010/auth/central/callback` no desenvolvimento. Avisos próprios: `http://127.0.0.1:8010/auth/central/webhook`. Na produção usar HTTPS e cookies seguros. Não substituir os callbacks/credenciais do ERP nem da Meta. O adapter recusa HTTP fora de loopback local/testing; não segue redirects e não repete POSTs automaticamente.

As fontes da central foram lidas, mas não foi registada uma aplicação nem efectuado login real nesta intervenção. A central de teste não prova PKCE nem os dois passos da central real. O produto exige um segundo factor local, independentemente da existência de MFA na conta central.

## Provisionamento verificado

Após confirmação externa da empresa e do subject da conta, um responsável com acesso à consola pode executar:

```text
php artisan wae:provision-tenant ORG-FICTICIA 900001 --name="Empresa Fictícia" --confirm-verified
```

É um exemplo fictício, não executado sobre a base local. O issuer por omissão é honga-yetu; --issuer permite indicar a autoridade confirmada. O comando é idempotente e não cria empresa na central, não envia mensagens e não activa subscrição. Não usar NIF/email como prova de acesso. O catálogo central genérico para este produto ainda precisa de contrato validado; até lá o provisionamento é manual e auditado.

O proprietário pode conceder administrador, operador ou consulta a identidades que já entraram na plataforma. Administradores podem gerir canais/credenciais e consultar membros; só o proprietário gere acessos. A interface não promove proprietários nem permite remover/diminuir o próprio proprietário. Revogar membership conserva histórico e bloqueia o pedido seguinte.

## Recuperação MFA

Verificar a identidade fora do fluxo e registar uma referência de processo antes de executar, por exemplo:

```text
php artisan wae:reset-mfa 900001 --reference=CASE-001 --confirm-verified
```

Não foi executado sobre utilizadores reais. O comando elimina o segredo MFA local, incrementa a versão, revoga sessões locais e grava auditoria. O utilizador terá de voltar à central e configurar o autenticador. Não há reset self-service por email nem recuperação de senha do importador neste produto.

## Canais

Após login, MFA e selecção da empresa: /workspace/channels. Registar conta/WABA e números é exclusivamente local. Expiração introduzida no formulário é UTC. A rotação cria uma versão cifrada e revoga a anterior; o valor nunca é reexibido. Estado guardado não comprova token válido, número registado, template aprovado, ligação ou entrega Meta. Desactivar não elimina referências/histórico.

Nenhum servidor/worker foi iniciado nesta intervenção. Para abrir localmente, usar `npm run build` e `php artisan serve --host=127.0.0.1 --port=8010`; não ocupar a porta do ERP. Sem credenciais centrais próprias, a página de entrada informa que a configuração está pendente.
