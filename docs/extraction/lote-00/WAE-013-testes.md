# WAE-013 — Testes e baseline de regressão

## Verificação dos testes existentes

**Não executados nesta auditoria.** Faltam `vendor`, ambiente e base descartável comprovada. `phpunit.xml` aponta para MySQL local com nome `logigate_testing`, sem garantir que seja uma base exclusiva; contém credencial literal não reproduzida. `DatabaseTransactions` não impede apontar para uma base real. `Tests\TestCase` só activa as verificações adicionais de sandbox quando `V1_TEST_DATABASE` existe, pelo que não é uma garantia universal. Não correr a suite nem os executores que clonam bases sem preparar e comprovar isolamento.

| Suite | Métodos test_ localizados | Cobertura identificada | Execução histórica relatada |
| --- | ---: | --- | --- |
| Feature/Portal/CustomerPortalDeliveryTest.php | 35 | OTP/grant/links, fila, falha, incerteza, duplicados, UI, tenant, rollback e senha | 23/12: 35 aprovados |
| Feature/Portal/ClientePortalSecurityTest.php | 13 | Login, isolamento de processos/documentos, empresa e pesquisa | 23/12: 13 aprovados |
| Feature/WhatsAppWebhookTest.php | 14 | Challenge, assinatura bruta, duplicados, ambiguidade, collation, ordem, recibos precoces e ligação inactiva | 23/12: 14 aprovados |
| Feature/WhatsAppReviewTest.php | 18 | Templates OTP, rejeição, autorização, mudança de tenant, ensaio único e demo | 23/12: 18 aprovados |
| Unit/Integracoes/IntegracoesDomainTest.php | 4 | Cifra/máscara e resolver | 23/12: 4 aprovados |
| Feature/Integracoes/FacturacaoHongayetuTest.php | 21 | Integração partilhada de empresas/facturação; regressão indirecta | 23/12: 21 erros de preparação RBAC documentados |

Os primeiros quatro ficheiros somam **80 métodos**, consistentes com a contagem documentada de 12/12. As **450 verificações** são um resultado histórico de `docs/portal-credentials-delivery.md`, não podem ser inferidas só pela contagem de assert no código e não foram reproduzidas. A bateria de 23/12 relata aprovação dos mesmos quatro ficheiros, mas não fornece 450 verificações por esse agrupamento. Não combinar números de execuções diferentes. JUnit e logs originais não estão nesta cópia, pelo que o baseline executado permanece por confirmar.

Os testes WhatsApp usam `DatabaseTransactions`, fixtures de empresa/RBAC e `Http::preventStrayRequests`; o fluxo de portal usa também Queue/Mail fake. O JSON [testes-existentes](testes-existentes.json) regista métodos, caminhos e linhas sem lhes atribuir aprovação actual.

## Preservação e adaptação

| Original | Manter no ERP | Correspondente proposto no Enterprise | Contrato entre sistemas |
| --- | --- | --- | --- |
| CustomerPortalDeliveryTest | Geração/consumo OTP, grants, senha, UI e integridade da operação | SensitiveMessageTransportTest, MessageAttemptTest, SubmissionIdempotencyTest | PortalNotificationContractTest: mesma notificação/tentativa e nenhum código persistido |
| ClientePortalSecurityTest | Completo; não transferir processos/licenças/documentos | TenantBoundaryTest e ConversationPolicyTest, com fixtures novas | CompanyIdentityMappingTest |
| WhatsAppWebhookTest | Preservar para mensagens antigas | MetaWebhookTest e StatusProjectionTest com inbox/attempts | LegacyReceiptRoutingContractTest |
| WhatsAppReviewTest | Revisão e demo actuais até drenagem | MetaTemplateManagementTest, ChannelDiagnosticsTest e ChannelAuthorizationTest | TemplateMappingContractTest |
| IntegracoesDomainTest | Cifra/repositório/enum existentes | CredentialVaultTest e ChannelResolverTest | TenantChannelMappingTest |
| FacturacaoHongayetuTest | Manter e corrigir preparação em trabalho próprio | Não portar facturação ERP | CentralEntitlementsContractTest futuro; não confundir com SDK fiscal |

Os nomes novos são alvos planeados, nenhum ficheiro de teste foi criado. A [matriz CT-01…18](rastreabilidade.md) identifica cobertura actual, lacunas e gates.

## Execução segura futura

1. Provisionar MySQL descartável dedicado, conta com grants apenas nesse schema, dados fictícios e credenciais só no processo/cofre CI. Não clonar dados reais para partilha.
2. Instalar dependências a partir dos locks em sandbox, sem executar scripts que inicializem/migrem automaticamente o ERP; validar plataforma PHP e extensões. Não reutilizar `.env` de outra instalação.
3. Confirmar APP_ENV=testing, schema/host efectivos e ausência de cache de configuração apontando fora da sandbox. Testar o guard antes dos testes com DB; não confiar apenas no nome da base.
4. Bloquear HTTP real globalmente e simular Meta/central/mail/storage/filas; usar só fixtures fictícias. Não executar comandos de demonstração ou frontend que activem envios.
5. Executar suites focadas, guardar JUnit com commit/versões/configuração sanitizada; verificar rollback, contagens e ausência de segredos. Não usar migrate:fresh sobre bases existentes.
6. Exercitar concorrência/crash numa sandbox dedicada com workers reais locais e transporte simulado: mocks unitários não comprovam competição entre processos nem janela commit/dispatch.

Gate de equivalência: CT-01…09, CT-11…14, CT-17…18 e regressão portal passam antes do piloto; CT-10 antes de atendimento, CT-15 antes de IA, CT-16 antes de campanhas. Novas tabelas/versões devem ter testes de migração e rollback próprios em base descartável. Provas reais Meta exigem autorização separada, não fazem parte da bateria automática.
