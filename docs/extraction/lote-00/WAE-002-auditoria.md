# WAE-002 — Auditoria do módulo existente

Baseline: `de464c6e01de943c34f5cfa8cf154457840d5a62`. Leitura estática; nenhuma execução da aplicação nesta intervenção.

## Ambiente e dependências

Worktree: `C:\Users\USER\.codex\worktrees\e14c\logigate`. Repositório comum: `C:\Users\USER\Projetos\logigate\.git`; remoto: `https://github.com/apo360/logigate.git`. HEAD destacado; a consulta da branch não devolve nome. A árvore estava limpa antes dos novos documentos. Não foi alterada a pasta principal preferencial indicada no pedido.

| Tecnologia | Manifesto | Lock/host observado |
| --- | --- | --- |
| PHP | `^8.2` | CLI 8.5.10; dependências Symfony no lock exigem `>=8.4.1` |
| Laravel | `^12.0` | 12.69.3 |
| Livewire / Volt | `^3.0` / `^1.6` | 3.8.10 / 1.11.2 |
| Jetstream / Sanctum | `^5.1` / `^4.0` | 5.5.3 / 4.3.3 |
| Spatie Permission / Auditing | `^6.7` / `^14.0` | 6.25.0 / 14.0.6 |
| SDK de facturação Honga Yetu | `1.0` | v1.0.0 |
| Guzzle | Transitivo | 7.15.5 |
| PHPUnit / Pint | `^11.0.1` / `^1.13` | 11.5.57 / 1.32.1 |
| Tailwind / DaisyUI / Alpine | 3 / 4 / 3 | 3.4.4 / 4.12.2 / 3.15.12 |
| Vite / Axios / OpenAI JS | 5 / 1 / 4 | 5.4.21 / 1.13.2 / 4.103.0 |
| Node | Não fixado no manifesto | CLI 24.21.0 |

Os locks comprovam resolução, não instalação: não existem `vendor/autoload.php`, `node_modules`, `.env` ou `bootstrap/cache/config.php` nesta worktree. MySQL é o único driver SQL definido em `config/database.php`; versão do servidor, Redis activo, Nginx, Ubuntu, workers e configuração de produção são desconhecidos. Redis está previsto nas configurações, sem prova de utilização. Queue/cache usam `database` por omissão. Não há `.github/workflows`; Horizon, Reverb e Larastan/PHPStan não constam das dependências declaradas. Existem logs Laravel/Monolog, Auditing e documentação R2; não foi encontrada instrumentação específica de tracing/SLO para WhatsApp.

## Transporte Meta

`PortalWhatsAppService::send()` usa `Illuminate\Support\Facades\Http`, Bearer Token por empresa, HTTPS com host Graph fixo, sem redirects, connect timeout 5 s e timeout total 15 s. O POST não tem retry. A versão vem de `config.graph_version` da integração, com omissão `v27.0`. Não existem DTOs de mensagens genéricas: a API interna recebe `empresaId`, telefone, propósito e parâmetros e retorna uma string de ID.

| Operação implementada | Endpoint Graph |
| --- | --- |
| Envio de template | `POST /{version}/{phone_number_id}/messages` |
| Listagem/criação de templates | `GET/POST /{version}/{business_account_id}/message_templates` |
| Diagnóstico do remetente | `GET /{version}/{business_account_id}/phone_numbers` |
| Aplicações subscritas | `GET /{version}/{business_account_id}/subscribed_apps` |

Sem gestão implementada de rotação/expiração de tokens, registo de números, Embedded Signup ou subscrição de apps. A inspecção de aplicações subscritas não identifica por si só o emissor do token. Não há App ID operacional na credencial de envio; o App Secret do webhook é global. O tratamento administrativo reduz erros a HTTP/código numérico, sem devolver a mensagem bruta do fornecedor. O envio diferencia erro definitivo de transporte incerto: excepção de transporte, 5xx e sucesso sem ID ficam incertos. Outros erros não bem sucedidos são definitivos no código actual; investigar classificação específica de 429, erros transitórios em 4xx e respostas 3xx no contrato futuro, sem retry cego.

Normalização: caracteres de telefone limitados, remoção de formatação, `00` removido, móveis angolanos de nove dígitos iniciados por 9 recebem 244; valida comprimento 10–15 dígitos e primeiro dígito não zero. Não é validação de existência de conta WhatsApp nem implementação completa de planos nacionais.

