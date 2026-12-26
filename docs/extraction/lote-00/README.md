# LOTE 00 — Logigate WhatsApp Enterprise

Auditoria de 26/12/2026 (Africa/Luanda). Estado: documentação preliminar para aprovação. O LOTE 01 não foi iniciado.

Referência: `apo360/logigate`, commit `de464c6e01de943c34f5cfa8cf154457840d5a62`, HEAD destacado, working tree inicialmente limpa. Esta pasta contém apenas documentação; não constitui um novo produto instalado.

Começar pelo [relatório A–L](RELATORIO-LOTE-00.md), pela [matriz de extracção](WAE-003-inventario.md) e pela [rastreabilidade de testes](rastreabilidade.md).

| Código | Documento preliminar |
| --- | --- |
| WAE-001 | [Visão estratégica](WAE-001-visao.md) |
| WAE-002 | [Auditoria do módulo](WAE-002-auditoria.md) |
| WAE-003 | [Inventário e matriz de extracção](WAE-003-inventario.md) |
| WAE-004 | [Mapa de dependências](WAE-004-dependencias.md) |
| WAE-005 | [Requisitos](WAE-005-requisitos.md) |
| WAE-006 | [Arquitectura](WAE-006-arquitectura.md) |
| WAE-007 | [Modelo de dados](WAE-007-dados.md) |
| WAE-008 | [Contratos de integração](WAE-008-contratos.md) |
| WAE-009 | [Migração](WAE-009-migracao.md) |
| WAE-010 | [Segurança e protecção de dados](WAE-010-seguranca.md) |
| WAE-011 | [Meta e App Review](WAE-011-meta.md) |
| WAE-012 | [Modelo de ameaças](WAE-012-ameacas.md) |
| WAE-013 | [Testes e regressão](WAE-013-testes.md) |
| WAE-014 | [Roadmap e backlog](WAE-014-backlog.md) |
| WAE-015 | [Design e experiência](WAE-015-design.md) |
| WAE-016 | [Deployment e operação](WAE-016-operacao.md) |
| WAE-017 | [Continuidade e rollback](WAE-017-continuidade.md) |
| WAE-018 | [Decisões propostas](WAE-018-decisoes.md) |

## Convenções de evidência

- **Código:** comportamento identificado por leitura estática neste commit; não comprova execução.
- **Teste existente:** método de teste localizado; não significa que foi executado nesta auditoria.
- **Histórico documentado:** resultado relatado em documento versionado; os artefactos originais podem não estar nesta cópia.
- **Demonstração documentada:** ensaio real relatado anteriormente; não equivale a reprodução ou verificação actual.
- **Proposta:** desenho futuro, sem implementação nem aprovação.
- **Desconhecido:** requer acesso ou evidência adicional, identificado como tal.

O inventário inclui dependências partilhadas necessárias à decisão; não recomenda copiar integralmente esses ficheiros. A classificação de segurança descreve os dados tratados, não uma certificação.

## Método e limites

Leitura do pedido anexado, Git, código, migrations, rotas, testes, documentação e fontes oficiais públicas. Pesquisa por `whatsapp`, `wamid`, `waba`, `phone_number_id`, seguida dos serviços de portal, resolução de empresa, autorização, infra-estrutura e integração central. Referências incidentais em bibliotecas de ícones/mapas e botões de partilha de documentos foram distinguidas da integração Cloud API. Não foram encontrados AGENTS.md nos ancestrais consultados nem nesta árvore, incluindo ficheiros ocultos.

Não foram lidos ficheiros de ambiente reais, consultadas bases de dados, instaladas dependências, iniciados servidores, executadas migrations, chamadas APIs autenticadas, enviados WhatsApps, criados templates, mudadas branches ou efectuados commits/pushes. Não se inferiu disponibilidade em produção a partir do código. O relatório regista a presença de uma credencial literal na configuração versionada de testes sem reproduzir o seu valor.
