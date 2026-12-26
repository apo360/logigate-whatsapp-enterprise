# RELATÓRIO LOTE 02 — Identidade, empresas e canais

Data: 26/12/2026. Estado: implementação e validação locais concluídas; integração operacional com credenciais próprias e contratos externos assinalados abaixo pendente. Autorização: «pode iniciar o lote 02». Base: commit 09c1c5326aa0ed817e5c62086d8fb406ee07f83d.

## Entregas

- Identidade por issuer/subject e login central com estado de uso único, prazo, PKCE enviado e token cifrado vinculado à sessão.
- Validação de identidade por pedido, expiração/revogação e saída local segura durante falhas remotas.
- MFA TOTP local obrigatório, segredo cifrado, confirmação, anti-repetição, limite por conta e recuperação administrativa auditada.
- Empresas/memberships locais, selecção de empresa, RBAC Spatie por tenant e policies; integridade por FKs compostas e escopos fechados.
- Gestão de membros existentes por proprietário, sem auto-associação por email/NIF e sem proprietário removível pela interface.
- Várias contas/números WhatsApp por empresa, ambientes teste/produção, estados administrativos e credenciais cifradas com versões/expiração.
- Auditoria de metadados, sem tokens ou corpos de perfil; receptor próprio assinado de revogação/logout da central, com deduplicação e recuperação por reentrega.
- Interfaces de entrada, autenticador, empresas, membros e canais; schema local e documentação de operação/decisão.

## Verificação

69 testes, 605 verificações, nenhum erro/falha/ignorado; análise estática nível 6 sem erros; Pint aprovado. As migrations de negócio foram exercitadas primeiro em SQLite :memory:, incluindo rollback e reaplicação. O executor de migrations recusa produção e só aceita o SQLite exclusivo deste projecto.

O schema local foi aplicado em database/development.sqlite (20 tabelas), sem utilizadores, empresas, memberships, canais, sessões ou credenciais. Não foi consultado/escrito qualquer DB do ERP. A suite continua a remover ligações persistentes, mesmo havendo agora este ficheiro local. O pacote aprovado do LOTE 00 permanece imutável.

Build, auditorias finais de dependências, hashes e estado Git são registados em [lote-02-validation.json](lote-02-validation.json). CI configurada, não executada remotamente; apenas PHP 8.5.10 local. SQLite não certifica MySQL ou concorrência real.

## Integração central e pendências externas

Foram consultados CONTRATOS.md e fontes da central de teste em modo de leitura. A integração de identidade foi implementada e testada com Http::fake. Não foram copiados tokens/segredos do ERP, registadas aplicações na central, alterados os seus callbacks ou iniciado um login real. A central permanece desactivada até receber credenciais exclusivas da aplicação nova e autorização de activação.

Não há um contrato confirmado de directório genérico de empresas/memberships/entitlements para o produto. Por isso existe provisionamento manual verificado e auditado, sem apresentar esse mecanismo como sincronização central automática ou gestão de subscrição. A aceitação operacional exige acordo desse contrato e uma prova ponta a ponta própria. O estado da Meta, cenário A/B/C, Embedded Signup, tokens realmente válidos e números ligados continuam por confirmar nos lotes próprios.

## Preservação e limites

ERP e integração Meta actual preservados. Não há cliente Graph, envios, templates reais, alteração de WABA/número ou webhook Meta. OTP de importadores permanece exclusivamente no ERP. Não foi iniciado o LOTE 03, publicado repositório ou efectuado push. O produto não está pronto para produção; permanece o gate de actualizar a linha Laravel antes do fim de segurança indicado em 24/02/2027.

Consultar [ADR-002](../decisions/ADR-002-identity-tenancy-channels.md), [operação](../operations/lote-02.md), [modelo](../architecture/tenancy-and-channels.md) e [testes](../testing/lote-02.md).
