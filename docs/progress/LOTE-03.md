# RELATÓRIO LOTE 03 — Núcleo de comunicação

Data de conclusão: 27/12/2026, Africa/Luanda. Estado: implementado e validado localmente em simulação isolada. Base: 371366cd0f2959ce2c4e376787a89498e89e2b5e. Branch: codex/lote-03-nucleo-comunicacao.

Autorização: «Pode iniciar o lote 03, preservando o ERP e sem efectuar envios reais ou alterar a integração Meta actual.»

## Entregas

- Cliente Meta com bearer, versão explícita, timeouts, caminhos/host fixos, sem redirects ou retry de POST; respostas sanitizadas e aceitação separada da entrega.
- Catálogo de templates por WABA/nome/idioma, revisões imutáveis, paginação por cursor e criação UTILITY simulada com intenção durável e idempotência entre números/rotações.
- Submissão transaccional com idempotência por empresa/actor, destinatário/parâmetros cifrados, tentativa histórica e outbox sem conteúdo sensível.
- Publicador com lease recuperável e fila database; jobs só com IDs, claim durável, revalidação de acesso/canal/credencial/template e recuperação para unknown sem reenvio.
- Retry explícito apenas após rejeição confirmada, criando nova tentativa e preservando a conexão/credencial anterior.
- Webhook próprio por aplicação, assinatura raw body, inbox durável/deduplicado, correlação histórica exacta, espera/quarentena e ledger de recibos sem regressão de estado.
- Vista protegida de metadados, permissões de templates/mensagens, comandos de prova, schema, decisão e documentação de operação/testes.

## Validação

130 testes e 1.059 verificações aprovados, incluindo 61 testes novos do núcleo; Pint e PHPStan nível 6 sem erros, build concluído e auditorias sem vulnerabilidades conhecidas.

Consultar [lote-03-validation.json](lote-03-validation.json) para contagens finais, versões, hashes e checks efectivamente executados. A suite inclui todas as regressões do LOTE 02 e provas de timeout, crash após publicação, DB indisponível antes do ACK e falha de persistência após aceitação pelo fornecedor simulado.

Migrations primeiro em SQLite :memory:, com rollback/reaplicação. O runner local só admite o SQLite exclusivo deste projecto: 30 tabelas, sem dados operacionais. Os testes não usam nem modificam esta base persistente. Build/Pint/PHPStan e checks de dependências acompanham a entrega; CI remota e concorrência MySQL não foram executadas.

## Preservação e limites

ERP sem alterações funcionais; pacote aprovado do LOTE 00 preservado por hash. Nenhuma mensagem ou template real foi enviado/criado, nenhuma app/WABA/número/callback Meta foi consultado ou alterado, e nenhuma credencial foi copiada. Não há serviço/worker iniciado, remoto ou push. A central mantém o estado/configuração do LOTE 02.

O transporte Meta, as submissões e o webhook são recusados fora dos testes com base isolada, mesmo que o HTTP geral seja activado. O produto ainda não está pronto para produção. Submissão limitada a UTILITY aprovado com BODY de texto/variáveis posicionais; criação limitada a corpo fixo. Os restantes formatos/categorias, callbacks de estado de templates, reconciliação operacional de resultados incertos e homologação real são gates futuros. OTP e adapter do ERP ficam no LOTE 04, ainda não iniciado. Caixa de entrada/conversas ficam no LOTE 05.

Consultar [ADR-003](../decisions/ADR-003-messaging-core-simulation.md), [modelo](../architecture/messaging-core.md), [operação](../operations/lote-03.md) e [testes](../testing/lote-03.md). Mantém-se o gate de actualizar a linha Laravel antes do lançamento.
