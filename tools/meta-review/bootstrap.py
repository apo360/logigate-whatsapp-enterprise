"""Provision the private review profile; never replace the application .env."""
import base64, hashlib, json, secrets, subprocess
from pathlib import Path
ROOT=Path(__file__).resolve().parents[2]
EXPECTED_NAME='logigate-whatsapp-enterprise'
BRANCH='codex/interfaces-meta-review'
def provision(root=ROOT):
    root=Path(root).resolve()
    if root.name!=EXPECTED_NAME or root.is_symlink():raise RuntimeError('PreparaÃ§Ã£o recusada fora da worktree dedicada.')
    branch=subprocess.check_output(['git','-C',str(root),'branch','--show-current'],text=True).strip()
    if branch!=BRANCH:raise RuntimeError('Branch de teste inesperada.')
    env=root/'storage/app/meta-review/local.env';db=root/'database/meta-review.sqlite'
    if env.exists():raise RuntimeError('.env jÃ¡ existe; nÃ£o substituir a chave ou configuraÃ§Ã£o de uma instalaÃ§Ã£o.')
    if db.exists() and db.stat().st_size:raise RuntimeError('A base local jÃ¡ contÃ©m schema; nÃ£o substituir.')
    values={
        'APP_NAME':'"Logigate WhatsApp Â· Meta Test"','APP_ENV':'local','APP_DEBUG':'false',
        'APP_KEY':'base64:'+base64.b64encode(secrets.token_bytes(32)).decode(),
        'APP_URL':'http://127.0.0.1:8012','APP_LOCALE':'pt_AO','APP_FALLBACK_LOCALE':'en',
        'APP_MAINTENANCE_DRIVER':'file','BCRYPT_ROUNDS':'12','LOG_CHANNEL':'stack','LOG_STACK':'single','LOG_LEVEL':'info',
        'DB_CONNECTION':'sqlite','DB_DATABASE':'"'+db.as_posix()+'"','DB_URL':'',
        'SESSION_DRIVER':'file','SESSION_LIFETIME':'60','SESSION_ENCRYPT':'true','SESSION_PATH':'/',
        'SESSION_COOKIE':'wae_meta_review_session','SESSION_DOMAIN':'null','SESSION_SECURE_COOKIE':'false',
        'CACHE_STORE':'file','CACHE_PREFIX':'wae_meta_review_','QUEUE_CONNECTION':'null',
        'FILESYSTEM_DISK':'local','MAIL_MAILER':'array','BROADCAST_CONNECTION':'null','OUTBOUND_HTTP_ENABLED':'false',
        'HONGA_AUTH_ENABLED':'false','HONGA_AUTH_ISSUER':'honga-yetu','HONGA_AUTH_URL':'',
        'HONGA_AUTH_CLIENT_ID':'','HONGA_AUTH_CLIENT_SECRET':'',
        'HONGA_AUTH_REDIRECT_URI':'http://127.0.0.1:8012/auth/central/callback','HONGA_WEBHOOK_SECRET':''
    }
    env.parent.mkdir(parents=True,exist_ok=True)
    with env.open('x',encoding='utf-8',newline='\n') as f:f.write('\n'.join(k+'='+v for k,v in values.items())+'\n')
    db.parent.mkdir(parents=True,exist_ok=True);db.touch(exist_ok=True)
    directory=root/'storage/app/meta-review';directory.mkdir(parents=True,exist_ok=True)
    inventory=json.loads((root/'deploy/meta-review/assets.example.json').read_text(encoding='utf-8'))
    with (directory/'assets.json').open('x',encoding='utf-8') as f:json.dump(inventory,f,indent=2)
    result={'environment':'meta-review-isolated','root':str(root),'base_url':values['APP_URL'],
        'database':str(db),'key':'generated locally; never exported','transport':'blocked',
        'central':'disabled; exclusive credentials pending','meta_assets':'unassigned; no real callback registered'}
    (directory/'environment.json').write_text(json.dumps(result,indent=2)+'\n',encoding='utf-8')
    return result
if __name__=='__main__':print(json.dumps(provision(),ensure_ascii=True))
