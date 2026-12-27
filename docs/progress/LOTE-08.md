# RELATÓRIO LOTE 08 — Automações e campanhas

Data: 27/12/2026, Africa/Luanda. Estado: implementado e validado localmente em simulação, sem activação real. Entrega conjunta autorizada dos LOTES 05, 06, 07 e 08 após aprovação do LOTE 04.

## Ambiente

Produto independente em C:/Users/USER/Projetos/logigate-whatsapp-enterprise; branch codex/lotes-05-08-operacoes, base 6bd68a39ee3906e600f3eb5c024e6cb07acc2b3b. Versão conjunta 0.8.0, Laravel 12/PHP 8.4.1+, Livewire 3, Blade/Tailwind. Sem novas dependências de execução. Commit final identificável pelo histórico desta branch e working tree limpa após entrega.

## Entregas

- Fluxos versionados declarativos, gatilhos, condições, passos idempotentes, esperas, agendamento, pausa/retoma e limite causal.
- Acções locais e comunicação simulada sujeita à janela/consentimento; webhooks de metadados assinados com outbox, allowlist e retries limitados.
- Consentimentos explícitos por finalidade/canal/telefone com ledger de versões e evidência; STOP suprime globalmente sem reactivação automática.
- Campanhas MARKETING, segmentos, exclusões, personalização, pré-visualização e aprovação independente com audiência fixada.
- Orçamento em cêntimos e estimativas manuais, reservas atómicas, limites diários/frequência, pausa/cancelamento, accepted/rejected/unknown e bloqueio de retry genérico.

O protótipo [operacoes.html](../prototypes/operacoes.html) foi criado antes da implementação de atendimento/CRM. Navegação lateral, formulários protegidos, separação de permissões e vistas em português; sem acesso fictício de produção.

## Evidências

Entrega conjunta: 238 testes e 2.086 asserções Enterprise, incluindo 79 testes novos e manutenção dos 159 anteriores. Pint e PHPStan nível 6 sem erros; build, compilação Blade e auditorias de dependências aprovados. ERP isolado: 97 testes/520 asserções; três cenários entre processos aprovados sem rede real.

Contagens, hashes e limites estão em [lotes-05-08-validation.json](lotes-05-08-validation.json); percursos cobertos em [testes](../testing/lotes-05-08.md). Os testes usam apenas SQLite :memory:, chave efémera e HTTP interceptado. O SQLite local do produto só recebeu schema depois dos checks: 67 tabelas, zero dados operacionais. Nenhuma base ERP usada.

## Preservação e limites

Editor orientado simples, sem grafo visual ou revisão de versão publicada; custos estimados, sem consulta de tarifário/facturação real. Agendamentos não activam scheduler. Homologação de destinos, MySQL, entrega real e monitorização continuam pendentes.

ERP original sem alterações funcionais/staged; adapter 04 no mesmo commit, patch e documentos aprovados preservados. Sem envio real, criação de templates real, mudança de app/WABA/número/token/callback, alteração da central, worker operacional ou push. O OTP continua no ERP e não passa ao CRM/fluxos/campanhas. A entrega não certifica produção, MySQL, concorrência distribuída ou homologação visual por navegador.

Consultar [decisão](../decisions/ADR-008-campaign-automation-controls.md) e [operação/rollback](../operations/lotes-05-08.md). Os quatro lotes foram tratados dentro desta autorização; LOTE 09 não iniciado.
