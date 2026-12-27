# ADR-008 — Campanhas aprovadas e automações declarativas

Data: 27/12/2026. Estado: aceite apenas para simulação.

Campanhas usam templates MARKETING aprovados, audiência fixada, exclusões e personalização limitada a contact.name. Um actor diferente do criador aprova a definição e a audiência; a interface envia hash da pré-visualização e rejeita alterações antes da aprovação. Destinatário, consentimento e telefone são snapshots cifrados. Preparação e dispatch revalidam o ledger, supressão, actor/canal, aprovação e template.

Custos são estimativas manuais em cêntimos; não representam tarifário Meta consultado. Orçamento reserva por destinatário e limita a preparação. Aceite consome, rejected liberta, unknown conserva a reserva. No máximo 100 destinatários por campanha e 100 reservas por tenant/dia; intervalo mínimo de 24 horas por contacto. O lock de tenant serializa reservas. Reenvio manual genérico recusa mensagens geridas por campanha/fluxo/ERP.

Fluxos têm definição versionada cifrada e imutável, até 20 passos lineares, condições permitidas, execução idempotente e pausa/retoma. O editor orientado cobre uma acção; a entrada estruturada suporta múltiplos passos. Não há editor visual de grafos, revisão de versão publicada no local, ciclos, eval ou código arbitrário. Gatilhos: manual, agendado, inbound, fecho de conversa e etapa de lead/oportunidade. Profundidade causal máxima de três e até 20 fluxos por gatilho.

Acções: etiqueta, nota, actividade, resposta dentro da janela, template UTILITY com janela ou consentimento específico, espera, encaminhamento, fecho, webhook e stop. AUTHENTICATION/OTP permanece exclusivo do ERP. Pausa bloqueia dispatch de respostas/templates e cancela webhooks pendentes quando processados; efeitos anteriores não são desfeitos. Unknown não é repetido. Agendamentos persistem run_at/scheduled_at mas não iniciam qualquer scheduler.

Webhooks têm destinatário HTTPS aprovado em configuração, segredo cifrado, assinatura timestamp/event/body, metadados sem telefone/corpo e outbox com lease/backoff limitado a cinco tentativas. Repetem o mesmo event_id; o receptor futuro tem de deduplicar. Allowlist vazia por omissão. DNS/SSRF, entrega real, MySQL/Redis e observabilidade são gates futuros; SimulationOnly impede activação por flag.
