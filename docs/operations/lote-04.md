# Operação e rollback do LOTE 04

A entrega é local e exclusivamente simulada. O ERP original não recebeu o adapter. Ambas as aplicações recusam transporte fora de testing com SQLite :memory: exclusivo; Http::preventStrayRequests continua obrigatório, mesmo com HTTP geral activo. Não alterar callback, token, WABA, número ou app Meta para usar estes testes.

## Reproduzir

No Enterprise: composer validate --strict, composer check, npm ci e npm run build. O runner tools/migrate-local.php só admite o SQLite exclusivo de desenvolvimento; não aponta para o ERP. Não há dados operacionais nessa base.

ERP isolado: executar PHPUnit com tests/Enterprise/phpunit.xml, nunca com a configuração antiga de base persistente. O bootstrap gera chave efémera, retira todas as ligações persistentes antes de providers, bloqueia HTTP não simulado e usa apenas SQLite em memória. WAE_VENDOR_AUTOLOAD pode indicar um vendor local compatível em leitura; o loader redirecciona App/Tests/Factories para a worktree isolada. Não se escreve nesse vendor nem se carrega o .env da aplicação original.

O harness constrói a fixture pelas migrations portáveis. Exclui quatro migrations MySQL sem as executar em SQLite: procedimento de mercadorias, alteração de FK por nome, reparação de subscrições e alteração de FK de importação. A reparação de subscrições tem equivalência SQLite explícita na fixture; também se cria o módulo fictício de clientes necessário aos testes de demonstração. Isto não certifica migrations/concorrência MySQL nem é uma alteração às migrations legadas.

Ensaio entre processos, sem HTTP real ou portas:

```
python tools/lote-04/test_integration.py --erp C:/Users/USER/Projetos/logigate-erp-lote-04 --erp-vendor C:/Users/USER/Projetos/logigate/vendor/autoload.php
```

Os processos PHP têm bases independentes em memória. O router intercepta pedidos e transfere-os por pipes para o kernel da outra aplicação; Meta é sempre resposta fictícia. O OTP atravessa apenas memória/pipes, sem ficheiro de fixture de resposta. Os processos terminam no fim de cada cenário.

## Revisão/aplicação futura do adapter

O patch e o manifesto em integrations/aduaneiro/lote-04 referenciam a base exacta de ERP. Não aplicar na worktree original durante esta entrega. Não executar migrations ERP sobre uma base persistente sem nova confirmação de isolamento e aprovação de activação.

O patch exclui phpunit.xml, para nunca exportar a antiga credencial literal removida na worktree isolada. tools/lote-04/sanitise_erp_test_config.py limpa essa configuração sem conhecer/imprimir valores, apenas numa branch codex/lote-04 e com confirmação de worktree isolada. A configuração dedicada tests/Enterprise/phpunit.xml continua a ser a única usada nesta prova.

## Rollback simulado

1. No Enterprise, fechar accepting, activar dispatch_paused e avançar epoch através de PauseIntegration; a operação é auditada e idempotente no estado.
2. No ERP, desligar a selecção enterprise apenas para novos pedidos. Conservar o ledger e os bindings/chaves anteriores; não apagar entradas, tokens históricos ou notificações pendentes.
3. Tentativas aceites/incertas continuam Enterprise. Handoff sem ACK repete apenas a mesma chave. Não utilizar outra chave, nova notificação ou legacy como fallback automático.
4. Tentativa rejeitada comprovadamente antes de POST pode originar nova tentativa explícita do ERP; não transferir claims em curso ou unknown.
5. Continuar callbacks/recibos anteriores. historical_bindings permite reter uma configuração anterior quando outra a substitui; retirar allow_material sem retirar a chave necessária à assinatura dos estados.
6. Verificar correlação, versões, operação/credenciais e duplicados antes de autorizar retomada. Não há piloto ou corte real nesta entrega.

Antes de produção permanecem: inventário/backfill de pendentes legados, homologação real própria, provisionamento exclusivo, validação MySQL/concorrência, DNS/SSRF e destinos aprovados, retenção/alertas/reconciliação de failed/unknown e ensaio de backup/restore. Nenhum destes gates é ultrapassado por uma flag .env.
