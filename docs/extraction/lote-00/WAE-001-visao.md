# WAE-001 — Visão estratégica

Proposta para aprovação, 26/12/2026. Produto: **Logigate WhatsApp Enterprise**; repositório sugerido: `logigate-whatsapp-enterprise`. Mercado inicial: Angola; evolução SaaS/CPaaS com CRM e atendimento empresarial.

O investimento reutilizável está no transporte oficial Meta, nos controlos de envio, nas notificações de estados e nos testes. O produto autónomo deve ter base de dados, segredos, operação e ciclo de releases próprios. Empresas sem o Aduaneiro devem poder aderir.

O primeiro resultado comercial deve ser comunicação transaccional fiável com canais e templates por empresa, seguido de caixa de entrada e atendimento. CRM, campanhas e IA são capacidades posteriores, com requisitos próprios; não são funcionalidades já demonstradas pelo ERP.

O ERP conserva clientes/importadores, processos, licenciamento, credenciais, geração/validação/consumo de OTP e autorização da notificação. O Enterprise recebe uma solicitação de transporte autorizada e devolve referências e estados. A central será a autoridade de identidade, empresas e subscrições quando os contratos forem confirmados; as permissões operacionais e configurações de comunicação ficam no produto.

| Plano conceptual | Capacidades previstas | Decisão comercial pendente |
| --- | --- | --- |
| Starter | Canais, contactos, inbox, templates e atendimento básico | Quotas e operadores |
| Professional | Multioperador, departamentos, CRM, automações e relatórios | Limites de utilização |
| Enterprise | Múltiplos números, IA, campanhas e governação | Contratos e capacidade |
| Developer | API, SDK, webhooks e sandbox | Scopes e quotas por aplicação |

Separar subscrição, utilização Meta, IA, armazenamento, operadores, números e serviços adicionais. Planos e preços serão dados configuráveis e versionados, sem valores fixos no código. Isolamento, controlo de acesso e protecção de dados serão iguais em todos os planos.

Critérios de sucesso propostos: nenhuma regressão dos fluxos protegidos do portal; uma única autoridade de envio por pedido; correlação preservada de estados antigos; onboarding permitido pelas regras Meta; auditoria sem segredos; empresas externas ao Aduaneiro operacionais num piloto aprovado. Métricas de latência, disponibilidade e custos precisam de volumes e orçamento aprovados antes de receberem metas numéricas.
