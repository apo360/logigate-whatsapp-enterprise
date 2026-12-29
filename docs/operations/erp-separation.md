# Enterprise independente do Logigate Aduaneiro

Análise e separação local em 29/12/2026. Pasta de trabalho WhatsApp: `C:/Users/USER/Projetos/logigate-whatsapp-enterprise`. Fluxo previsto: Windows → GitHub para versionamento/CI → EC2 de testes. A antiga worktree `logigate-whatsapp-meta-test` já foi consolidada e removida. Não apontar subdomínios nesta fase.

| Área | ERP antes da retirada | Enterprise independente |
|---|---|---|
| Configuração Meta | `empresa_integracoes`, fornecedores Meta/genérico e `services.whatsapp` | `ProviderApplication`, contas/canais, ligações e credenciais cifradas próprias |
| Templates | Serviço de gestão Meta e ecrã de App Review no ERP | Biblioteca M04 com idiomas, variáveis, estados e versões; transporte simulado |
| Envio | Job do portal acoplado à criação/reset de acessos | Submissão, idempotência, inbox/outbox e atendimento do próprio produto; sem envios reais |
| Receção | `/api/webhooks/whatsapp` no ERP | `/webhooks/meta/{application}` próprio; o parâmetro é o public_id interno, não o Meta App ID |
| Acessos ao portal | OTP do importador enviado por WhatsApp | O Enterprise não é necessário para entrar no portal do ERP; este passa a usar links temporários de uso único |
| Identidade | Autenticação e sessões do ERP | Sessões, MFA, memberships e RBAC do Enterprise; identidade central Honga Yetu com credenciais próprias |
| Persistência | Base e APP_KEY do ERP | `.env` e `database/development.sqlite` próprios; perfil de revisão em `storage/app/meta-review/local.env` e `database/meta-review.sqlite` |
| Integração entre produtos | Não necessária ao produto autónomo | Adapter ERP opcional, desactivado por omissão em `config/erp.php`; não aplicado ao ERP |
| Testes | Suite antiga do ERP dependia do seu ambiente | Suite Enterprise com SQLite `:memory:` e HTTP fictício; revisão visual local separada da instalação EC2 |

A comparação incidiu sobre código, contratos e configuração declarada. Não foram lidas nem copiadas as credenciais do `.env` do ERP, nem consultados registos de produção. Não houve alterações na Meta, DNS, EC2 ou GitHub.

## Retirada preparada no ERP

Na worktree de código do ERP, branch `codex/separate-whatsapp-enterprise`, foram retirados os serviços de envio/gestão Meta, o webhook, o job de comunicação ao importador, o comando e o gateway de App Review, os controlos/formulários e a configuração WhatsApp. O portal usa o seu link temporário de uso único, partilhado por cópia ou email explícito. O OTP geral de autenticação do ERP continua intacto.

Não foram apagadas migrations aplicadas, bases, credenciais ou estados antigos. Permanecem apenas enums de compatibilidade e o histórico de dados/documentação. Activar, configurar, testar ou resolver os antigos fornecedores é recusado. A suite isolada verifica o novo fluxo do portal sem MySQL, serviços externos ou envios reais.

O patch e os relatórios do LOTE 04 deste repositório são artefactos históricos: não aplicar o patch antigo ao ERP retirado. Qualquer futura integração deve ser uma alteração opcional, contratada e testada separadamente, sem voltar a embutir o transporte Meta no ERP.

## Trabalho e testes na pasta ideal

Executar `composer check`, `python -m unittest discover -s tools/meta-review -p "test_*.py"` e `npm run review:check` nesta pasta Enterprise. Para ensaiar M01–M04, iniciar `npm run review:serve` e executar `npm run review:test:ui`. O ensaio usa apenas memória e loopback; não o publicar para App Review. O teste `EnterpriseIndependenceTest` prova que os quatro módulos abrem sem registos/credenciais ERP, não fazem pedidos ao ERP e recusam a API opcional por omissão.

## Limites actuais e passagem futura

Independência de código/base/servidor não equivale a aprovação Meta. A app dedicada, os seus activos/credenciais e um receptor HTTPS de teste ainda estão pendentes. O inventário privado anterior permanece não verificado e não activa ligações. Não reutilizar automaticamente o token, APP_KEY ou callback do ERP. A identidade central continua por configurar para um login real; é um serviço distinto do ERP.

O ingress EC2 continua privado e as rotas Meta devolvem 503. SimulationOnly não foi relaxado. O fluxo GitHub → EC2 ainda requer identificar/configurar o repositório remoto e o deploy por commit.

A retirada do ERP está apenas preparada numa branch local, sem deploy. Antes de publicar essa branch, drenar/cancelar os jobs WhatsApp antigos, encerrar workers antigos e tratar os acessos OTP pendentes. Publicá-la descontinua a rota antiga, apesar de o callback registado na Meta permanecer actualmente intacto. Essa transição operacional exige coordenação própria; não redireccionar eventos para o Enterprise ou reenviar mensagens de resultado incerto.

## Resultado da verificação

Enterprise: Composer validate, Pint, PHPStan e 253 testes PHPUnit / 2.190 assertions aprovados; 21 testes Python das ferramentas Meta aprovados. Perfil de revisão validado com 67 tabelas e zero linhas operacionais. Os hashes do `.env`, da base de desenvolvimento e da base de revisão permaneceram iguais; SimulationOnly e o bootstrap de isolamento não foram alterados.

Retirada no ERP: 12 testes isolados / 55 assertions aprovados, incluindo as views alteradas, sem acesso a MySQL persistente. Não se executou a suite geral MySQL do ERP. O checkout original do ERP não foi editado nesta tarefa: apresenta alterações locais em duas views (`layout.blade.php` e `portal_login.blade.php`), que foram preservadas. Apenas a branch da worktree contém a retirada. Nenhum envio, push ou deploy foi realizado.
