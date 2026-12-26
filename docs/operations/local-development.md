# Desenvolvimento e operação local

Executar comandos apenas na raiz deste projecto. O ERP não é uma dependência de runtime da fundação.

- Aplicação local: loopback, porta 8010; APP_KEY gerada exclusivamente para este projecto.
- Base local: database/development.sqlite, ficheiro próprio ignorado, sem migrations aplicadas por este lote.
- Testes: ligação testing de SQLite :memory:; as outras ligações são removidas pelo harness antes de registar providers.
- Cache/sessão: ficheiros próprios no desenvolvimento; array nos testes.
- Email: array; fila e broadcasting: null. Nenhuma conta/serviço externo configurado.
- HTTP Laravel: bloqueado salvo mocks quando OUTBOUND_HTTP_ENABLED=false. Não equivale a firewall nem cobre clientes adicionados fora desse mecanismo.

`composer install` descobre pacotes, mas não gera chaves, copia .env, cria bases ou executa migrations. Preparação local é explícita no README. `composer check` e `npm run build` são os checks normais; CI repete PHP 8.4/8.5 em Linux. A matriz CI só é comprovada depois de execução no serviço, não pelo facto de o YAML existir.

Não usar config:cache antes de correr a suite; o guard recusa configuração em cache. A implantação futura exige segredos próprios, permissões de DB, migrations aprovadas, workers supervisionados, backup/restore e monitorização. Nenhuma implantação remota faz parte do LOTE 01.

## Actualização LOTE 02

O schema de identidade/canais foi aplicado apenas ao SQLite exclusivo. Não foram criadas contas ou credenciais reais. O estado actual e a preparação de identidade/MFA/canais estão em [lote-02.md](lote-02.md). As instruções anteriores descrevem o baseline da fundação.
