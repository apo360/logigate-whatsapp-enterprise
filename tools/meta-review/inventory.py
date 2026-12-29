"""Offline inventory validation. No networking, provider binding or secret handling."""
import re
from urllib.parse import urlsplit
ID_FIELDS=('meta_app_id','business_portfolio_id','waba_id','phone_number_id')
INPUT_FIELDS=set(ID_FIELDS)|{'display_phone_number','authorized_test_recipient','public_https_origin','app_relationship','test_asset_scope'}
BLOCKED_FLAGS=('callback_registered','own_credentials_provisioned','transport_enabled','approved_real_send')

def validate_input(data):
    if not isinstance(data,dict) or set(data)-INPUT_FIELDS:
        raise ValueError('Apenas identificadores e metadados permitidos; não incluir tokens, App Secret ou códigos.')
    for key in ID_FIELDS:
        value=data.get(key)
        if value is not None and (not isinstance(value,str) or not re.fullmatch(r'[0-9]{1,64}',value)):
            raise ValueError('Identificador inválido: '+key+' deve ser texto numérico.')
    for key in ('display_phone_number','authorized_test_recipient'):
        value=data.get(key)
        if value is not None and (not isinstance(value,str) or not re.fullmatch(r'\+[1-9][0-9]{7,14}',value)):
            raise ValueError('Telefone inválido: '+key+' deve usar formato internacional.')
    if data.get('app_relationship','unknown') not in ['unknown','separate','shared_with_erp']:
        raise ValueError('Indicar se a app é separada ou partilhada com o ERP.')
    if data.get('test_asset_scope','unknown') not in ['unknown','meta_test_number','dedicated_test_number','shared_with_erp']:
        raise ValueError('Tipo de número de teste inválido.')
    origin=data.get('public_https_origin')
    if origin is not None:
        if not isinstance(origin,str) or len(origin)>253:raise ValueError('Origem HTTPS inválida.')
        try:
            url=urlsplit(origin)
            port=url.port
        except ValueError:
            raise ValueError('Origem HTTPS inválida.') from None
        if url.scheme!='https' or not url.hostname or not re.fullmatch(r'[a-zA-Z0-9](?:[a-zA-Z0-9.-]*[a-zA-Z0-9])?',url.hostname) or '.' not in url.hostname or url.hostname.replace('.','').isdigit() or url.username or url.password or port or url.query or url.fragment or url.path not in ['', '/']:
            raise ValueError('Fornecer só a origem HTTPS, sem caminho, credenciais ou parâmetros.')
    return data

def validate_inventory(inventory):
    if inventory.get('environment')!='meta-review-isolated' or inventory.get('phase') not in ['preparation_no_real_operations','assets_inventory_only']:
        raise ValueError('Inventário de teste inesperado.')
    allowed=INPUT_FIELDS|set(BLOCKED_FLAGS)|{'environment','phase','permissions','callback_url','secrets','source'}
    if set(inventory)-allowed:raise ValueError('Campo não permitido no inventário privado.')
    validate_input({key:value for key,value in inventory.items() if key in INPUT_FIELDS})
    if inventory.get('callback_url') is not None:raise ValueError('Callback não pode ser configurado nesta recolha offline.')
    if any(inventory.get(key) is not False for key in BLOCKED_FLAGS):raise ValueError('Operação real permanece bloqueada.')
    if inventory.get('permissions')!=['whatsapp_business_management','whatsapp_business_messaging']:
        raise ValueError('Permissões do inventário inesperadas.')
    return all(inventory.get(key) is not None for key in ID_FIELDS)
