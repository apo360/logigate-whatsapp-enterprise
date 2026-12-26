# WAE-010 — Segurança e protecção de dados

Avaliação de controlos por leitura de código, não pentest ou certificação. As recomendações são requisitos futuros, sem alteração de criptografia ou credenciais nesta intervenção.

| Controlo | Evidência actual | Trabalho necessário |
| --- | --- | --- |
| Tenant e RBAC | TenantContext, Gate, BusinessAuthorization e Spatie por empresa | Aplicar o limite a todos os novos recursos, índices, jobs, cache e canais privados |
| Tokens Meta | Crypt em EmpresaIntegracao, ocultação na serialização | Cofre/gestão de versões, rotação, privilégio mínimo e auditoria por lista positiva |
| Webhook | HMAC de bytes brutos, hash_equals, códigos de erro reduzidos | Inbox durável, dedupe, limites de corpo, controlo de abuso e identidade da aplicação pela rota |
| OTP e senha | Código em memória no worker, hash na base, job só ID/tentativa, uso único | Preservar no ERP e comprovar ausência em todos os persistidores do Enterprise |
| Envio | Locks, tentativa, sem retry de POST, unknown | Claims duráveis, reconciliação e histórico de tentativas |
| MFA | User usa TwoFactorAuthenticatable | Verificar imposição a administradores/operadores; trait não prova MFA activa |
| Logs | Erros de envio e webhook não registam corpo bruto | Redacção central, tracing seguro, retenção e controlo de acesso a logs/backups |
| Testes | Mocks locais e DatabaseTransactions | Sandbox obrigatória; remover credencial literal de phpunit.xml em intervenção aprovada |

`EmpresaIntegracao::$hidden` não é prova suficiente de exclusão em auditoria. O modelo usa Auditing e o exclude global está vazio; verificar o comportamento efectivo do pacote e configurar exclusão explícita/lista positiva de metadados. Classificar como risco a confirmar, sem afirmar fuga já ocorrida. A função de máscara revela fragmentos de credenciais; a UI nova deve mostrar só referência/estado e nunca prefixos/sufixos de tokens sem necessidade.

## Política proposta de tratamento

- OTP, senha, tokens e grants: dados restritos. Nenhum valor em claro em histórico, logs, auditoria, filas, outbox, failed_jobs, analytics, embeddings ou treino. Referências opacas não devem funcionar como credenciais públicas.
- Mensagens/contactos: dados pessoais confidenciais por tenant, finalidade e ACL. Multimédia privada com acesso autorizado antes de URL temporária, limites e análise de ficheiros.
- Aplicações integradoras: scopes mínimos, revogação e quotas, separadas de identidades de operadores. Separar ambientes, chaves, DB, buckets e cache namespaces.
- IA: recolha mínima, isolamento de fontes e pesquisa, aprovação de ferramentas/acções e encaminhamento humano. Mensagens/documentos externos são dados não fiáveis; instruções neles não mudam permissões.

## Angola e governação

A [Lei n.º 22/11, de 17 de Junho, publicada pela APD](https://apd.ao/fotos/frontend_1/editor2/110617_lei_22-11_de_17_junho-proteccao_dados_pessoais.pdf) é a referência legal indicada para a análise de protecção de dados. O produto necessita de um registo de tratamentos, finalidades e fundamentos, informação aos titulares, procedimentos de acesso/rectificação/oposição, minimização, prazos de retenção, segurança e contratos com subcontratados. Determinar os papéis de cada empresa, Logigate, Meta, alojamento e IA por finalidade. Avaliar transferências internacionais e formalidades aplicáveis junto da APD antes do piloto; não presumir que consentimento comercial ou contrato SaaS resolve todas as obrigações. Este levantamento não certifica conformidade legal.

Preparar matriz de acesso, política de incidentes, responsáveis, inventário de subprocessadores, acordos de tratamento, eliminação em backups/embeddings e suspensão de campanhas por revogação. Prazos exactos e exigências de notificação/autorização precisam de validação jurídica específica; não foram inventados prazos legais.

Referenciais complementares consultados em 26/12/2026: [ISO/IEC 27001:2022](https://www.iso.org/standard/27001), [ISO/IEC 27002:2022](https://www.iso.org/standard/27002), [ISO/IEC 27701:2025](https://www.iso.org/standard/27701), [OWASP ASVS 5.0.0](https://asvs.owasp.org/) e [OWASP API Security Top 10 2023](https://api-security.owasp.org/editions/2023/en/0x11-t10/). Servem para seleccionar requisitos e evidências; não se declara certificação. Não foram adquiridos/reproduzidos textos normativos integrais ISO.
