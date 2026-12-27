# ADR-007 — CRM por tenant e contexto autorizado

Data: 27/12/2026. Estado: aceite para implementação local.

Contactos canónicos são identificados por HMAC do telefone normalizado; nome, telefone e campos livres são cifrados. A visibilidade deriva da autoria ou das conversas autorizadas, incluindo departamento. Não importar nem sincronizar dados do ERP. Uma alteração de telefone com histórico exige novo contacto, preservando a vinculação das mensagens e consentimentos.

Empresas comerciais, leads, pipelines/etapas, oportunidades e actividades pertencem ao tenant. Oportunidades têm valor em cêntimos, moeda, estado e versão; a etapa tem de pertencer ao mesmo pipeline. Tarefas só podem ser atribuídas a membros activos. Eventos conservam referências e transições, sem corpos privados.

Segmentos usam critérios estruturados permitidos: tag, supressão e estado do lead. Não há SQL, PHP, expressões ou código introduzido pelo operador. Consulta limitada a 1.000 contactos; segmentos maiores exigem refinamento. Campanhas aplicam um limite adicional de 100 destinatários.

Consentimentos são um ledger separado com finalidade, canal, versão, telefone e referência de evidência em HMAC. Uma grant não retira automaticamente a supressão global de STOP; não existe reactivação implícita.