## Empresas, autorizações e credenciais

`Empresa` usa `empresas`, relações `empresa_users`, clientes partilhados via `customers_empresas` e subscrições. `TenantContext` resolve a empresa pela sessão do utilizador autenticado e confirma membership. `manageIntegrations`, em `AppServiceProvider`, exige tenant coincidente e `BusinessAuthorization::allows(..., 'empresas.update')`. O portal exige `customers.manage_portal_credentials` através da policy/ability própria. `WhatsAppReview` trava propriedades Livewire e revalida a empresa em cada operação.

`EmpresaIntegracao` guarda um JSON com payload cifrado por Laravel Crypt; o campo é ocultado da serialização normal. A chave é a da aplicação existente. O repositório filtra `empresa_id`, tipo, provedor e estado activo para envio; actualização parcial preserva credenciais omitidas. Estados: `em_configuracao`, `activo`, `inactivo`, `erro`. Activar marca o estado, sem provar conectividade. `TestarIntegracaoAction` devolve sucesso de configuração base para WhatsApp, dizendo que o teste externo não está implementado; esse sucesso não comprova uma ligação Meta válida.

A migration impõe unicidade `(empresa_id,tipo,provedor)`: não permite representar nativamente múltiplos números Meta independentes da mesma empresa. O campo `webhook_verify_token` no formulário por empresa não é o token utilizado pelo controller, que lê `services.whatsapp.webhook_verify_token` global. Timeout/retries genéricos da interface também não governam o POST Meta, cujos limites são fixos. Estes desfasamentos precisam de documentação/correcção futura.

## Mensagens, filas e portal

`CustomerPortalCredentialService` cria/redefine credenciais em transacção e devolve DTO sem senha; `PortalAccessNotificationService` grava a notificação, invalida anteriores e agenda após commit. Isto reduz inconsistências, mas não é uma transactional outbox com recuperação durável do intervalo entre commit e dispatch.

`SendPortalAccessWhatsApp` serializa apenas ID e tentativa, reclama a linha `queued` com lock, muda para `sending` e só envia uma vez por tentativa. `$tries=1`, timeout 30 s. O worker consulta os dados do portal e deriva o OTP em memória no ERP. Fila `portal-notifications`, ligação `database` por omissão, recusando drivers sync/null. `accepted` exige ID; `unknown` bloqueia repetição automática e pelo botão. Uma falha definitiva pode ser repetida manualmente sem redefinir senha; expiração permite nova geração. `failed()` marca envio em curso como incerto, mas kill abrupto sem callback pode deixar `sending` pendente: falta reconciliação explícita.

Estados de operação: queued, sending, accepted, failed, unknown, missing_number, superseded, cancelled; consumo e expiração são atributos do fluxo de autenticação. Estados de entrega separados: sent, delivered, read, failed. `accepted` nunca é prova de entrega. `provider_message_id` é substituído/limpo na repetição; faltam uma tabela de tentativas e o mapa permanente das referências anteriores.

OTP: oito dígitos, validade configurável 1–90 minutos (omissão 10), cinco falhas, consumo sob lock e autorização curta na mesma sessão para definir senha. Não há código em claro na notificação/job; hashes e versões ficam no ERP. APP_KEY serve os controlos existentes; não a copiar para o produto novo. Links antigos mantêm semântica própria. Recuperação self-service de senha do importador não está implementada: o controller manda contactar o despachante. O OTP de utilizadores internos é um mecanismo distinto do OTP do portal.

## Webhooks

`GET/POST /api/webhooks/whatsapp`, rotas públicas. GET compara token de verificação e devolve challenge; aceita chaves com pontos/underscores. POST valida HMAC-SHA256 do corpo bruto antes de descodificar JSON, comparação constante, falha fechada sem App Secret. Assinatura inválida 403; JSON inválido 400; processamento transitório 503/Retry-After 10; evento válido ignorado 200.

O handler só percorre `statuses[]` do campo `messages`, para `object=whatsapp_business_account`. **Não recebe/persiste mensagens de clientes para atendimento**: payloads `messages[]`, multimédia e eventos de templates não são processados. A empresa é obtida por Phone Number ID nas credenciais cifradas de todas as ligações Meta não apagadas, em lotes de 100; ligações inactivas ainda resolvem recibos antigos. Duplicidade entre empresas dá ambiguidade e é ignorada. Soft delete/alteração do número ou credencial ilegível podem perder a resolução. A pesquisa repete decifragem e varrimento, sem índice próprio de números.

