# Operação local do LOTE 03

O transporte está fechado fora da suite isolada. Não registar o novo URL na Meta, não mudar o callback do ERP, não copiar tokens/APP_KEY e não iniciar workers reais. Alterar OUTBOUND_HTTP_ENABLED não activa este módulo.

## Verificar a implementação

Executar `composer validate --strict`, `composer check`, `npm ci` e `npm run build` neste projecto. A suite cria dados fictícios em SQLite :memory: e substitui o HTTP por fakes. O cenário completo, incluindo publicação real numa fila database em memória e execução dos jobs, está em MessageFlowTest. As fixtures não são seeders e não são importadas na base local.

O runner `php tools/migrate-local.php` verifica ambiente local e caminho exacto de database/development.sqlite antes de aplicar o schema. Não apontar para o ERP. A base local desta entrega fica sem dados operacionais.

## Entradas próprias

| Entrada | Protecção/resultado |
| --- | --- |
| GET /workspace/communication | Identidade central, MFA, tenant e permissões de leitura; metadados |
| POST /workspace/messages | messages.submit; chave de idempotência; 202 local, 409 conflito |
| POST /workspace/messages/{publicULID}/retry | Mesmo contexto; apenas rejeição confirmada |
| POST /workspace/channels/{publicULID}/templates/sync | templates.manage; página e cursor opaco |
| POST /workspace/channels/{publicULID}/templates | templates.manage; criação UTILITY simulada e deduplicada |
| GET/POST /webhooks/meta/{applicationPublicULID} | Gate de simulação + verificação por app/assinatura sobre raw body |

São entradas web com sessão/CSRF (excepto webhook assinado), não uma API pública de integradores. Os caminhos antigos de ERP/Meta continuam ausentes. Fora dos testes, operações Meta, submissão e webhook devolvem 503.

Os comandos `wae:outbox`, `wae:inbox` e `wae:recover-attempts` são exercitados apenas nos testes isolados; em CLI local/produção são recusados. Não há agendamento automático. A configuração da app e o bind local são serviços internos usados nas fixtures; não há wizard que incentive a introduzir credenciais reais.

## Recuperação simulada

- Repetir a mesma chave/corpo é seguro e devolve o mesmo pedido.
- Uma lease de outbox expirada permite voltar a publicar; jobs repetidos não voltam a enviar.
- Um submitting antigo torna-se unknown. Não o modificar para queued nem gerar outra chave para contornar a suspensão.
- accepted não significa delivered. Uma falha de entrega não autoriza retry automático/manual neste lote.
- Recibos antecipados ficam waiting e são correlacionados após a resposta; desconhecidos esperam com atraso, ambíguos ficam quarantined.
- Falha de DB ao receber webhook dá 503/Retry-After: a reentrega é deduplicada.
- Criação de template incerta/submitting não pode ser repetida. Sincronizar para diagnóstico; reconciliação e desbloqueio operacional exigem desenho futuro, sem apagar a intenção original.

Permissões novas são instaladas por PermissionCatalog no provisionamento verificado do LOTE 02. Numa instalação futura com tenants existentes, reexecutar esse provisionamento verificado para actualizar o catálogo/perfis; migrations não promovem utilizadores nem atribuem novas empresas. Esta base local não tem tenants.

Antes da activação real: autorização específica, cenário de app escolhido, credenciais exclusivas, validação do contrato/versão Graph, callback novo homologado sem tocar no antigo, catálogo actualizado, retenção/reconciliação, fila monitorizada e provas MySQL/concorrência. O LOTE 04 ainda não foi iniciado.
