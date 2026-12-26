# Verificação do LOTE 02

Resultado local: **69 testes e 605 verificações**, sem erros/falhas/ignorados, PHP 8.5.10. O número inclui a regressão da fundação, adaptada para os endpoints e schema autorizados no LOTE 02. Não é resultado de produção nem da central real.

| Área | Prova |
| --- | --- |
| Tenant/RBAC | Dois tenants, mesmo utilizador com perfis diferentes, limpeza do contexto, membership revogada, empresa suspensa, payload de tenant ignorado e leitura sem contexto fechada |
| Integridade SQL | FKs compostas recusam canal de conta alheia e papel de outro tenant |
| Canais | Vários números, estados locais, separação de ambientes, expiração e desactivação sem eliminação |
| Credenciais | Cifra no DB, versões/rotação, exclusão de JSON/HTML/auditoria e de old_input |
| Identidade | OAuth state válido/expirado/uso único, troca e registo de sessão simulados, issuer/subject sem fusão por email, prazo e vínculo ao navegador |
| Revogação | Token inválido, subject divergente, indisponibilidade fechada, logout local mesmo com falha remota |
| Avisos | Bytes/assinatura, falta de segredo, repetição exacta, conflito de ID, sessão/sujeito, eventos desconhecidos sem PII, falha transitória 503 |
| MFA | Obrigatório, inscrição confirmada/cifrada, código usado rejeitado, limite por conta mesmo mudando IP, expiração da prova e recuperação administrativa |
| Operação | Executor local recusa produção antes de DB; rollback/reaplicação apenas em memória |

Tests/Support/OrganizationTestCase usa fixtures fictícias, transportes HTTP simulados e um cookie jar que acompanha a rotação da sessão, incluindo pedidos JSON. Não foram desactivados guards para passar testes. A biblioteca MFA é exercitada com segredos fictícios gerados em memória; o OTP do portal do ERP não foi reutilizado.

Rastreabilidade: RF-02 (canais), RF-13 (administração/identidade) e RNF-01/02 (isolamento/segurança) avançaram localmente. CT-01 tem prova para os canais deste produto. Não marcar CT-02, CT-03 ou outros cenários **Meta/mensagens/conversas** como concluídos com base nos testes de avisos da central: são integrações distintas, a cobrir nos lotes próprios. MySQL, concorrência entre processos, isolamento de filas de mensagens, inbox Meta, central E2E e CI remota continuam sem prova neste lote.

Comandos: composer validate --strict; composer check; npm ci; npm run build; composer audit --locked; npm audit --audit-level=moderate. JUnit local: storage/logs/lote-02-junit.xml, ignorado pelo Git. Os resultados estruturados e os hashes do ERP/pacote aprovado constam de docs/progress/lote-02-validation.json.