Correlação por empresa + provider_message_id, exigindo prefixo wamid e igualdade exacta para compensar collation MySQL sem distinção de maiúsculas. Lock e precedência `sent < failed < delivered < read` tornam repetição inócua; falha antiga não supera envio mais recente. Entrega/leitura podem superar falha anterior. Isto é uma regra de precedência do código, não uma ordenação total cronológica dos eventos. Guarda apenas último estado/timestamp/código numérico, sem ledger de eventos.

Se ainda não houver wamid mas houver envio da empresa em `sending` nos últimos dois minutos, devolve 503 para repetição pela Meta. Passada essa janela, IDs desconhecidos são ignorados com 200. Não existe inbox durável de eventos precoces/desconhecidos, protecção temporal explícita contra replay, limite próprio de tamanho do corpo ou rate limit específico demonstrado no receptor. O HMAC autentica o payload; não evita por si só repetição.

## Templates e interfaces

`MetaWhatsAppManagementService` lista até 100 templates e expõe `more` sem implementar navegação pelo cursor. Mostra status, categoria, idioma, componentes e rejeição. Cria apenas AUTHENTICATION com texto predefinido e botão COPY_CODE, em pt_PT/pt_BR. Validação do portal exige APPROVED, nome/idioma exactos, parâmetro posicional único e botão compatível. Não há edição, eliminação, catálogo persistido, histórico de versões, sincronização por eventos nem gestão genérica de Marketing/Utility.

Propósitos actuais: access_otp, access_link legado, email_notice e channel_test. O segundo usa o mesmo campo de template do OTP; mudanças globais devem preservar pedidos antigos. O channel_test só em ambiente de teste, hello_world/en_US, com confirmação, remetente distinto e trava de cache por sessão; o ID fica no componente, sem PortalAccessNotification, pelo que o handler do portal não guarda o recibo desse ensaio.

`EmpresaIntegracoes` é base da interface `IntegracoesEmpresa`; `/admin/integracoes` e `/integracoes` carregam a vista administrativa. A vista antiga contém directamente WhatsAppReview; a actual herda/compoõe as vistas das integrações. Preservar ambos os caminhos até confirmar utilizadores e compatibilidade. O modal do portal usa polling de cinco segundos, sem websocket. `SendTaskNotification` contém TODO de Mail/WhatsApp/SMS e marca sent sem transporte: não contar como integração implementada. Botões wa.me/partilha e fontes de ícones não são clientes Meta.

## Descobertas prioritárias

| ID | Prioridade | Evidência | Consequência e validação necessária |
| --- | --- | --- | --- |
| AUD-01 | P0 | `phpunit.xml` contém uma credencial literal | Remover de configuração versionada e avaliar rotação fora desta auditoria; não reproduzir o valor. Nome de base testing não prova isolamento. |
| AUD-02 | P0 | Job depende de ClientePortal/OTP | Extrair transporte; manter geração, verificação e consumo no ERP. Provar ausência de OTP em persistência do novo produto. |
| AUD-03 | P0 | Uma linha/último wamid por notificação | Criar histórico de tentativas e rotas por proprietário para callbacks antigos. |
| AUD-04 | P1 | afterCommit sem outbox; sending sem reconciliador | Recuperar pedidos não publicados e travar retries incertos; testes de falhas de processo. |
| AUD-05 | P1 | Resolução por número nas credenciais actuais | Persistir associação histórica app/conta/número/tenant; não apagar enquanto houver callbacks. |
| AUD-06 | P1 | Teste genérico não chama Meta; activar só altera estado | Distinguir configurado, autenticado, apto e degradado, com evidência própria. |
| AUD-07 | P1 | `$hidden`, auditoria sem exclusão explícita local e `config/audit.php exclude=[]` | Confirmar comportamento da versão Auditing instalada antes de afirmar fuga; definir lista positiva para auditoria de credenciais. |
| AUD-08 | P1 | Gateway permite Definir-Senha antigo, não Validar-Codigo | Roteiro OTP necessita futura adaptação e prova HTTPS; não reutilizar o gateway como se estivesse actualizado. |

Limites: nenhuma conta, token, permissão, aprovação, worker, DB ou release de produção foi inspeccionado actualmente. Nenhum destes achados foi corrigido em código neste lote.
