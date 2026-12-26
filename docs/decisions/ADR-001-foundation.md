# ADR-001 — Fundação independente

Data: 26/12/2026. Estado: aceite no âmbito do LOTE 01 pela autorização do utilizador para criar o projecto na localização proposta. Aprovação não estendida aos cenários alternativos Meta/OTP.

## Decisão

Criar `C:\Users\USER\Projetos\logigate-whatsapp-enterprise` como repositório independente, a partir do skeleton oficial Laravel 12, sem copiar código funcional, histórico, .env ou credenciais do ERP. Usar módulo System como primeiro exemplo de separação Domain/Application/Http/Livewire; não criar módulos vazios de funcionalidades futuras.

Preservar Laravel 12, Livewire 3 e Tailwind 3 para compatibilidade; PHP mínimo 8.4.1. Usar ferramenta de build actual compatível com Node 24, sem transportar o Vite 5 do ERP. Instalar Spatie sem publicar migrations ou configurar papéis de negócio prematuramente.

Local inicial: SQLite exclusivo e vazio, sem migrations executadas sobre ele; MySQL permanece alvo de produção a provisionar e testar depois. Suite exclusivamente SQLite :memory:, com todas as ligações persistentes removidas antes do registo de providers. Fila null, email array, broadcasting null e HTTP Laravel bloqueado por omissão.

## Consequências e limites

Não há identidade multi-tenant nem canais neste lote. Não foram decididos app Meta, contratos centrais, obtenção efémera/cofre OTP ou rollout de mensagens. Testes em memória não demonstram MySQL/concorrência. Não foram incluídos Horizon, Redis ou Reverb sem um consumidor real.

Laravel 12 está na fase de segurança, com fim indicado em 24/02/2027; criar gate de revisão/actualização antes de lançamento. Livewire 3 é a linha de compatibilidade escolhida, sem inferir suporte futuro. Fontes consultadas em 26/12/2026: [Laravel releases](https://laravel.com/docs/12.x/releases), [Livewire 3](https://livewire.laravel.com/docs/3.x/installation) e [Vite](https://vite.dev/guide/).
