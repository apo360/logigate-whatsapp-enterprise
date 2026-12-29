"""Explicitly authorized Meta GET audit. No Laravel boot, writes, sends or secret output."""
import hashlib
import http.client
import json
import re
import ssl
import sys
from datetime import datetime,timezone
from pathlib import Path
from urllib.parse import urlencode,urlsplit
from check import ROOT,inspect
from inventory import validate_inventory

HOST='graph.facebook.com'
VERSION='v27.0'
MAX_BYTES=2*1024*1024

def load_token(path):
    entries=[]
    for line in Path(path).read_text(encoding='utf-8-sig').splitlines():
        if line.startswith('META_TEST_ACCESS_TOKEN='):
            entries.append(line.split('=',1)[1].strip().strip('"').strip("'"))
    if len(entries)!=1 or not re.fullmatch(r'[A-Za-z0-9._|\-]{16,8192}',entries[0]):
        raise ValueError('Ficheiro privado sem um único token válido em formato.')
    return entries[0]

def plan(assets):
    if not validate_inventory(assets):raise ValueError('Identificadores incompletos.')
    app,business,waba,phone=[assets[key] for key in ['meta_app_id','business_portfolio_id','waba_id','phone_number_id']]
    return {
        'token_metadata':('/debug_token',{}),
        'app':('/'+app,{'fields':'id,name'}),
        'waba':('/'+waba,{'fields':'id,name'}),
        'waba_phones':('/'+waba+'/phone_numbers',{'fields':'id,display_phone_number,verified_name','limit':'100'}),
        'phone':('/'+phone,{'fields':'id,display_phone_number,verified_name,code_verification_status'}),
        'business':('/'+business,{'fields':'id,name'}),
        'business_wabas':('/'+business+'/owned_whatsapp_business_accounts',{'fields':'id,name','limit':'100'}),
        'subscribed_apps':('/'+waba+'/subscribed_apps',{}),
        'webhook_configuration':('/'+phone,{'fields':'webhook_configuration'}),
    }

class ReadOnlyGraph:
    def __init__(self,token,assets,connection_factory=None):
        self._token=token
        self._plan=plan(assets)
        self._factory=connection_factory
        self.audit=[]
    def get(self,label):
        if label not in self._plan or len(self.audit)>=10:raise ValueError('Consulta não autorizada.')
        path,parameters=self._plan[label]
        parameters=dict(parameters)
        if label=='token_metadata':parameters['input_token']=self._token
        target='/'+VERSION+path+'?'+urlencode(parameters)
        audit={'target':label,'method':'GET'}
        self.audit.append(audit)
        connection=None
        try:
            connection=self._factory() if self._factory else http.client.HTTPSConnection(HOST,timeout=15,context=ssl.create_default_context())
            connection.set_debuglevel(0)
            connection.request('GET',target,headers={'Authorization':'Bearer '+self._token,'Accept':'application/json','User-Agent':'Logigate-Meta-Test-ReadOnly/1.0'})
            response=connection.getresponse();audit['http_status']=response.status
            raw=response.read(MAX_BYTES+1)
            if len(raw)>MAX_BYTES:return {'ok':False,'reason':'response_too_large'}
            if 300<=response.status<400:return {'ok':False,'reason':'redirect_refused'}
            try:data=json.loads(raw)
            except (ValueError,UnicodeError):return {'ok':False,'reason':'invalid_json'}
            if not isinstance(data,dict):return {'ok':False,'reason':'invalid_shape'}
            if not 200<=response.status<300 or 'error' in data:
                error=data.get('error',{})
                safe={key:error[key] for key in ['code','error_subcode'] if isinstance(error.get(key),int)} if isinstance(error,dict) else {}
                return {'ok':False,'reason':'api_refused',**safe}
            return {'ok':True,'data':data}
        except Exception as error:
            # Never log an exception message/request/headers: these can contain a token.
            audit['failure_type']=type(error).__name__
            return {'ok':False,'reason':'network_or_protocol_error'}
        finally:
            if connection is not None:connection.close()

def digits(value):return re.sub(r'[^0-9]','',str(value or ''))
def failed(result):return {key:value for key,value in result.items() if key!='data'}
def match_list(result,identifier,key='id'):
    if not result['ok']:return {'status':'not_verified',**failed(result)}
    data=result['data'];rows=data.get('data',[])
    if not isinstance(rows,list):return {'status':'not_verified','reason':'invalid_shape'}
    found=any(isinstance(row,dict) and str(row.get(key,''))==identifier for row in rows)
    return {'status':'verified' if found else 'not_found_first_page','pagination_incomplete':bool(data.get('paging',{}).get('next')) and not found}
