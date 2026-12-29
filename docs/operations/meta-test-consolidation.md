# Consolidação do perfil Meta no Enterprise

Em 29/12/2026 foi integrado, por fast-forward, o histórico da branch `codex/meta-review-environment` na branch `codex/interfaces-meta-review` do `logigate-whatsapp-enterprise`, incluindo as alterações pendentes de documentação. A worktree `logigate-whatsapp-meta-test` foi removida depois de verificar os ficheiros privados e concluir os testes.

O `.env` e `database/development.sqlite` do Enterprise foram preservados por hash. O perfil de revisão mantém a sua própria chave em `storage/app/meta-review/local.env` e a base em `database/meta-review.sqlite`, com 67 tabelas e sem dados operacionais. O inventário, as credenciais privadas e os ficheiros de acesso à EC2 continuam em `storage/app/meta-review`, fora do Git. As cópias originais dos 1.490 ficheiros locais preservados e o manifesto de hashes ficam em `storage/app/consolidation/meta-test-2026-12-29`, também ignorados pelo Git. Dependências e caches reproduzíveis não fazem parte desse arquivo.

Usar `npm run review:check` e `npm run review:serve` na pasta Enterprise. O ensaio de interfaces continua apenas em memória no loopback 8012; não publica o callback Meta. O bootstrap de revisão recusa substituir um perfil existente e não modifica a configuração principal. A instalação EC2 permanece privada, sem novo deploy; o túnel SSH local foi reiniciado com os caminhos consolidados. Não houve alterações de DNS, ERP, activos ou callback Meta, nem envios reais.

Validação: Composer validate, Pint, PHPStan, 251 testes PHPUnit / 2.170 assertions, 21 testes Python das ferramentas Meta, 12 testes Playwright das interfaces, npm ci sem vulnerabilidades reportadas e build Vite concluído. O guard SimulationOnly permanece inalterado.
