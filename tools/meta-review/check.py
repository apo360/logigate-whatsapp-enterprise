"""Read-only preflight for the dedicated review environment; no provider/API requests."""
import base64, hashlib, json, sqlite3, subprocess, sys
from pathlib import Path
from inventory import validate_inventory
ROOT=Path(__file__).resolve().parents[2]

def inspect(root=ROOT):
    root=Path(root).resolve()
    if root.name!='logigate-whatsapp-enterprise':raise RuntimeError('DirectÃ³rio de revisÃ£o inesperado.')
    branch=subprocess.check_output(['git','-C',str(root),'branch','--show-current'],text=True).strip()
    if branch!='codex/interfaces-meta-review':raise RuntimeError('Branch de revisÃ£o inesperada.')
    values={}
    for line in (root/'storage/app/meta-review/local.env').read_text(encoding='utf-8').splitlines():
        if '=' in line and not line.startswith('#'):
            k,v=line.split('=',1);values[k]=v.strip('"')
    required={'APP_ENV':'local','APP_DEBUG':'false','APP_URL':'http://127.0.0.1:8012','DB_CONNECTION':'sqlite','OUTBOUND_HTTP_ENABLED':'false','QUEUE_CONNECTION':'null','MAIL_MAILER':'array','BROADCAST_CONNECTION':'null','HONGA_AUTH_ENABLED':'false','SESSION_COOKIE':'wae_meta_review_session','CACHE_PREFIX':'wae_meta_review_'}
    for key,value in required.items():
        if values.get(key)!=value:raise RuntimeError('ConfiguraÃ§Ã£o isolada invÃ¡lida: '+key)
    if not values.get('APP_KEY','').startswith('base64:') or len(base64.b64decode(values['APP_KEY'][7:],validate=True))!=32:raise RuntimeError('Chave exclusiva invÃ¡lida.')
    db=(root/'database/meta-review.sqlite').resolve()
    if Path(values.get('DB_DATABASE','')).resolve()!=db or values.get('DB_URL'):raise RuntimeError('Base fora do ambiente dedicado.')
    for key in ['HONGA_AUTH_CLIENT_ID','HONGA_AUTH_CLIENT_SECRET','HONGA_WEBHOOK_SECRET']:
        if values.get(key):raise RuntimeError('NÃ£o sÃ£o esperadas credenciais nesta fase: '+key)
    inventory=json.loads((root/'storage/app/meta-review/assets.json').read_text(encoding='utf-8'))
    identifiers_complete=validate_inventory(inventory)
    connection=sqlite3.connect(db.as_uri()+'?mode=ro',uri=True)
    tables=[r[0] for r in connection.execute("select name from sqlite_master where type='table' and name not like 'sqlite_%'")]
    if len(tables)!=67:raise RuntimeError('Schema de revisão incompleto; não executar migrations sobre a base de desenvolvimento.')
    rows=sum(connection.execute('select count(*) from "'+t+'"').fetchone()[0] for t in tables if t!='migrations')
    if rows:raise RuntimeError('A base persistente deve permanecer sem dados operacionais nesta fase.')
    if connection.execute('pragma foreign_key_check').fetchall():raise RuntimeError('Integridade de schema invÃ¡lida.')
    connection.close()
    return {'environment':'meta-review-isolated','root':str(root),'base_url':required['APP_URL'],'status':'ready_for_local_rehearsal','real_submission_ready':False,'transport':'blocked','meta_assets':'supplied_unverified' if any(inventory.get(key) is not None for key in ['meta_app_id','waba_id','phone_number_id']) else 'not assigned','identifiers_complete':identifiers_complete,'app_relationship':inventory.get('app_relationship','unknown'),'callback_registered':False,'persistent_tables':len(tables),'persistent_operational_rows':rows,'sqlite_sha256':hashlib.sha256(db.read_bytes()).hexdigest(),'credentials':'exclusive key present; central/Meta credentials absent','pending':['Own Meta test assets and exclusive credentials','Own HTTPS destination/callback, not the ERP callback','Separate authorization and homologation before any real operation']}

if __name__=='__main__':
    try:print(json.dumps(inspect(),ensure_ascii=True,indent=2))
    except Exception as error:print('PreparaÃ§Ã£o incompleta: '+str(error),file=sys.stderr);raise SystemExit(1)
