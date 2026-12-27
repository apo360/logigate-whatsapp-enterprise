# Testes do LOTE 04

A suite Enterprise mantém todas as 130 regressões do LOTE 03. Os novos testes exercitam submissão só por referência, idempotência/chave de negócio, scopes, revogação/expiração, integração errada, tentativa de injectar tenant/OTP, erro sanitizado, consulta sem material e replay após fecho da epoch.

DeliveryTest prova BODY + COPY_CODE de oito dígitos, obtenção apenas após claim, HTTP fora da transacção, ausência do código em todas as tabelas e no payload da fila, duplicação de jobs, material inválido/expirado/indisponível, unknown sem novo POST, pausa e rejeição de retry pelo operador. SensitiveMaterial recusa serialização e oculta o debug.

CallbacksTest prova assinatura exacta e por domínio, ID/corpo imutáveis, backoff, lease, falha retida, publicação após rollback e auditoria/epoch. As regressões existentes continuam a provar crash pós-POST, inbox antecipado, ordem de recibos, isolamento de tenant e guardas de migrations.

No ERP isolado executam-se as 80 regressões existentes de CustomerPortalDeliveryTest, ClientePortalSecurityTest, WhatsAppWebhookTest e WhatsAppReviewTest, sem retirar ou enfraquecer asserções. AdapterTest acrescenta default legacy, owner persistido após rollback, job antigo sem ledger, outage sem corromper credencial, obtenção/refe­rência/nonce de uso único, expiração/verificação/consumo/supersessão/geração, key revogada com callback histórico, callback precoce, conflitos/versões antigas e recuperação de handoff. A geração/validação/consumo do OTP são os serviços reais do ERP com chave efémera.

Três cenários entre processos usam os kernels, services, migrations e jobs dos dois projectos, com bases separadas e HTTP encaminhado por pipes:

- Outage com chave/corpo estáveis, recibo precoce, envio simulado único, rollback, novo proprietário legado e callback histórico.
- OTP consumido pelo ERP antes de obter material: o fornecedor não é chamado.
- POST Meta simulado incerto: uma só tentativa, sem nova obtenção ou fallback, mesmo ao pedir retry no ERP.

Evidências finais e limitações em docs/progress/lote-04-validation.json. JUnit/outputs completos ficam ignorados em storage/logs de cada worktree. Nenhuma base persistente do ERP é utilizada; MySQL e concorrência real continuam por provar.
