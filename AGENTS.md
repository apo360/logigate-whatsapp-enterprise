# Logigate WhatsApp Enterprise

Comunicação e documentação em português de Angola; identificadores técnicos em inglês.

## Limites

- Este repositório é independente do Logigate Aduaneiro. Não escrever no ERP nem copiar .env, credenciais, dados ou APP_KEY.
- O LOTE 01 só cria a fundação. Identidade/canais, transporte Meta e integração ERP pertencem aos lotes posteriores.
- Não enviar mensagens, criar templates, mudar apps/números/WABA/callbacks ou consultar configurações Meta sem autorização específica.
- Não executar migrations ou testes sobre bases persistentes sem confirmar isolamento e escopo autorizado. A suite deste repositório só usa a ligação testing SQLite :memory: e recusa cache de configuração.
- Não publicar, criar remoto ou fazer push sem autorização.
- Nunca persistir OTP em claro em filas, outbox, logs, histórico ou IA; OTP continua a pertencer ao ERP.

## Organização

Domínio em app/Domain/<Module>, casos de uso em app/Application/<Module>, adapters em app/Infrastructure quando necessários. Controllers/Livewire são entradas. Não criar módulos vazios nem implementar abstracções de fornecedores antes do lote correspondente. Bindings em Providers.

## Validação

Executar composer validate --strict, composer check, npm ci e npm run build. Tests/bootstrap.php e Tests/TestCase impõem ambiente testing, retiram todas as ligações persistentes e bloqueiam HTTP não simulado. Não enfraquecer estas protecções para passar testes. Rever docs/decisions e docs/progress antes de avançar lotes.
