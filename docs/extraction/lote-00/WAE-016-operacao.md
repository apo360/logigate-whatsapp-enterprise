# WAE-016 — Deployment e operação

Proposta; nenhuma configuração de servidor, produção ou worker foi alterada. O repositório possui configuração Laravel de filas/cache/MySQL/Redis/logs e documentação de storage; não há pipeline `.github/workflows` nem serviço Horizon/Reverb demonstrado nesta cópia.

Ambientes separados: desenvolvimento com mocks; CI com DB descartável; staging com activos fictícios/autorizados; produção após aprovação. Cada um com domínio, APP_KEY, cofre, DB, utilizadores/grants, filas, cache namespaces e buckets próprios. Docker é opção, não requisito imposto. Dependências a partir de locks e artefacto versionado; não instalar no ERP de origem para preparar o produto.

Pipeline futuro: validação de manifests/segredos, instalação reproduzível, lint/Pint, PHPUnit/contratos/tenant, análise estática incremental, build frontend, artefacto imutável e aprovação de release. Usar saída de rede bloqueada em testes. Scripts Composer de criação podem gerar chave/migrar; não os executar automaticamente contra um ambiente partilhado. Verificar PHP/extensões a partir do lock, incluindo o mínimo efectivo 8.4.1 encontrado neste baseline.

Workers supervisionados com filas separadas para envio, estados, callbacks e tarefas posteriores; concorrência e quotas por tenant/canal. Timeout da chamada < timeout do worker < retry_after/visibility; valores actuais 15 s, 30 s e 90 s são baseline de código/configuração, não dimensionamento de produção. Horizon só se Redis for escolhido e validado. Claims e idempotência devem continuar válidos com redelivery e reinício de worker.

Saída segura: rollout por empresa/canal/epoch, flags auditadas, drenagem de claims, migrations aditivas aprovadas em base própria e compatibilidade com versão anterior. Reinício controlado de workers; migrations destrutivas só após drenagem/aprovação em lote posterior. Backup e restauração devem incluir mapping de canais/tentativas, outbox/inbox e referências de segredos, sem restaurar credencial revogada como se estivesse activa.

| Indicador | Alerta/runbook proposto |
| --- | --- |
| Idade do pedido/outbox/fila | Atraso crescente, dispatch parado ou worker ausente; recuperar por referência/idempotência |
| sending/unknown | Claims expiradas e incerteza; reconciliar sem novo POST automático |
| Falhas do fornecedor/token | Separar configuração, permissão, limite, transporte e rejeição; rotacionar só por procedimento autorizado |
| Webhook 403/400/503 e quarentena | Distinguir assinatura inválida, payload e falha transitória; não guardar corpo sensível |
| Callbacks ao ERP | Atraso/retries/fila de falhas; reentrega do mesmo event_id |
| Entrega e custo | Correlacionar por tentativa/canal, evitar métricas duplas, custo confirmado separado de estimativa |
| Isolamento/abuso | Acesso negado anómalo, quotas, consentimento e falhas de ACL; bloquear o cliente/canal afectado |

Métricas por tenant com controlo de cardinalidade, traces por correlação e logs só de metadados. Não registar OTP, tokens, corpos Meta ou URLs de acesso. Definir SLO/RPO/RTO e budgets com volumes aprovados; preparar on-call, incidentes, rotação/revogação de credenciais, restauro e operação degradada. Nenhum valor de disponibilidade ou capacidade foi medido neste lote.
