# ADR-005 — Inbox privada e comunicação simulada

Data: 27/12/2026. Estado: aceite para a implementação local autorizada.

Receber mensagens implica guardar conteúdo privado, ausente no inbox de recibos do LOTE 03. Separar inbound_deliveries desse ledger, persistir apenas o envelope curado cifrado e removê-lo depois de processado. Assinatura e validação precedem a transacção; app/WABA/phone históricos determinam o canal. Mensagens repetidas são idempotentes; conflitos não substituem conteúdo; correlação ambígua fica em quarentena.

O tenant é necessário, mas não suficiente: canais têm grants por utilizador e departamentos restringem as conversas. Cada acção e renderização Livewire revalida sessão central, MFA, membership e permissões. Contactos obtidos pelas conversas seguem a mesma visibilidade. Conteúdos são escapados nas vistas.

Actualização por polling Livewire de cinco segundos, sem Reverb, porta ou serviço adicional. Não é push/WebSocket. O feed workspace_changes só transporta metadados. Pesquisa limitada às 200 conversas recentes autorizadas, histórico carregado de 50 até 200 entradas; não se afirma pesquisa global de todo o arquivo.

Respostas têm chave idempotente, outbox e claim durável antes do HTTP simulado; serviço de 24 horas, supressão, atribuição e credenciais são revalidados. Unknown nunca origina reenvio automático.

Anexos são obtidos apenas por pedido autorizado, com ligação histórica, URL Meta restrita, MIME detectado, tamanho e SHA-256 hex/base64 quando fornecido. Conteúdo cifrado e download privado attachment/nosniff/sandbox. Não há antivirus nem certificação de ficheiros seguros; streaming com limite durante a recepção, storage externo, scan e retenção são gates de produção. SimulationOnly continua obrigatório para qualquer recepção/processamento/obtenção/transporte.
