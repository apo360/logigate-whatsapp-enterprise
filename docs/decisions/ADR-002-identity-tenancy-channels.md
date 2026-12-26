# ADR-002 — Identidade, empresas e canais

Data: 26/12/2026. Estado: implementado no âmbito da autorização do LOTE 02, sujeito à prova operacional e às decisões externas assinaladas abaixo. Referência de partida: 09c1c5326aa0ed817e5c62086d8fb406ee07f83d.

## Identidade e autoridade

Login exclusivamente pela conta central; não foi criado login local por senha ou registo público. Uma identidade é identificada por `(issuer, subject)`, nunca pelo email/NIF. O adapter Honga usa os contratos locais consultados da central de teste: authorize, token, validate, sessions e revoke. Tokens ficam cifrados em external_sessions e ligados ao hash da sessão do navegador. A identidade é validada em cada pedido protegido, com expiração local e falha fechada durante indisponibilidade. O callback consome o estado duravelmente, com validade de cinco minutos e bloqueio de sessão; envia PKCE, sem afirmar que a imitação da central valida PKCE como a produção.

O contrato consultado não define um directório genérico de empresas, memberships e entitlements para este produto. Não foram inventadas essas rotas. O provisionamento inicial requer um operador privilegiado que confirme a verificação do identificador externo da empresa e da conta. O login, por si só, nunca concede empresa, perfil ou subscrição. Esta operação manual é uma ponte explícita, não sincronização central automática. Activação real exige aplicação/credenciais próprias e confirmação do contrato com a Honga Yetu.

## Multi-tenancy e RBAC

Base própria, tenant obrigatório em recursos e contexto validado por membership activa em cada pedido. Spatie teams usa tenant_id, sem papéis globais; Gate exige também empresa e utilizador activos. O contexto e as relações de permissões são limpos entre pedidos/trocas de empresa. Escopos Eloquent falham fechados sem contexto; policies e FKs compostas complementam o escopo.

IDs internos bigint simplificam a interoperabilidade com Spatie. Empresas, contas e números expõem ULIDs; os identificadores externos são strings. Esta é a concretização da proposta de IDs opacos do LOTE 00, sem usar a imprevisibilidade do ID como controlo de acesso. Uma conta/número Meta externo só tem um proprietário local, para evitar resolução ambígua futura.

## MFA

MFA local obrigatório antes do acesso a qualquer empresa, incluindo proprietários e administradores. Usa TOTP da biblioteca PragmaRX Google2FA, não um algoritmo próprio e não o OTP do importador. Segredo cifrado, confirmação antes de activação, verificação sob lock, rejeição de código já usado, limite por conta e prova de sessão com validade máxima de oito horas (limitada também pela sessão central). Recuperação só pelo responsável, com confirmação explícita, referência de processo, auditoria e revogação de sessões. Não há códigos de recuperação públicos nem recuperação por email implementada.

## Canais e segredos

Gestão local de WABAs, vários números e ambientes teste/produção. Estado inicial configured não significa ligação Meta verificada. Credenciais têm versões, cifra própria, expiração opcional e auditoria apenas de metadados; não há endpoint de leitura do valor. Desactivar conserva o histórico. Não existe cliente Graph, envio, registo de número, Embedded Signup ou mudança de callback Meta.

## Continuidade central

O receptor próprio de avisos valida X-Honga-Signature sobre os bytes brutos, deduplica issuer/event_id e guarda apenas tipo/hash/resultado. user.logout actua apenas na sessão e no sujeito correspondentes; session.revoked revoga sessões desse sujeito; user.deleted desactiva a identidade. Eventos de perfil não criam vínculos ou permissões. Falha de DB devolve 503, repetição exacta é inócua e conflito de ID é 409. O iframe legado de logout não foi publicado; a revogação usa aviso assinado e validação por pedido. A saída iniciada no produto termina a sessão local e tenta revogar o seu token; não termina automaticamente todas as aplicações do ecossistema.

## Pendências externas e limites

Credenciais próprias não configuradas e central desactivada por omissão. Prova ponta a ponta com central real/de teste, registo da aplicação própria, contrato de directório/entitlements e formalização do procedimento de verificação de empresa continuam pendentes. MySQL/concorrência real, retenção, produção e cenário Meta pertencem aos gates seguintes. Não foi decidido A/B/C nem o transporte do OTP do ERP.

Fontes consultadas: CONTRATOS.md e fontes de Conta/Avisos da central local (somente leitura); [Spatie teams v6](https://spatie.be/docs/laravel-permission/v6/basic-usage/teams-permissions); [Google2FA](https://github.com/antonioribeiro/google2fa). Testes e operação em docs/testing/lote-02.md e docs/operations/lote-02.md.
