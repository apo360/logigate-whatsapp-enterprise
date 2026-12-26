# Segurança

Não publicar vulnerabilidades com tokens, OTP, senhas, .env, dumps ou dados de clientes. O canal privado de reporte e o responsável de segurança devem ser definidos antes de publicar este repositório; não existe contacto inventado neste ficheiro.

O produto está em fundação e não deve receber dados reais ou ser colocado em produção. Segredos e bases locais são próprios e ignorados pelo Git. A integração central está desactivada por omissão e não existem credenciais reais configuradas por esta intervenção. O adapter é comprovado com mocks. Não há adapter de transporte Meta. A protecção HTTP aplica-se ao cliente Laravel, não substitui isolamento de rede.

Testes usam exclusivamente SQLite :memory:, chave efémera e serviços simulados. Não remover guards de ambiente/configuração para executar uma suite. Actualizações de dependências devem preservar os locks, auditar advisories e passar os checks.

OTP, autenticação e senhas do importador permanecem no ERP. Identidade/multi-tenancy, MFA e RBAC têm implementação e testes locais no LOTE 02. A aceitação operacional com credenciais próprias e a prova MySQL/concorrência permanecem pendentes. Consentimentos, retenção, incidentes e conformidade exigem definição e prova antes do piloto. A rotação de credenciais Meta nesta fase é apenas local, sem revogação ou validação remota.
