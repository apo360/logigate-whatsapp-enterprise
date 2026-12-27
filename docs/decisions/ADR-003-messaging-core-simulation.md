# ADR-003 — Núcleo de comunicação e fronteira de simulação

Data: 27/12/2026. Estado: aceite para implementação local do LOTE 03. Autorização: «Pode iniciar o lote 03, preservando o ERP e sem efectuar envios reais ou alterar a integração Meta actual.»

## Decisão

Implementar o cliente Meta e o pipeline completo com HTTP simulado, sem uma opção de activação real. SimulationOnly exige ambiente testing e uma única ligação testing SQLite :memory:, sem URL herdado; Http::preventStrayRequests é imposto pelo próprio adapter. OUTBOUND_HTTP_ENABLED não ultrapassa esta barreira. Entradas de submissão, templates, workers e webhook também exigem isolamento. Não existem agendamentos, workers em execução ou registos Meta reais.

O cliente usa exclusivamente graph.facebook.com, versão fixada v27.0, caminhos numéricos, bearer, timeouts e redireccionamentos desactivados. Não há retry de POST. Uma resposta HTTP 4xx é uma rejeição confirmada do pedido; timeout, 5xx, redirect ou sucesso sem identificador são incertos. Aceitação apenas confirma a existência de um wamid, nunca entrega.

Cada tentativa referencia uma conexão imutável com app, WABA, número, versão Graph e versão exacta da credencial cifrada. Rotação não altera tentativas nem apaga identificadores antigos. A ligação local a outra aplicação no mesmo canal é recusada. A escolha operacional do cenário Meta A/B/C e eventual transferência de números continuam por aprovar.

A transacção de submissão grava mensagem, tentativa e outbox, sem HTTP ou publicação. A chave de idempotência fica em hash e é limitada a tenant/actor; a impressão HMAC cobre o pedido canónico. Chave repetida devolve a mesma mensagem; conteúdo diferente resulta em conflito. Payload e destinatário são cifrados, ocultos nas representações dos modelos e excluídos do flash da sessão.

O publicador usa fila database explícita e leases recuperáveis. A publicação pode duplicar jobs após crash. O worker faz claim durável antes do POST e só aceita queued uma vez. Uma tentativa submitting interrompida passa a unknown; nunca regressa a queued. Mesmo uma falha de persistência posterior ao POST não autoriza nova submissão. Só rejected permite retry manual, com nova tentativa; accepted, unknown e falha de entrega não permitem esse retry. Não é uma garantia de exactly-once do fornecedor: resultados incertos exigem reconciliação operacional futura.

O inbox valida assinatura SHA-256 sobre os bytes exactos antes do JSON, extrai apenas metadados de recibos e confirma depois da gravação durável. Falhas de DB pedem reentrega com 503. A correlação exige app/WABA/número/wamid exactos, incluindo caixa do identificador. Não usa destinatário nem configuração actual para adivinhar tenant. Eventos antecipados esperam; eventos ambíguos são colocados em quarentena. A projecção não regride read/delivered nem aplica uma falha antiga sobre um sent posterior. O ledger permanece completo.

## Templates e limites

Catálogo de todas as três categorias com revisões imutáveis por WABA/nome/idioma. A sincronização importa páginas atomicamente e só aceita cursores; nunca segue paging.next. A criação simulada de UTILITY com corpo fixo tem uma operação durável única por WABA/nome/idioma, incluindo vários números/rotações. Um POST incerto fica bloqueado para repetição. Aceitar a criação não aprova o template; é necessária sincronização posterior.

A submissão deste lote aceita apenas UTILITY aprovado com um BODY de texto e parâmetros posicionais contíguos. AUTHENTICATION, OTP, marketing, multimédia, botões, placeholders nomeados, edição/remoção de templates e reconciliação automática de criação incerta não são activados. O estado do catálogo é obtido por sincronização explícita; callbacks de estado de templates não são processados nesta versão. Antes de produção é necessário acrescentar invalidação/revalidação de catálogo e cobertura de contratos para os formatos que vierem a ser autorizados.

OTP e seu transporte seguro são decisão do LOTE 04; não se gera, importa ou persiste OTP aqui. Mensagens de clientes e conversas pertencem ao LOTE 05. A API de integradores, chaves e scopes também não é antecipada: as entradas actuais usam sessão, MFA, tenant e RBAC.

## Consequências e gates

A entrega é verificável sem acesso ao ERP ou à Meta. Não constitui certificação de produção, validade de tokens, permissões de uma app real ou homologação MySQL/concorrência. Activação exige autorização específica, credenciais próprias, contrato Meta confirmado, observabilidade/retenção, reconciliação de resultados incertos, testes MySQL e remoção controlada do gate de simulação. Não existe variável de ambiente que faça essa remoção.

## Referências de contrato

- [Meta: Message API](https://developers.facebook.com/documentation/business-messaging/whatsapp/reference/whatsapp-business-phone-number/message-api) — submissão de mensagens.
- [Meta: webhook messages](https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/reference/messages) — envelope e recibos.
- [Meta: templates de autenticação COPY_CODE](https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/authentication-templates/copy-code-button-authentication-templates) — formato distinto, deliberadamente fora da submissão durável deste lote.

Consultas apenas à documentação pública, sem acesso a contas Meta. As referências específicas de gestão de templates não ficaram acessíveis pelo leitor nesta sessão; o contrato implementado está fixado em fixtures e exige confirmação/homologação antes de qualquer activação real.
