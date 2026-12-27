# Operação local dos LOTES 05 a 08

Entrega em C:/Users/USER/Projetos/logigate-whatsapp-enterprise, branch codex/lotes-05-08-operacoes. Versão 0.8.0. A autorização cobre quatro lotes, preservando ERP e Meta. LOTE 09 não iniciado.

## Acesso

Após identidade central/MFA e selecção de empresa, abrir /workspace/inbox, /workspace/support, /workspace/crm, /workspace/campaigns ou /workspace/automations. A navegação lateral respeita permissões. Não foram criadas contas de acesso, canais, credenciais ou dados reais. Com a central desactivada não se inventa um login alternativo; as demonstrações funcionais são fixtures em memória nos testes. O protótipo estático docs/prototypes/operacoes.html usa só exemplos fictícios e não requer login.

Inbox revalida direitos em cada polling/acção. Operadores precisam de grant de canal, membership de departamento e disponibilidade/capacidade para receber atribuições. Respostas rápidas e notas não enviam por si. Na configuração local os serviços de envio/processamento recusam execução; a interface não é uma activação real de comunicação.

CRM permite contactos, leads, empresas, pipelines, oportunidades, actividades e segmentos. Existem entradas POST protegidas/CSRF para campos estruturados e associação de empresa. Não há importação ERP, exportação em massa ou processamento IA. Consentimento exige referência verificável do operador; isto regista a evidência declarada, sem provar consentimento jurídico por si.

Campanha: criar segmento, registar consentimentos explícitos, escolher template MARKETING, parâmetros, exclusões, orçamento/estimativa e data. Rever audiência/custo e obter aprovação de outro actor autorizado. Pausa/cancelamento impedem dispatch ainda não iniciado; não cancelam um POST já reclamado nem desfazem uma entrega. Resultados uncertain conservam orçamento e exigem reconciliação futura, nunca retry automático.

Fluxo: criar definição, activar, iniciar com contexto autorizado/data ou aguardar gatilho local. Passos persistidos impedem efeitos repetidos. Esperas não bloqueiam o processo. Pausa/retoma não repete passos anteriores. Falhas ficam retidas com código genérico; não há repetição manual de passos falhados ou revisão de publicação nesta versão.

## Processadores e verificação

Todos os dez comandos wae:* recusam execução fora de testing + SQLite :memory: exclusivo. Nenhum comando tem agendamento nem serviço iniciado. Os seis novos são wae:inbound, wae:replies, wae:recover-replies, wae:automation-tick, wae:automation-webhooks e wae:campaigns-tick. Jobs de resposta contêm apenas IDs; não iniciar queue:work operacional.

Reproduzir: composer validate --strict, composer check, npm ci, npm run build, composer audit --locked e npm audit --audit-level=moderate. Testes dedicados: php vendor/bin/phpunit tests/Feature/Operations. As protecções de bootstrap retiram ligações persistentes antes de providers e Http::preventStrayRequests bloqueia pedidos não simulados.

Os cinco schemas adicionais foram aplicados apenas pelo runner tools/migrate-local.php ao SQLite exclusivo vazio. Há 67 tabelas e zero linhas operacionais; não existem fixtures persistidas. Não utilizar migrate:fresh no ERP ou neste ficheiro com dados. Não copiar .env, chaves, vendor ou bases do ERP.

## Coexistência e rollback

ERP original e worktree do adapter 04 permanecem nas mesmas revisões; patch e hashes dos documentos 00 preservados. As novas funcionalidades não criam callbacks Meta, apps, WABA ou números, nem mudam a selecção de transporte ERP. O contrato de OTP e o seu material efémero permanecem fora do histórico/CRM/campanhas.

Para descontinuar os módulos locais, suspender novos agendamentos/campanhas/fluxos e manter os ledgers/outboxes e estados para reconciliação; não apagar pendentes/unknown nem reencaminhar por transporte alternativo. Regressar ao commit 6bd68a39ee3906e600f3eb5c024e6cb07acc2b3b exige checkout separado e validação de compatibilidade do schema, nunca down migrations destrutivas numa base com conteúdo. Não foi aplicado rollback ao ERP.

Antes de produção: credenciais e ambiente próprios, contratos centrais, homologação MySQL/concorrência/Redis, scan de anexos e streaming limitado, DNS/SSRF, storage privado/retention e backup/restore, monitorização e reconciliação, acessibilidade/browser e traduções completas. UI actual em português; não se afirma homologação visual/móvel ou disponibilidade de Inglês/Francês. Não há permissão implícita para ultrapassar estes gates.
