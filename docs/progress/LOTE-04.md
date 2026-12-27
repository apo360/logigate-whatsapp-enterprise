# RELATÓRIO LOTE 04 — Integração com o ERP Aduaneiro

Data: 27/12/2026, Africa/Luanda. Estado: implementação local exclusivamente simulada; adapter preparado numa worktree ERP separada, sem aplicação à worktree original.

Autorização: aprovação do relatório LOTE 03 e início do LOTE 04, preservando o funcionamento do ERP, sem envios reais nem alterações à integração Meta actual. Base Enterprise: 2f8c98dc686a1ee0c27d8074c906a16c85bef982. Base ERP: de464c6e01de943c34f5cfa8cf154457840d5a62.

## Entregas

- API ERP v1 restrita por integração/tenant/actor/canal/templates, credencial exclusiva, scopes, idempotência, consulta de metadados e erros sanitizados/correlacionados.
- Adapter ERP isolado, com flag desactivada, ledger owner/epoch por tentativa e handoff idempotente recuperável, sem fallback de envio.
- OTP de oito dígitos gerado, validado e consumido pelo ERP existente; referência assinada de uso único para material efémero, obtido imediatamente antes do POST simulado.
- AUTHENTICATION/COPY_CODE e notificações UTILITY pelo caminho ERP, sem código/destinatário/parâmetros persistidos no Enterprise ou nas filas/outboxes.
- Outbox de estados versionados, assinatura com domínio distinto, lease/backoff e falha retida; inbox/projecção ERP com deduplicação e correlação histórica, incluindo callback precoce.
- Rollback auditado que fecha a epoch sem reatribuir tentativas aceites/incertas; bindings históricos e callbacks conservados.
- OpenAPI, ADR-004, testes dos dois lados, ensaio entre processos sem rede, patch/manifesto do adapter e instruções de operação.

## Evidências

159 testes e 1.369 verificações no Enterprise; 97 testes e 520 verificações no ERP isolado (incluindo as 80 regressões existentes); três cenários entre processos aprovados. Pint, análise estática nível 6, build e auditorias de dependências aprovados.

Contagens finais, checks, commits, versões e hashes estão em [lote-04-validation.json](lote-04-validation.json). Foram preservadas as suites anteriores de ambos os projectos e testados três percursos completos entre kernels separados, usando só memória e HTTP interceptado.

A fixture ERP usa a parte portável das migrations e equivalência explícita de subscrições para SQLite, conforme [operação](../operations/lote-04.md). Não se afirma homologação MySQL, concorrência real ou execução remota de CI. O vendor local do ERP foi usado apenas em leitura; nenhuma chave/ambiente de produção foi reutilizada. A configuração antiga de testes foi sanitizada apenas na worktree isolada e não é incluída no patch exportado.

## Preservação e limites

ERP original sem alterações funcionais, migrations ou testes contra as suas bases. Serviços legados de OTP/Meta, receptor Meta, .env e credenciais reais preservados. Documentos aprovados do LOTE 00 mantêm os hashes. Nenhum envio/criação de template real, alteração/consulta de configuração Meta, serviço operacional ou push. O adapter permanece em branch/worktree próprias para revisão, no commit 0f958ee6e6421f5c446e690d013d7b1ac6edda6f. O patch de 19 ficheiros tem manifesto/hashes e aplicação verificada contra um índice virtual, sem tocar na worktree original. A base SQLite local Enterprise tem 34 tabelas e zero dados operacionais.

Ambas as aplicações recusam a integração fora de testing com base exclusivamente em memória. Não há activação real por variável de ambiente. O funcionamento operacional da central mantém o estado anterior. Activação, inventário de pendentes legados, homologação/destinos, retenção/reconciliação, rollout e testes MySQL continuam gates separados. O LOTE 05 não foi iniciado.

Consultar [ADR-004](../decisions/ADR-004-erp-otp-ownership.md), [arquitectura](../architecture/erp-integration.md), [contrato](../contracts/erp-v1.md), [operação](../operations/lote-04.md) e [testes](../testing/lote-04.md).
