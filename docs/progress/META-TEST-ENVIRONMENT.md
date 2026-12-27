# Relatório — ambiente separado Meta Test

Data: 27/12/2026, Africa/Luanda. Autorização: interfaces aprovadas e preparação de ambiente separado para gravar os vídeos de whatsapp_business_management e whatsapp_business_messaging, preservando ERP/integração actual e sem envios reais nesta fase.

## Resultado

Criada a worktree C:/Users/USER/Projetos/logigate-whatsapp-meta-test a partir da interface aprovada 817fd024b813172462bb95e66092075de4df2be8, branch codex/meta-review-environment. Dependências próprias instaladas pelos locks, build local e configuração/chave exclusivas. Acesso loopback na porta 8012, cookie distinto do ensaio 8011 e identificação visível META TEST · SEM ENVIOS.

Preparados scripts de provisionamento, preflight, arranque, testes e gravação. O bootstrap recusa outro directório/branch e um .env já existente; não roda a chave de uma instalação. O servidor reserva a porta antes de criar o worker e bloqueia acesso web aos ficheiros privados. Os dois percursos usam fixtures em memória e HTTP interceptado.

O inventário privado de activos mantém app/WABA/número/destinatário/origem HTTPS/callback por configurar. Não foram reutilizados activos, credenciais ou configurações do ERP ou do Enterprise existente. A central real permanece desactivada. A base local exclusiva tem 67 tabelas e zero dados operacionais; nenhum dado de ensaio é persistido nela.

## Validação

251 testes PHP e 2.170 asserções; Pint e PHPStan nível 6 sem erros. Doze testes Chromium aprovados: oito percursos das interfaces e quatro verificações de isolamento/cookies/origem/segredos. Duas provas de recusa do provisionamento. Dez processadores recusados fora de testes em memória; SQLite local inalterado durante os ensaios. Três cenários ERP entre processos aprovados com transporte por pipes e zero rede real. Dependências instaladas e build produzidos neste ambiente.

As contagens finais, hashes e preservação estão em meta-test-environment-validation.json. O Pint normalizou apenas espaços em seis ficheiros herdados nesta nova worktree, sem alteração funcional nesses ficheiros; os ficheiros correspondentes do ERP/Enterprise existentes não foram modificados.

## Preservação

Enterprise existente continua em 817fd024b813172462bb95e66092075de4df2be8, com configuração e SQLite originais intactos. ERP original continua em de464c6e01de943c34f5cfa8cf154457840d5a62, sem diff funcional/staged. Adapter 04 conserva 0f958ee6e6421f5c446e690d013d7b1ac6edda6f e working tree limpa. Guards SimulationOnly/bootstrap/TestCase, documentos aprovados 00 e patch ERP preservados.

Nenhum envio, criação/sincronização real de template, alteração/consulta de configuração Meta, registo de callback, aplicação de migrations ERP, worker operacional, push ou LOTE 09. O processo activo nesta entrega é apenas o servidor de ensaio autorizado na porta 8012.

## Estado para gravação

Pronto para praticar e preparar as duas sequências localmente. A gravação de prova real e a submissão Meta continuam pendentes de fase autorizada própria, activos/credenciais de teste e homologação. Esta entrega não é uma implantação pública de staging nem fornece ao revisor Meta acesso externo.

Consultar [operação](../operations/meta-test-environment.md) e [roteiros](../meta/APP-REVIEW-ROTEIROS.md). Não é necessário alterar o ERP ou a integração actual para usar este ambiente local.