def callback_summary(value):
    if not isinstance(value,str) or not value:return {'configured':False}
    try:
        parsed=urlsplit(value)
        return {'configured':True,'scheme':parsed.scheme,'host':parsed.hostname,'fingerprint':hashlib.sha256(value.encode()).hexdigest()}
    except ValueError:return {'configured':True,'parse':'not_available'}

def run():
    inspect()
    private=ROOT/'storage/app/meta-review'
    secret_file=(private/'credentials.env').resolve()
    if not secret_file.is_relative_to(ROOT.resolve()):raise ValueError('Credencial fora da worktree dedicada.')
    assets=json.loads((private/'assets.json').read_text(encoding='utf-8'))
    token=load_token(secret_file)
    client=ReadOnlyGraph(token,assets)
    report={'checked_at_utc':datetime.now(timezone.utc).isoformat(),'mode':'authorized_read_only','checks':{},'runtime_transport':'blocked','writes':0,'sends':0,'callback_changes':0,'credentials_in_report':False}
    checks=report['checks']
    result=client.get('token_metadata')
    stop=False
    if result['ok']:
        metadata=result['data'].get('data',{})
        checks['token']={key:metadata[key] for key in ['is_valid','app_id','type','expires_at','data_access_expires_at','scopes'] if key in metadata}
        checks['token']['expected_app_match']=str(metadata.get('app_id',''))==assets['meta_app_id']
        scopes=metadata.get('scopes',[])
        checks['token']['required_scopes_present']=all(scope in scopes for scope in ['whatsapp_business_management','whatsapp_business_messaging'])
        stop=metadata.get('is_valid') is False or not checks['token']['expected_app_match']
    else:
        checks['token']=failed(result)
        stop=result.get('code')==190
    if not stop:
        for label,identifier in [('app',assets['meta_app_id']),('waba',assets['waba_id']),('phone',assets['phone_number_id']),('business',assets['business_portfolio_id'])]:
            result=client.get(label)
            if result['ok']:
                node=result['data'];checks[label]={'status':'verified' if str(node.get('id',''))==identifier else 'id_mismatch','id':str(node.get('id',''))}
                if label=='phone':
                    checks[label]['number_matches_expected']=digits(node.get('display_phone_number'))==digits(assets.get('display_phone_number'))
                    checks[label]['display_phone_number']=node.get('display_phone_number')
                    checks[label]['code_verification_status']=node.get('code_verification_status')
                if label=='app':checks[label]['name']=node.get('name')
            else:checks[label]={'status':'not_verified',**failed(result)}
        checks['phone_belongs_to_waba']=match_list(client.get('waba_phones'),assets['phone_number_id'])
        checks['waba_owned_by_business']=match_list(client.get('business_wabas'),assets['waba_id'])
        result=client.get('subscribed_apps')
        if result['ok']:
            rows=result['data'].get('data',[])
            subscriptions=[row for row in rows if isinstance(row,dict) and str(row.get('whatsapp_business_api_data',{}).get('id',''))==assets['meta_app_id']]
            checks['app_subscription']={'status':'verified' if subscriptions else 'not_found','app_count':len(rows)}
            if subscriptions:checks['app_subscription']['alternate_callback']=callback_summary(subscriptions[0].get('override_callback_uri'))
        else:checks['app_subscription']={'status':'not_verified',**failed(result)}
        if checks['phone'].get('status')=='verified' and checks['phone_belongs_to_waba'].get('status')=='verified':
            result=client.get('webhook_configuration')
            if result['ok']:
                configuration=result['data'].get('webhook_configuration',{})
                checks['callbacks']={'status':'read_only_observed','endpoints':{key:callback_summary(value) for key,value in configuration.items() if key in ['application','whatsapp_business_account','phone_number']}}
            else:checks['callbacks']={'status':'not_verified',**failed(result)}
    report['queries']=client.audit
    report['stopped_early']=stop
    serialized=json.dumps(report,indent=2,ensure_ascii=False)
    if token in serialized:raise RuntimeError('Relatório recusado por segurança.')
    (private/'meta-readonly-validation.json').write_text(serialized+'\n',encoding='utf-8')
    return report

if __name__=='__main__':
    try:
        report=run()
        print(json.dumps(report,indent=2,ensure_ascii=True))
    except Exception as error:
        print(json.dumps({'status':'validation_not_completed','failure_type':type(error).__name__,'secret_output':False}))
        raise SystemExit(1)
