# WAE-011 — Integração Meta e continuidade do App Review

Auditoria documental de 26/12/2026. Nenhum acesso autenticado ou alteração na Meta. IDs operacionais e segredos não são necessários neste relatório; os documentos históricos originais permanecem intactos.

## Cronologia e evidências

| Data da evidência | Fonte local | O que permite afirmar | O que não comprova |
| --- | --- | --- | --- |
| 03/12/2026 | docs/meta-app-review.md | Relata app Logigate Aduaneiro, Business Verification aprovada, revisão em análise; conta própria e conta de teste distintas; template legado UTILITY rejeitado por INCORRECT_CATEGORY | Aprovação actual da app, OTP ou serviço comercial |
| 03/12/2026 | Mesmo documento | Callback documentado `https://aduaneiro.hongayetu.com/api/webhooks/whatsapp`, campo messages, v27.0; sondagens válidas/inválidas descritas | Disponibilidade actual e ingestão de evento real da Meta no ERP |
| 08/12/2026 | docs/meta-app-review-videos.md | Token inválido nessa consulta e túnel expirado; roteiros preparados | Estado actual do token; existência de vídeos |
| 08/12/2026 | docs/meta-review-envio-2026-12-08.md | Relata um hello_world enviado pela UI, aceitação, delivered do mesmo wamid visto no painel Meta e recepção confirmada pelo destinatário | Webhook de entrega persistido no ERP, fluxo de OTP ou MP4 de revisão |
| 12/12/2026 | docs/meta-app-review-videos.md e docs/portal-credentials-delivery.md | Implementação migrou para AUTHENTICATION/COPY_CODE; 80 testes/450 verificações relatados com mocks | Criação/aprovação real do novo template; OTP recebido |
| 23/12/2026 | docs/resultados-testes-massa-2026-12-23.md | Bateria posterior relata 35 delivery, 13 segurança portal, 18 review e 14 webhook aprovados | Nova prova de Meta, produção ou entrega OTP |

A sequência mostra documentos parcialmente desactualizados entre si. A nota posterior de hello_world supera a indicação anterior de ausência de envio apenas para esse ensaio. A documentação de links rejeitados não deve ser usada como roteiro actual de OTP. Não existem MP4 nem JUnit/logs originais relevantes nesta worktree; `storage/logs` só contém `.gitignore`. Não foi comprovada aprovação final Meta ou disponibilidade em produção.

Permissões solicitadas/documentadas: `whatsapp_business_messaging` para envio e `whatsapp_business_management` para gestão. `business_management` ou outras permissões só devem ser pedidas quando a operação de onboarding/activos efectivamente as exigir e houver justificação oficial; não ampliar por antecipação.

## Fontes oficiais públicas consultadas

| Fonte | Implicação para a preparação |
| --- | --- |
| [App Review](https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/app-review) | Uso por outras empresas exige Advanced access das permissões necessárias; preparar demonstrações do produto e pedir apenas o necessário |
| [Tech Provider](https://developers.facebook.com/documentation/business-messaging/whatsapp/solution-providers/get-started-for-tech-providers) | Confirmar portefólio, verificação da empresa e etapas de onboarding/revisão; o ERP não transmite automaticamente esse estatuto ao produto |
| [Embedded Signup](https://developers.facebook.com/documentation/business-messaging/whatsapp/embedded-signup/overview) | Fonte anuncia v4 e depreciação v2/v3 em 15/10/2026; descreve evolução WABA para WAAC/Messaging account, em beta; revalidar no lote de canais |
| [Graph API](https://developers.facebook.com/docs/graph-api) e [versionamento](https://developers.facebook.com/docs/graph-api/guides/versioning/) | v27.0 identificada na documentação consultada e no código; fixar versão por adapter e testar upgrades antes de mudar |
| [Templates de autenticação](https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/authentication-templates/copy-code-button-authentication-templates) | Usar formato próprio de código/botão; aprovação do template e validade do OTP são controlos distintos |
| [Política de mensagens](https://business.whatsapp.com/policy) | Verificar opt-in/opt-out, finalidade, template aprovado para iniciar contacto, janela de atendimento de 24 h e caminho claro para escalonamento humano |
| [Preços](https://developers.facebook.com/documentation/business-messaging/whatsapp/pricing) | Modelo por mensagem entregue/categoria/mercado; não fixar tarifas ou assumir custo por aceitação; fonte inclui alterações de 2026 |

As páginas de termos `www.whatsapp.com/legal/business-solution-terms` não foram acessíveis pela ferramenta nesta consulta. A política pública foi acessível. A admissibilidade do desenho de IA, usos de dados, excepções geográficas e termos aplicáveis devem ser confirmados na versão vigente antes do LOTE 09/lançamento. Atendimento empresarial assistido não equivale automaticamente a autorização para qualquer assistente de IA de finalidade geral.

Monitorizar qualidade, bloqueios, limites de envio, pausas/rejeições de templates, validade de credenciais, subscrições e custos reais. Não foram consultados ratings, limites nem facturação de contas reais. Onboarding de terceiros, novos números/apps, recepção de mensagens e novos usos de dados podem exigir configuração, permissões, demonstrações e revisão adicionais; nada disso foi aprovado nesta intervenção.

## Três cenários para decisão

| Aspecto | A — Reutilizar app existente | B — App dedicada futura | C — Transição faseada |
| --- | --- | --- | --- |
| Vantagens | Reutiliza activos e trabalho de revisão compatíveis | Limite de produto, segredos, versões e operação independentes | Preserva revisão actual enquanto prepara independência |
| Limitações | Acoplamento de permissões, callback e ciclos de release | Nova configuração, verificação/revisão e onboarding | Coexistência operacional e manutenção temporária de duas rotas |
| Dependências | Autorização do proprietário, compatibilidade de uso, mapeamento de todos os consumidores | App/portefólio autorizados, requisitos Meta e plano para activos | Mapa de apps/números/tentativas, contratos e gates das duas fases |
| Riscos | Mudança afecta o ERP e evidências existentes; segredo global actual | Activos/consentimentos não transferem automaticamente; atraso de aprovação | Duplicação de envios se autoridade/epoch não forem persistidas |
| Impacto App Review | Pode exigir adequação/nova evidência para novo uso; não presumir herança | Processo próprio sem substituir o processo actual | Mantém o processo actual, acrescenta outro quando autorizado |
| Callback e pendentes | Preservar callback actual e roteamento autorizado | Receptor próprio; legado continua até drenagem | Resolução histórica por app/número e proprietário original |
| Gate | Compatibilidade e mudança aprovadas | App nova e uso aprovados antes de piloto | Cada passo aprovado, rollback testado |

Nenhum cenário foi seleccionado definitivamente. A continuidade favorece investigar C, mas a escolha pertence à aprovação formal. Não alterar o callback, subscrever/remover apps, mudar número, eliminar template rejeitado ou renovar tokens no âmbito desta auditoria.

Pendências: estado actual da revisão/permissões/token, aprovação do template AUTHENTICATION, HTTPS/worker compatíveis com OTP, gravações válidas sem credenciais, recepção real de callback e OTP, e evidência de operação produtiva. O gateway de demonstração do repositório só permite rotas antigas de link; não comprova o novo fluxo.
