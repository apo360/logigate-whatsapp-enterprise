# Preparação da transferência do teste Enterprise

Destino autorizado: **logigate.hongayetu.com**. Apenas o ambiente de teste WhatsApp Enterprise; ERP, base, credenciais, app Meta e callback existentes permanecem separados. Preparação local não equivale a publicação. Não efectuar envios reais.

## Callback localizado

Em 29/12/2026, duas consultas GET à Meta confirmaram o callback da app actual: **https://aduaneiro.hongayetu.com/api/webhooks/whatsapp**. A rota corresponde também à documentação e ao código do ERP. Sem query string; impressão SHA-256 ca9bbb93a0a0faa7613c21bd18bda9a02d66f0f04bc81c8b33615671c4829cbf, igual às consultas anteriores. Não foi pedido challenge ao ERP, não houve POST nem alteração de subscrições. O domínio logigate.hongayetu.com é o destino pretendido para o Enterprise, não o callback actualmente registado.

## Material pronto para entrega

`python tools/meta-review/transfer.py` gera storage/app/meta-review/transfer/enterprise-test-source.zip e transfer-receipt.json, ambos privados/ignorados. O ZIP contém código seleccionado do Enterprise, locks de dependências, assets compilados, plano, modelo sem segredos e checksums individuais. Não inclui .env actual, APP_KEY, bases SQLite, tokens, App Secret, logs, vídeos, sessões, SSH, vendor, node_modules ou o harness de demonstração. A preparação não altera configuração de aplicação nem regista o destino no inventário Meta.

É um pacote de origem para preparar staging, não uma instalação imediatamente publicável. APP_KEY e base exclusivas precisam de provisionamento no destino; nenhuma base deve ser copiada do ERP. As dependências serão instaladas pelos locks após inventário do servidor e escolha de directório exclusivo. Não executar migrations, seeds, workers, scheduler, troca de symlink, limpeza de cache do ERP ou reload de servidor durante a descoberta.

## Descoberta do destino

A configuração local contém o alias SSH hongayetu-prod. A tentativa BatchMode/StrictHostKeyChecking em 29/12/2026 recusou autenticação por chave pública. O diagnóstico indica que a chave pública foi oferecida e aceite pelo servidor, mas a autenticação não concluiu no modo automático; não há agente SSH disponível. A causa exacta da falha de assinatura/desbloqueio não foi confirmada. Uma identidade está configurada, mas não foi possível estabelecer acesso; não foram exibidas nem copiadas chaves privadas. A existência desse alias não comprova que este seja o servidor do domínio. Restaurar autenticação local por utilizador e chave autorizados; nunca enviar chaves/senhas pelo chat. Não desactivar verificação da chave do servidor.

Com acesso restabelecido, inspeccionar apenas: correspondência DNS/servidor, virtual host do domínio, raiz e serviço actualmente atendido, Nginx/Apache/container, versão/extensões PHP, Composer, disco disponível e TLS. Não despejar .env, configuração completa ou logs com segredos. A consulta HTTPS pública devolveu HTTP 302 através de Cloudflare; os endereços DNS públicos não confirmam o servidor de origem. A raiz remota e o serviço actual ainda são desconhecidos. Não assumir que o domínio está vazio nem substituir o virtual host existente.

## Preparação da publicação

1. Identificar um directório e processo exclusivos, sem sobreposição com o ERP ou aplicação actualmente servida no domínio.
2. Preparar credenciais próprias, cookie sem Domain partilhado, cache e storage exclusivos. Rever colisões de nomes/caminhos de cookies antes de servir no domínio.
3. Definir ingresso HTTPS autenticado para revisão e acesso de operadores. O servidor tools/interface-demo foi concebido apenas para loopback e não pode ser publicado ou encaminhado para a Internet.
4. Preservar app/Support/SimulationOnly.php, tests/bootstrap.php e tests/TestCase.php. O receptor Laravel também exige simulação; este pacote não o transforma num callback real. Preparar separadamente o receptor de teste apenas de entrada para a app dedicada antes de o registar. O public_id da aplicação interna não equivale ao Meta App ID.
5. Confirmar novos App ID, WABA e Phone Number ID da app dedicada. Não reutilizar automaticamente os activos da app antiga, não alterar o callback aduaneiro e não subscrever a WABA nesta preparação.
6. Só depois de conhecer o servidor, preparar a configuração exacta do domínio, instalar em paralelo e validar privadamente. A publicação exige revisão concreta da configuração final. Nesta entrega não há DNS, certificado, virtual host, transporte ou callback novos activados.

## Reversão e evidência

Como esta preparação não altera serviços remotos, não requer reversão de produção. Na etapa futura, guardar a configuração exacta anterior do virtual host e do serviço e definir uma reversão que não toca no ERP nem remove callbacks. Comparar hashes e estados dos projectos originais antes/depois. O relatório privado callback-transfer-discovery.json regista apenas URL sem parâmetros, fingerprint, IDs e métodos GET; não inclui token.
