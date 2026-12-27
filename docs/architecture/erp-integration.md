# Modelo da integração ERP — LOTE 04

```mermaid
sequenceDiagram
    participant E as ERP isolado
    participant Q as Ledger ERP
    participant A as API Enterprise
    participant W as Worker Enterprise
    participant M as Meta simulada
    E->>Q: Gravar notificação + owner/epoch + referência
    E->>A: Envelope + chave estável, sem OTP
    A->>A: Mensagem + referência + tentativa + outbox
    A-->>E: 202 e snapshot versionado
    W->>W: Claim durável
    W->>E: Pedido assinado de material de uso único
    E-->>W: Material efémero, sem cache
    W->>M: BODY + COPY_CODE ou UTILITY
    M-->>W: wamid / rejeição / incerteza
    W->>W: Resultado + evento de estado transaccional
    W->>E: Callback assinado, apenas metadados
    E->>Q: Deduplicar e aplicar versão/correlação
```

| Repositório/tabela | Conteúdo |
| --- | --- |
| Enterprise: erp_integrations | Binding verificado de tenant/actor/canal/templates, destino próprio, epoch e flags; routing imutável |
| Enterprise: erp_credentials | Versão, hash de token, segredo cifrado, scopes e revogação |
| Enterprise: erp_submissions | Identidade de negócio e referência efémera, sem OTP, destinatário ou parâmetros |
| Enterprise: erp_status_events | Outbox de snapshots imutáveis; lease, backoff, falha retida e ID estável |
| Enterprise: outbound_messages.state_version | Versão crescente; alteração de estado e outbox na mesma transacção |
| ERP: enterprise_transport_ownerships | Owner/epoch/binding/chave por tentativa, handoff recuperável, referência e libertação de material |
| ERP: enterprise_status_inbox | Event ID e hash; deduplicação sem corpo sensível |
| ERP: enterprise_material_nonces | Nonce e hash do pedido; sem código ou resposta |

FKs compostas e contexto fechado protegem dados do Enterprise. O cliente não escolhe tenant/canal/template por JSON. O worker revalida actor/permissão, tenant, canal, token Meta, revisão e credencial da integração. As chaves históricas são necessárias apenas enquanto houver referências/callbacks pendentes; a sua eliminação requer política aprovada.

O callback não define senha, renova código ou acede a dados aduaneiros. A API não oferece importação de empresas/clientes do ERP. O Ledger ERP mantém as referências Enterprise mesmo quando uma operação posterior substitui a notificação. O receptor Meta legado continua no ERP sem alteração de caminho, assinatura, configuração ou implementação.
