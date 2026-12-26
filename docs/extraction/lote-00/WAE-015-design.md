# WAE-015 — Design e experiência do utilizador

Brief preliminar; nenhum protótipo ou interface nova implementada. Identidade oficial Logigate ainda por disponibilizar/validar; não adoptar uma cópia da interface proprietária WhatsApp/Meta Business Suite.

Navegação proposta: Dashboard; Caixa de entrada; Contactos; CRM (Leads, Oportunidades, Funil); WhatsApp (Contas, Números, Templates, Estado); Automações; Campanhas; Inteligência artificial (Agentes, Base de conhecimento, Configurações); Relatórios; Developer Center (API, Webhooks, SDK, Sandbox); Administração. Mostrar apenas capacidades activadas, mantendo autorização no servidor independente do menu.

Inbox: navegação lateral, lista de conversas por filtros/filas, conversa e contexto do contacto. Em ecrã pequeno, apresentar estes painéis por etapas com navegação acessível. Mostrar operador/equipa, estado, histórico e encaminhamento; distinguir nota interna de mensagem enviada. Mudança de tenant deve limpar dados e subscrições do tenant anterior.

Estados devem usar texto e ícone além de cor. Separar pedido recebido, em fila, envio em curso, aceite pelo fornecedor, enviado, entregue, lido, falha e resultado incerto. Em unknown, mostrar instrução de reconciliação, sem botão de repetir que possa duplicar. Mensagem OTP deve surgir só como metadado protegido no histórico; nunca código, botão de copiar código ou parâmetro sensível na UI do operador.

Design tokens de cor, tipografia, espaçamento e componentes serão definidos a partir da marca. Requisitos: claro/escuro, teclado, foco visível, contraste e leitores de ecrã; pt-AO inicial com en/fr, datas/moeda/fusos locais configuráveis. Não construir texto operacional com concatenação que impeça tradução. Realtime usa canais privados com políticas de tenant/equipa; desconexão e actualização tardia devem ser explícitas.

Protótipos obrigatórios antes de E05/E06/E07: ligar canal, gerir template, atender/transferir conversa, resolver incerteza, gerir oportunidade e revogar consentimento. Validar com administrador, operador e responsável comercial, incluindo acesso negado, loading, listas vazias, falhas e mobile. Gate: aprovação dos fluxos e componentes, teste de teclado/contraste e compreensão de aceitação versus entrega. Não é necessário desenhar todos os módulos antes da fundação técnica.
