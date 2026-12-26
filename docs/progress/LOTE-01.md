# RELATÓRIO LOTE 01 — Fundação independente

Data: 26/12/2026. Autorização: aprovação explícita do relatório LOTE 00 e criação do projecto na localização proposta, preservando ERP/Meta.

## Entregas

Laravel independente com organização modular System, Livewire/Blade/Tailwind, endpoint /api/v1/status e health /up. Configurações/APP_KEY/SQLite próprios; HTTP Laravel bloqueado por omissão, email array e fila/broadcasting null. Composer/NPM locks, Git local, pipeline CI e documentação de operação/segurança.

Sem domínio de identidade, tenants, canais, transporte Meta ou integração ERP implementado neste lote. Nenhuma migration sobre DB persistente, chamada Meta, alteração de callback ou cópia de segredo do ERP.

## Verificação

**Validação local aprovada:** 14 testes, 80 verificações, nenhum erro/falha; Pint aprovado; Larastan/PHPStan nível 6 sem erros; Composer validate e requisitos da plataforma aprovados; npm ci e build Vite aprovados. Auditorias Composer/NPM sem advisories/vulnerabilidades reportados na consulta.

A suite passou também com variáveis herdadas incompatíveis (ambiente production, ligação MySQL fictícia e HTTP activado), comprovando que o harness as substitui por testing, SQLite :memory: e HTTP bloqueado. As migrations de cache/filas foram exercitadas apenas nessa base efémera. O ficheiro SQLite local permanece vazio (0 bytes), sem migrations persistentes.

Resultados, versões e hashes dos locks: [validation.json](validation.json). JUnit da execução fica em storage/logs/lote-01-junit.xml, ignorado pelo Git. PHP local 8.5.10; a matriz Linux/PHP 8.4/8.5 foi configurada, mas não executada no GitHub. Não há remoto nem push. Testes SQLite em memória não certificam MySQL/concorrência.

A auditoria aprovada foi preservada em [docs/extraction/lote-00](../extraction/lote-00/README.md), com hashes de proveniência. O ERP mantém o commit de referência e nenhuma alteração em ficheiros funcionais. O único conteúdo novo já existente na worktree ERP é a documentação do LOTE 00, preservada.

## Decisões abertas

LOTE 02: identidade central, modelo tenant/membership, permissões e canais. Lotes posteriores: cenário Meta, OTP efémero/cofre, ledger/outbox e rollback. Actualização da linha Laravel antes do fim de segurança em 24/02/2027 é um gate de lançamento.

## Estado final

LOTE 01 concluído localmente. O novo repositório está preparado para revisão e evolução; o ERP e a integração Meta actual foram preservados. Nenhum servidor, worker ou serviço externo ficou a correr por esta intervenção. O LOTE 02 não foi iniciado.
