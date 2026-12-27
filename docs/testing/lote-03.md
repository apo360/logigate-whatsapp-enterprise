# Evidência de testes — LOTE 03

A suite mantém o bootstrap de segurança do LOTE 02: chave efémera, sem cache de configuração, todas as ligações persistentes retiradas antes dos providers, uma única SQLite :memory: e HTTP não simulado proibido. SimulationOnly volta a impor estes limites no módulo Meta. As protecções não foram relaxadas.

| Cobertura | Testes efectivos |
| --- | --- |
| Assinatura exacta/por app, verificação e lote inválido | WebhookTest::test_signature_is_verified_over_raw_body_before_parsing; test_verification_challenge_is_per_application; test_malformed_batch_has_no_partial_acknowledgement |
| Inbox durável/deduplicado e DB indisponível | WebhookTest::test_durable_ack_then_duplicate_inbox_processing_is_idempotent; test_database_failure_returns_retryable_response |
| Ordem de estados e falha antiga | WebhookTest::test_read_does_not_regress_on_late_sent_delivered_or_failed; test_older_failure_does_not_override_later_sent |
| Recibo precoce, ligação antiga e caixa do wamid | WebhookTest::test_receipt_before_provider_response_is_reconciled_after_acceptance; test_historical_connection_receives_after_channel_disable_and_credential_revocation; test_message_id_matching_is_case_sensitive |
| Não adivinhar tenant/ambiguidade | WebhookTest::test_unknown_phone_and_wrong_application_never_guess_tenant; test_ambiguous_provider_ids_are_quarantined_without_tenant_guessing |
| Job repetido, crash e lease | MessageFlowTest::test_duplicate_jobs_submit_only_once; test_outbox_crash_after_enqueue_allows_duplicate_jobs_without_duplicate_post; test_outbox_expired_lease_recovers_and_active_lease_waits |
| Resultado incerto, interrupção e persistência pós-POST | MessageFlowTest::test_timeout_blocks_manual_and_job_retries; test_stalled_submitting_attempt_becomes_unknown_without_requeue; test_database_failure_after_provider_acceptance_never_causes_resubmission |
| Idempotência, conflito e rollback | MessageFlowTest::test_submission_is_atomic_idempotent_and_contains_no_http_side_effect; test_conflicting_key_is_rejected; test_transaction_rollback_discards_message_attempt_and_outbox |
| Sem conteúdo/segredos nas filas e representações | MessageFlowTest::test_recipient_and_parameters_are_encrypted_and_hidden; test_outbox_uses_durable_queue_and_jobs_only_contain_ids; WebhookTest::test_inbox_does_not_keep_contact_body_recipient_or_provider_error_description |
| Tenant/RBAC/MFA e revogação | WorkspaceTest; MessageFlowTest::test_cross_tenant_attempt_is_ignored_and_context_restored; test_revoked_membership_cancels_already_queued_attempt_before_provider |
| Rotação e FK composta | MessageFlowTest::test_definite_rejection_can_retry_with_new_credential_preserving_old_attempt; test_mismatched_credential_channel_is_rejected_by_composite_foreign_key |
| Templates/revisões/operação incerta | TemplatesTest: páginas atómicas, cursor, alterações, criação deduplicada, imutabilidade e equivalência de ordem JSON/ID numérico |
| Credencial 190/timeout/5xx/redirect/sucesso incompleto | MetaClientTest |
| Bloqueio fora de simulação ou DB isolado | MetaClientTest::test_guard_blocks_even_if_general_http_is_enabled; test_testing_environment_alone_cannot_enable_meta_on_persistent_database; test_local_environment_cannot_use_even_faked_meta_transport |
| Fronteira OTP | MessageFlowTest::test_authentication_template_is_never_persisted_as_an_otp_message; testes de arquitectura herdados; test_named_template_parameters_are_refused_before_message_persistence |

Esta prova cobre o núcleo correspondente a CT-03–09 e as partes locais de CT-12/17/18 da rastreabilidade aprovada; não substitui contratos de migração/OTP no LOTE 04. Preservam-se todos os testes anteriores, incluindo rollback/reaplicação do schema e recusa de migrations em produção.

JUnit e output integral ficam em storage/logs/lote-03-junit.xml e lote-03-tests.txt (ignorados); o resumo versionado está em docs/progress/lote-03-validation.json. CI continua configurada para PHP 8.4/8.5; execução remota e concorrência/MySQL não foram certificadas.
