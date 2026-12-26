# WAE-018 — Registo de decisões arquitecturais

Todos os ADRs estão **PROPOSTOS**, não aprovados. A restrição de execução do LOTE 00 é uma instrução já vigente; as escolhas de implementação abaixo aguardam decisão.

| ADR | Contexto e proposta | Alternativas / consequências | Gate de aprovação |
| --- | --- | --- | --- |
| ADR-001 Produto independente | Monólito modular Laravel com base/release/segredos próprios | Copiar módulo integral manteria acoplamento; microserviços acrescentam custo inicial | Aceitar limites de domínio e localização |
| ADR-002 Multi-tenancy | Base partilhada do produto com tenant e relações compostas, autorização explícita | DB por tenant para exigência contratual futura; maior operação | Threat model e testes de isolamento aprovados |
| ADR-003 Transporte oficial | Meta primeiro; separar envio, gestão e verificação/tradução de eventos | Interface única demasiado ampla; não criar outros canais | Contratos MessageRequest/Result e eventos revistos |
| ADR-004 OTP | Geração/validação/consumo no ERP; referência efémera para obter material no envio | Cofre cifrado com TTL pode reduzir dependência de disponibilidade, mas aumenta superfície e retenção | Escolher opção, TTL, autorização, expiração e prova de não persistência em claro |
| ADR-005 Consistência | Outbox/inbox, ledger de tentativas, unknown e idempotência ponta a ponta | afterCommit simples não recupera todas as janelas de crash | Crash tests e política de reconciliação |
| ADR-006 Meta | Comparar cenários A/B/C sem escolha definitiva | A reaproveita app; B separa; C preserva revisão com coexistência mais complexa | Escolha formal e validação pelo proprietário Meta |
| ADR-007 Identidade | Adapter central com subject/empresa/membership/entitlements locais mínimos | Login independente pode servir apenas contingência aprovada; não reutilizar credencial fiscal | Contratos e comportamento offline/revogação confirmados |
| ADR-008 Migração | Strangler Fig por tenant/canal com owner/epoch imutáveis | Dual-write/duplo envio excluídos pelo requisito | Rollback, histórico e callbacks antigos provados |
| ADR-009 Stack | Compatibilidade com Laravel 12/Livewire 3 e PHP compatível com lock | Actualização maior só por estudo; mínimo manifesto não representa o lock | Plataforma/suporte e instalação isolada validados no LOTE 01 |
| ADR-010 Proveniência | Manifesto de ficheiros/commit/licença e histórico selectivo quando útil | Exportação integral do ERP pode levar dados/código desnecessários | Revisão de conteúdo e autorização de Git/repositório |
| ADR-011 Realtime/operação | Redis/Horizon e Reverb avaliados quando houver filas/realtime dimensionados | Database queue inicial pode bastar; não presumir instalação | Carga, operação, orçamento e SLO aprovados |

Para aprovar um ADR: registar data, responsável, opção exacta, alternativas rejeitadas, impacto de segurança, requisitos/testes afectados, prazo de revisão e evidências. Aprovar o relatório não deve ser interpretado como aprovação silenciosa de todos os cenários alternativos. A decisão do próximo lote deve indicar quais os ADRs aceites e quais continuam abertos.
