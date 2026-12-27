# Adapter Aduaneiro — LOTE 04

Patch local para revisão, baseado exactamente no ERP de464c6e01de943c34f5cfa8cf154457840d5a62. Commit do adapter isolado: 0f958ee6e6421f5c446e690d013d7b1ac6edda6f. Não foi aplicado à worktree original, publicado ou activado.

O manifesto fixa os hashes dos 19 ficheiros incluídos e o hash do patch. A aplicação foi verificada contra um índice virtual da base, sem alterar qualquer worktree. Antes de qualquer aplicação real, rever/aprovar a implantação e executar migrations/testes apenas num ambiente autorizado.

phpunit.xml é deliberadamente excluído: o seu diff removeria uma credencial literal antiga e não deve ser copiado. O script tools/lote-04/sanitise_erp_test_config.py sanitiza esse ficheiro por nomes de campos, sem conhecer ou imprimir valores, numa branch isolada confirmada. Usar depois apenas tests/Enterprise/phpunit.xml para a regressão deste lote.

A configuração enterprise-whatsapp fica desactivada e sem bindings/chaves. Os serviços/receptor Meta e o serviço OTP legados não foram alterados. Consultar docs/operations/lote-04.md e ADR-004 no Enterprise para fronteiras, testes e gates de activação.
