# Provas dos LOTES 05–08

Data: 27/12/2026, Africa/Luanda. Evidência estruturada: ../progress/lotes-05-08-validation.json.

## Enterprise

composer validate --strict e composer check aprovados: Pint, PHPStan/Larastan nível 6 sobre 137 ficheiros app sem erros/supressões, PHPUnit 238 testes/2.086 asserções. Os 159 testes anteriores foram mantidos; 79 testes acrescentados para operações. SQLite exclusivamente em memória, HTTP interceptado, chave efémera. O SQLite persistente manteve o hash do LOTE 04 durante os checks, antes da migração local autorizada.

Cobertura nova: assinatura/correlação/deduplicação inbound; dados cifrados; STOP e janela; direitos de canal/departamento e revogação antes do dispatch; respostas idempotentes e incógnitas; recibos antecipados/monotónicos; anexos privados, URL/MIME/checksum; atribuição versionada, disponibilidade/capacidade, distribuição/horário e SLA; CRM/etapas/actividades/segmentos; consentimento e aprovação independente; audiência alterada, reserva/restituição, frequency cap e ausência de repetição; fluxos/esperas/pausas/profundidade/contexto, webhooks assinados e destinos limitados.

Vistas Blade compiladas e cache limpo. Páginas protegidas e interacções Livewire renderizadas em testes HTTP, incluindo XSS e tentativa de seleccionar canal privado. npm ci/build aprovados; auditorias Composer/npm sem advisories/vulnerabilidades no momento do teste. Não foi realizada homologação visual por navegador nem CI remoto.

## ERP — regressão separada

97 testes e 520 asserções na worktree isolada do LOTE 04, configuração tests/Enterprise/phpunit.xml, vendor local em leitura e SQLite :memory:. Mesmas limitações de fixture portável documentadas em lote-04.md; nenhuma migration ERP aplicada a base persistente.

Três cenários IPC aprovados: interrupção/mesma chave/recibo precoce/rollback/callback histórico; OTP consumido antes de pull; provider unknown sem retry/fallback. Ambos os kernels em memória, transporte por pipes, Meta fictícia, zero pedidos reais e processos terminados.

## Preservação

25 documentos aprovados conferidos na origem, destino e blobs Git; quatro ficheiros legados OTP/Meta idênticos; ERP original sem diff funcional/staged, adapter 04 limpo no mesmo commit, patch 04 com SHA preservado. Dez comandos de processamento recusados fora do ambiente isolado. Sem worker/scheduler operacional, envio real, alteração Meta, push ou início de IA09.

## Reproduzir

No Enterprise executar composer check e php vendor/bin/phpunit tests/Feature/Operations. Para ERP usar apenas a configuração isolada e o bootstrap 04, nunca phpunit.xml original. O comando IPC mantém-se:

```
python tools/lote-04/test_integration.py --erp C:/Users/USER/Projetos/logigate-erp-lote-04 --erp-vendor C:/Users/USER/Projetos/logigate/vendor/autoload.php
```

Não se certificam MySQL, execução de migrations legadas específicas de MySQL, concorrência distribuída, central real, malware scanning, custos reais Meta, publicação/App Review ou fluxos de clientes reais.
