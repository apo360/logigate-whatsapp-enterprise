# Dois percursos de App Review — preparação

Permissões confirmadas: whatsapp_business_management e whatsapp_business_messaging. Data de consulta da orientação oficial: 27/12/2026. Não foi acedido o painel da app nem alterada a integração actual.

## Distinção entre ensaio e submissão

Os ficheiros video-01-management-ENSAIO.webm e video-02-messaging-ENSAIO.webm são gravações da aplicação local com fixtures/HTTP simulado. Servem para rever a interface e praticar a sequência. Não os apresentar como prova de chamadas reais ou de recepção no WhatsApp; a aplicação mostra SIMULAÇÃO permanentemente. Não foram enviados à Meta.

A orientação oficial de submissão exemplifica a criação de um template para management e o envio de uma mensagem com recepção visível no cliente WhatsApp para messaging. Uma resposta simulada no painel, um estado accepted em fixture ou uma pré-visualização não substituem essa demonstração. [Guia oficial de submissão](https://developers.facebook.com/docs/whatsapp/solution-providers/app-review/sample-submission/?locale=pt_BR).

## Vídeo 1 — whatsapp_business_management

Objectivo: mostrar como a empresa gere a sua conta Business e cria/acompanha templates.

1. Iniciar sessão no ambiente autorizado, identificar a empresa e abrir Contas WhatsApp.
2. Mostrar WABA/número próprios de teste e o estado real da ligação; ocultar tokens e segredos.
3. Abrir Templates, filtrar categorias/idiomas e mostrar um modelo com variáveis e pré-visualização.
4. Criar um template de teste apropriado ao caso de uso, com idioma/categoria/texto/exemplos. Mostrar a submissão e a resposta efectiva da API.
5. Sincronizar e apresentar o estado real, que pode continuar PENDING. Não sugerir aprovação instantânea.
6. Se relevante, mostrar um motivo de rejeição real, sem fabricar esse resultado.

Fala sugerida: «Cada empresa gere apenas as suas contas e números. Neste percurso criamos um template com exemplos das variáveis e acompanhamos o estado devolvido pela plataforma.» Adaptar ao que for efectivamente mostrado.

O ensaio local percorre onboarding manual, catálogo, autenticação em consulta, rejeição fictícia, criação UTILITY e sincronização simulada. Embedded Signup/validação de token real não estão activados; não afirmar que o vídeo os demonstra.

## Vídeo 2 — whatsapp_business_messaging

Objectivo: provar que a aplicação envia uma mensagem através da permissão e que o destinatário de teste a recebe no cliente WhatsApp.

1. Usar uma conta/número próprios de teste e um destinatário autorizado/consentido; não usar clientes ou pendentes ERP.
2. Abrir uma conversa no painel; identificar o canal e o contexto da empresa.
3. Enviar uma mensagem adequada à janela/categoria aplicável. Mostrar a acção na aplicação e a sua resposta real.
4. Mostrar o cliente WhatsApp (web ou móvel) do destinatário a receber e apresentar a mesma mensagem. Se demonstrar recepção na inbox, mostrar a resposta do destinatário e a entrada correspondente no painel.
5. Como contexto adicional, mostrar nota interna, atribuição/transferência e ficha CRM. Notas internas não devem aparecer no cliente WhatsApp.
6. Manter a sequência clara e sem simular um cliente externo. Não expor OTP, tokens, dados de clientes ou números não autorizados.

Fala sugerida: «A equipa responde a partir da inbox, com histórico e contexto do cliente. Agora mostramos a mesma mensagem recebida no WhatsApp do destinatário de teste. Notas internas e transferências ficam apenas na área da equipa.» Só usar a parte da recepção quando ela for realmente mostrada.

O ensaio local mostra resposta fictícia, nota interna, CRM e atendimento. Não existe um cliente WhatsApp receptor nesse ensaio.

## Antes de gravar os ficheiros para submissão

É necessário definir e autorizar um ambiente/app/WABA/número de teste próprios, sem modificar o ERP ou a integração actual; homologar o transporte e os destinos e manter os controlos de consentimento/segurança. Confirmar no painel quais os requisitos de verificação, privacidade, eliminação de dados e acesso do revisor aplicáveis à app. Preparar instruções que correspondam à versão efectivamente disponível ao revisor. Não criar ou submeter requisitos/contas/permissões reais nesta entrega.

Autenticação/OTP continua no ERP; a biblioteca pode consultar modelos AUTHENTICATION, mas não transfere a propriedade dos códigos para a inbox/CRM. O campo rejected_reason e os componentes de exemplo seguem o contrato documentado: [referência oficial de templates](https://developers.facebook.com/docs/graph-api/reference/whats-app-business-hsm/).

Estado desta entrega: interface e ensaios locais testados; gravação final de evidência real e submissão Meta pendentes. Nenhum vídeo garante aprovação.

## Ambiente separado preparado em 27/12/2026

Interfaces aprovadas; a preparação do ambiente foi autorizada sem envios reais. O checkout logigate-whatsapp-meta-test está separado e usa a porta loopback 8012. Acesso/arranque/testes em ../operations/meta-test-environment.md. O inventário de activos reais permanece vazio; esta autorização não activa transporte, não regista callback nem submete vídeos à Meta.
