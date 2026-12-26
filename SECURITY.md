# Segurança

Não publicar vulnerabilidades com tokens, OTP, senhas, .env, dumps ou dados de clientes. O canal privado de reporte e o responsável de segurança devem ser definidos antes de publicar este repositório; não existe contacto inventado neste ficheiro.

O produto está em fundação e não deve receber dados reais ou ser colocado em produção. Segredos e bases locais são próprios e ignorados pelo Git. Não há credenciais Meta/central ou adapters activos. A protecção HTTP aplica-se ao cliente Laravel, não substitui isolamento de rede.

Testes usam exclusivamente SQLite :memory:, chave efémera e serviços simulados. Não remover guards de ambiente/configuração para executar uma suite. Actualizações de dependências devem preservar os locks, auditar advisories e passar os checks.

OTP, autenticação e senhas do importador permanecem no ERP. Identidade multi-tenant, MFA obrigatório, rotação de segredos, consentimentos, retenção, incidentes e conformidade requerem implementação e prova nos lotes seguintes. Spatie instalado não significa RBAC já operacional.
