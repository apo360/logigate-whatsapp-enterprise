# Demonstração de interfaces e testes de navegador

## Arranque

No repositório Enterprise, usar PHP/Composer/Python 3/Node compatíveis. Instalar dependências fixadas com composer install e npm ci. Executar npx playwright install chromium para o browser de QA e npm run build para os assets. Não importar .env, vendor, chaves ou dados ERP.

```
npm run demo
```

O servidor escuta apenas 127.0.0.1:8011 e gera um URL temporário em storage/logs/interface-demo.json. Abrir esse URL para instalar o cookie da sessão de demonstração; depois navegar pelas quatro interfaces. O URL só permite aceder a fixtures fictícias locais. Não publicar nem encaminhar esta porta para fora da máquina.

O worker PHP usa tests/bootstrap.php e Tests/TestCase: uma única ligação SQLite :memory:, APP_KEY efémera, sessão/cache array, fila null e Http::fake. A fixture tem duas empresas, dois operadores, contas/números, conversas, contactos, funil, tarefas e catálogo de templates. As acções são reais nos serviços internos, com o transporte externo interceptado. Novas respostas preparadas são processadas apenas pelo worker fictício. Encerrar o servidor elimina a memória da demonstração; nunca executar este harness em produção.

## Executar QA

Com o servidor acabado de arrancar:

```
npm run test:ui
```

Oito percursos Chromium, um worker, zero retries: management, messaging, criação WABA, criação contacto, separação de empresas, quatro módulos móveis (390px), atribuição/transferência e etiquetas/segmentos. Os testes de escrita esperam fixtures limpas; reiniciar o servidor antes de repetir a suite completa. Não há migrate:fresh ou dados persistidos. O relatório HTML fica em storage/framework/browser-report/index.html, o JSON em storage/logs/interfaces-browser-results.json, e capturas/traces/vídeos nos directórios ignorados de storage.

## Gravar os ensaios

Após QA, no mesmo servidor:

```
npm run record:ui
```

Produz video-01-management-ENSAIO.webm e video-02-messaging-ENSAIO.webm em storage/app/ui-evidence, 1440×1000 e sem áudio. Há pausas de leitura intencionais no script de gravação; não são esperas usadas para esconder falhas nos testes. As operações/templates criados neste percurso continuam fictícios. Os vídeos não demonstram uso real de permissões nem recepção no cliente WhatsApp.

Para parar, usar Ctrl+C no terminal do demo. O runner encerra o worker filho no bloco finally. Se um processo for terminado forçadamente, confirmar que só se encerra o PID do runner cuja linha de comando corresponde a tools/interface-demo/serve.py; não parar serviços PHP/ERP por nome genérico. Reiniciar gera nova chave, URL e fixtures. Nenhum scheduler operacional é criado.

## Limites

Um único kernel e sessão de ensaio partilhados; não é staging multiutilizador. Há protecção loopback/Host/URL temporário/cookie SameSite e origem de POST; o CSRF normal do produto é testado noutras suites, mas este harness usa o kernel de testes. Não é login alternativo nem configuração activável no produto normal. Credenciais apresentadas na fixture são fictícias; segredos não são devolvidos nos ecrãs. Ver ../meta/APP-REVIEW-ROTEIROS.md antes de preparar uma submissão real.
