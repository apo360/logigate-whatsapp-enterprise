# ADR-004 — Integração ERP, material efémero e propriedade por tentativa

Data: 27/12/2026. Estado: decisão implementada e validada apenas em testes isolados. Autorização: início do LOTE 04, preservando o funcionamento do ERP, sem envios reais ou alterações à integração Meta actual. A activação operacional continua por autorizar.

## Fronteira

O ERP gera, verifica e consome o OTP de oito dígitos pelo seu serviço existente. Não se altera o algoritmo, a chave do ERP, o vínculo à sessão, os grants ou a definição da senha. Enterprise recebe apenas a identidade da notificação/tentativa, epoch, finalidade, referência opaca e validade. Não recebe credenciais do portal, senha, NIF, chave do ERP ou código na API de submissão.

O worker reclama a tentativa duravelmente e obtém material imediatamente antes do pedido Meta simulado. O ERP volta a validar portal/credencial, tentativa, geração, expiração, consumo, verificação, limite de falhas e proprietário. Assinatura com domínio material, timestamp, nonce, versão de chave e binding exclusivo autentica o pedido. A referência só liberta material uma vez; isso não valida nem consome o OTP. Nonces repetidos e referências já libertadas são recusados. Resposta sem cache; destinatário/código/parâmetros existem só em memória e no HTTP interceptado.

Não há cofre persistente de OTP no Enterprise. Esta opção aumenta a dependência de disponibilidade do ERP, mas reduz retenção e duplicação de segredos. Falha de obtenção antes de POST é rejeição sem envio; nova tentativa depende do ERP e de decisão explícita. Uma resposta perdida do material não autoriza reaproveitar a referência. Não se promete eliminação criptográfica de strings da memória PHP nem atomicidade entre a verificação no ERP e o POST externo.

## API e autorização

Uma integração verificada liga uma instalação/empresa de origem a um tenant, actor, canal e templates específicos no servidor. Credenciais exclusivas ficam em hash (bearer) e cifradas (segredo de assinatura), com versão, scopes, expiração e revogação. Não se associam empresas por email/NIF nem por tenant enviado no JSON. Scopes notifications.submit/read são distintos do SSO/MFA do operador; não existe Developer Center ou registo público de integrações neste lote.

Idempotência por integração e chave, mais unicidade notificação/tentativa, impede que uma chave nova duplique a mesma tentativa de negócio. O fingerprint normaliza o envelope, sem OTP. Repetição exacta devolve o mesmo message_id e estado, mesmo depois da expiração ou fecho da epoch. Conflitos são 409; dados sensíveis/campos desconhecidos são recusados antes da gravação. Erros não expõem corpos remotos/excepções; há correlação validada ou gerada por pedido.

A submissão autorizada cria mensagem sem destinatário/parâmetros persistidos, referência ERP, tentativa e outbox na mesma transacção. O caminho autenticado ERP permite AUTHENTICATION aprovado com COPY_CODE e UTILITY com BODY posicional. A entrada de operadores do LOTE 03 continua a recusar OTP/AUTHENTICATION. Um operador não pode executar o retry de uma mensagem propriedade do ERP.

## Rollback e estados

O ERP persiste owner e epoch por notificação/tentativa antes do enqueue. A flag escolhe apenas o proprietário de novas tentativas. Jobs antigos sem ledger permanecem legacy. Jobs enterprise não fazem fallback para Meta/legado, mesmo após desligar a flag. Handoff de API incerto pode repetir a mesma chave; provider unknown não pode ser reenviado. Interrupção do handoff é recuperável com a mesma identidade; interrupção do POST Meta continua unknown.

PauseIntegration fecha novas admissões e dispatches, avança a epoch uma vez e grava auditoria. Não transfere nem recria mensagens. O ERP bloqueia retry automático/manual de tentativas enterprise aceites/incertas, incluindo falha de entrega, até reconciliação. Uma nova operação de negócio pode ser emitida explicitamente pelo ERP; não se converte um envio incerto em pedido legado.

Estados de retorno são snapshots versionados em outbox durável, apenas metadados. Assinatura usa domínio status, corpo exacto, timestamp e event_id; reentregas conservam corpo/ID e renovam a assinatura temporal. ERP deduplica antes de confirmar, rejeita conflito de corpo/versão/correlação e ignora versões antigas. Callback precoce pode vincular o message_id antes do ACK da submissão. Eventos de tentativas anteriores actualizam o seu ledger, sem sobrepor a tentativa/operação actual. Bindings/chaves históricos podem ser conservados após substituição, com material desautorizado e callbacks ainda verificáveis.

## Limites de execução

Ambas as aplicações impõem testing e uma única ligação SQLite :memory:; os adapters usam Http::preventStrayRequests. Não existe modo real habilitável por .env. Credenciais e bindings são fictícios nas fixtures. Não foram alterados .env, WABA, app, número, callback ou token Meta reais.

O adapter foi implementado numa worktree ERP separada; não foi aplicado à worktree original nem às suas bases. PortalWhatsAppService, PortalAccessOtpService e o receptor Meta existentes mantêm-se inalterados. O inventário de pendentes anteriores à adopção, backfill/retenção, rollout, homologação de DNS/SSRF, MySQL/concorrência e activação continuam gates anteriores a produção. Não há descontinuação do legado.
