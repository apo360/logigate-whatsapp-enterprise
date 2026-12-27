# Interfaces M01–M04 — estado e testes

Data: 27/12/2026, Africa/Luanda. Base: 29e2fee2c460f59d71723b358ecbf34b4189e7f9. Branch: codex/interfaces-meta-review. Entrega local para rever e ensaiar os percursos de whatsapp_business_management e whatsapp_business_messaging, confirmados pelo utilizador.

## Interface construída

Navegação lateral M01–M04, workspace/empresa, cartões de indicadores, estados visuais, identidade do operador, aviso permanente de simulação e adaptação a 390px/1440px. Assets e tipografia locais, sem CDN. Imagens de referência mencionadas no pedido não foram recebidas; a direcção visual é provisória até à comparação com esses anexos.

| Módulo | Implementado na interface | Limite actual |
| --- | --- | --- |
| M01 | Contas WABA, múltiplos números, ambiente, credencial ausente/guardada/expirada, formulários de onboarding local | Sem Embedded Signup ou validação real Meta; registo local não significa conta ligada |
| M02 | Lista/pesquisa de conversas, histórico, resposta rápida, resposta simulada, nota interna, ficha do contacto, fila, atribuição e transferência | Sem mensagem entregue num cliente WhatsApp real; transportes continuam bloqueados |
| M03 | Contactos, leads, funil por etapas, oportunidades, actividades, edição de etiquetas e segmentos | Dados fictícios em memória na demonstração; não há sincronização ERP |
| M04 | Catálogo de autenticação/transaccional/marketing, filtros de categoria/idioma/estado, pré-visualização, rejeição versionada, criação UTILITY/MARKETING com variáveis/exemplos e sincronização | Apenas texto BODY/variáveis posicionais na criação; AUTHENTICATION é consulta do catálogo e mantém o percurso OTP exclusivo do ERP |

## Falhas encontradas e corrigidas

Pedidos HTTP Livewire reais perdiam o contexto da empresa: o middleware persistente validava uma requisição sintética e limpava o contexto antes da acção. O contexto passou a envolver o ciclo completo do update; sessão central/MFA/membership são revalidados e o contexto é limpo no fim. Mantêm-se os guards nos componentes e a verificação dos snapshots. O estado público continua acessível sem sessão de workspace. Foram acrescentadas provas reais de revogação de membership/MFA e de snapshot reapresentado noutra empresa.

A navegação só apresenta a empresa depois de confirmar membership activa. Corrigidos também URLs/cookies do harness de ensaio, transbordamento móvel e markup CRM que sobrepunha o funil ao botão de criação.

## Validação

251 testes PHP / 2.170 asserções, incluindo 13 regressões novas; Pint e PHPStan nível 6 sobre 139 ficheiros app sem erros. Oito testes Chromium: management, messaging, onboarding WABA local, contacto CRM, troca de empresa, quatro ecrãs móveis sem transbordamento, atribuição/transferência e etiquetas/segmentação. Sem testes ignorados ou retries para esconder falhas.

As capturas dos quatro ecrãs e de móvel foram inspeccionadas; amostras dos dois vídeos também. Isto não equivale a auditoria completa WCAG, testes físicos em telemóvel, todos os navegadores ou homologação de produção. Build/locks/auditorias e os cenários ERP estão na evidência estruturada interfaces-m01-m04-validation.json.

## Demonstração e vídeos

O harness tools/interface-demo usa o bootstrap de testes com ligação única testing SQLite :memory:, chave efémera, fixtures fictícias e Http::fake. Escuta apenas 127.0.0.1:8011, com URL temporário/cookie e controlo de origem. Não regista rotas alternativas de login no produto, não lê .env ERP e não enfraquece SimulationOnly. Um só utilizador de ensaio partilha esta sessão; não é servidor multiutilizador nem implantação de staging.

Comandos e arranque em ../operations/interface-demo.md. Capturas e dois vídeos WebM 1440×1000, sem áudio, em storage/app/ui-evidence (ignorados pelo Git). Os vídeos finais de ensaio têm aproximadamente 25 segundos cada; os testes também gravam evidência independente. Roteiro de gravação/submissão em ../meta/APP-REVIEW-ROTEIROS.md.

Os vídeos de ENSAIO não constituem prova de uso real das permissões. Nenhum upload/submissão Meta foi efectuado. Falta um ambiente próprio autorizado para a gravação da criação de template real e do envio com recepção no cliente WhatsApp, além dos restantes requisitos de App Review aplicáveis. Não se promete aprovação.

## Preservação

ERP original e adapter 04 permanecem nas revisões anteriores, sem alterações funcionais. Snapshots 00 e patch 04 preservados. Testes e demonstração não modificaram o SQLite persistente; a única migration local posterior adicionou rejection_reason às versões de templates, no SQLite vazio exclusivo do Enterprise. Permanecem 67 tabelas e zero linhas operacionais. Sem envios reais, alteração de app/WABA/número/callback/token Meta, push ou início de IA09.
