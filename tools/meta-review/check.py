"""Read-only preflight for the dedicated review environment; no provider/API requests."""
import base64, hashlib, json, sqlite3, subprocess, sys
from pathlib import Path
ROOT=Path(__file__).resolve().parents[2]

def inspect(root=ROOT):
    root=Path(root).resolve()
    if root.name!='logigate-whatsapp-meta-test':raise RuntimeError('Directório de revisão inesperado.')
    branch=subprocess.check_output(['git','-C',str(root),'branch','--show-current'],text=True).strip()
    if branch!='codex/meta-review-environment':raise RuntimeError('Branch de revisão inesperada.')
    values={}
    for line in (root/'.env').read_text(encoding='utf-8').splitlines():
        if '=' in line and not line.startswith('#'):
            k,v=line.split('=',1);values[k]=v.strip('"')
    required={'APP_ENV':'local','APP_DEBUG':'false','APP_URL':'http://127.0.0.1:8012','DB_CONNECTION':'sqlite','OUTBOUND_HTTP_ENABLED':'false','QUEUE_CONNECTION':'null','MAIL_MAILER':'array','BROADCAST_CONNECTION':'null','HONGA_AUTH_ENABLED':'false','SESSION_COOKIE':'wae_meta_review_session','CACHE_PREFIX':'wae_meta_review_'}
    for key,value in required.items():
        if values.get(key)!=value:raise RuntimeError('Configuração isolada inválida: '+key)
    if not values.get('APP_KEY','').startswith('base64:') or len(base64.b64decode(values['APP_KEY'][7:],validate=True))!=32:raise RuntimeError('Chave exclusiva inválida.')
    db=(root/'database/development.sqlite').resolve()
    if Path(values.get('DB_DATABASE','')).resolve()!=db or values.get('DB_URL'):raise RuntimeError('Base fora do ambiente dedicado.')
    for key in ['HONGA_AUTH_CLIENT_ID','HONGA_AUTH_CLIENT_SECRET','HONGA_WEBHOOK_SECRET']:
        if values.get(key):raise RuntimeError('Não são esperadas credenciais nesta fase: '+key)
    inventory=json.loads((root/'storage/app/meta-review/assets.json').read_text(encoding='utf-8'))
    for key in ['meta_app_id','business_portfolio_id','waba_id','phone_number_id','authorized_test_recipient','public_https_origin','callback_url']:
        if inventory.get(key) is not None:raise RuntimeError('Activo real não autorizado nesta preparação: '+key)
    for key in ['callback_registered','own_credentials_provisioned','transport_enabled','approved_real_send']:
        if inventory.get(key) is not False:raise RuntimeError('Activação inesperada: '+key)
    connection=sqlite3.connect(db.as_uri()+'?mode=ro',uri=True)
    tables=[r[0] for r in connection.execute("select name from sqlite_master where type='table' and name not like 'sqlite_%'")]
    if len(tables)!=67:raise RuntimeError('Schema incompleto; usar apenas tools/migrate-local.php neste ambiente.')
    rows=sum(connection.execute('select count(*) from "'+t+'"').fetchone()[0] for t in tables if t!='migrations')
    if rows:raise RuntimeError('A base persistente deve permanecer sem dados operacionais nesta fase.')
    if connection.execute('pragma foreign_key_check').fetchall():raise RuntimeError('Integridade de schema inválida.')
    connection.close()
    return {'environment':'meta-review-isolated','root':str(root),'base_url':required['APP_URL'],'status':'ready_for_local_rehearsal','real_submission_ready':False,'transport':'blocked','meta_assets':'not assigned','callback_registered':False,'persistent_tables':len(tables),'persistent_operational_rows':rows,'sqlite_sha256':hashlib.sha256(db.read_bytes()).hexdigest(),'credentials':'exclusive key present; central/Meta credentials absent','pending':['Own Meta test assets and exclusive credentials','Own HTTPS destination/callback, not the ERP callback','Separate authorization and homologation before any real operation']}

if __name__=='__main__':
    try:print(json.dumps(inspect(),ensure_ascii=True,indent=2))
    except Exception as error:print('Preparação incompleta: '+str(error),file=sys.stderr);raise SystemExit(1)
