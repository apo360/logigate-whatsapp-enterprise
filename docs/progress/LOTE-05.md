# RELATÓRIO LOTE 05 — Caixa de entrada

Data: 27/12/2026, Africa/Luanda. Estado: implementado e validado localmente em simulação, sem activação real. Entrega conjunta autorizada dos LOTES 05, 06, 07 e 08 após aprovação do LOTE 04.

## Ambiente

Produto independente em C:/Users/USER/Projetos/logigate-whatsapp-enterprise; branch codex/lotes-05-08-operacoes, base 6bd68a39ee3906e600f3eb5c024e6cb07acc2b3b. Versão conjunta 0.8.0, Laravel 12/PHP 8.4.1+, Livewire 3, Blade/Tailwind. Sem novas dependências de execução. Commit final identificável pelo histórico desta branch e working tree limpa após entrega.

## Entregas

- Recepção assinada de mensagens, correlação histórica app/WABA/número, inbox durável, deduplicação e quarentena.
- Contactos canónicos e conversas por canal, histórico cifrado, notas internas, pesquisa recente, respostas rápidas e interface Livewire em três painéis.
- Respostas dentro da janela de serviço, chave idempotente, outbox/job de IDs, claim antes do POST simulado, recibos e unknown sem retry.
- Multimédia privada cifrada, obtenção explícita, URL/MIME/tamanho/hash validados, download protegido e quarentena.
- Actualização por polling autenticado de cinco segundos; grants de canal e restrições por departamento em cada render/acção.

O protótipo [operacoes.html](../prototypes/operacoes.html) foi criado antes da implementação de atendimento/CRM. Navegação lateral, formulários protegidos, separação de permissões e vistas em português; sem acesso fictício de produção.

## Evidências

Entrega conjunta: 238 testes e 2.086 asserções Enterprise, incluindo 79 testes novos e manutenção dos 159 anteriores. Pint e PHPStan nível 6 sem erros; build, compilação Blade e auditorias de dependências aprovados. ERP isolado: 97 testes/520 asserções; três cenários entre processos aprovados sem rede real.

Contagens, hashes e limites estão em [lotes-05-08-validation.json](lotes-05-08-validation.json); percursos cobertos em [testes](../testing/lotes-05-08.md). Os testes usam apenas SQLite :memory:, chave efémera e HTTP interceptado. O SQLite local do produto só recebeu schema depois dos checks: 67 tabelas, zero dados operacionais. Nenhuma base ERP usada.

## Preservação e limites

Sem push/WebSocket, antivirus ou pesquisa de arquivo ilimitada; histórico até 200 entradas e pesquisa nas 200 conversas recentes. Não há caixa de clientes reais ou recepção activada.

ERP original sem alterações funcionais/staged; adapter 04 no mesmo commit, patch e documentos aprovados preservados. Sem envio real, criação de templates real, mudança de app/WABA/número/token/callback, alteração da central, worker operacional ou push. O OTP continua no ERP e não passa ao CRM/fluxos/campanhas. A entrega não certifica produção, MySQL, concorrência distribuída ou homologação visual por navegador.

Consultar [decisão](../decisions/ADR-005-private-inbox.md) e [operação/rollback](../operations/lotes-05-08.md). Os quatro lotes foram tratados dentro desta autorização; LOTE 09 não iniciado.
