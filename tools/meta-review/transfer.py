"""Build an inert source handover. No server, DNS, ERP or Meta mutations."""
import hashlib
import json
import os
import re
import subprocess
import zipfile
from pathlib import Path, PurePosixPath
from check import ROOT, inspect

TOP_FILES={'artisan','composer.json','composer.lock','package.json','package-lock.json','vite.config.js','postcss.config.js','tailwind.config.js'}
PREFIXES=('app/','bootstrap/','config/','database/migrations/','resources/','routes/','public/')
FORBIDDEN=('.env','credentials','auth.json','id_rsa','id_ed25519')

def eligible(name):
    path=PurePosixPath(name)
    if path.is_absolute() or '..' in path.parts or '\\' in name:return False
    if any(part.startswith('.') and part!='.htaccess' for part in path.parts):return False
    if any(part.lower().startswith(FORBIDDEN) for part in path.parts):return False
    if path.suffix.lower() in {'.sqlite','.sqlite3','.db','.sql','.pem','.key','.p12','.pfx','.zip'}:return False
    if name.startswith(('bootstrap/cache/','public/storage/','public/build/')) or name=='public/hot':return False
    return name in TOP_FILES or name.startswith(PREFIXES)

def checked_bytes(root,name):
    root=Path(root).resolve();path=root/name
    if not path.resolve().is_relative_to(root) or any(p.is_symlink() for p in [path,*path.parents] if p.is_relative_to(root)):
        raise ValueError('Linked file refused.')
    if not path.is_file():raise ValueError('Missing package file.')
    if path.stat().st_size>8*1024*1024:raise ValueError('Oversized package file.')
    data=path.read_bytes()
    if re.search(rb'EAA[A-Za-z0-9]{40,}|-----BEGIN (?:OPENSSH |RSA |EC )?PRIVATE KEY-----',data):raise ValueError('Possible credential refused.')
    return data

def write_archive(root,names,destination,extras):
    entries={}
    for name in sorted(set(names)):
        if eligible(name):entries[name]=checked_bytes(root,name)
    build=Path(root)/'public/build';manifest=build/'manifest.json'
    if not manifest.is_file():raise ValueError('Build required before packaging.')
    parsed=json.loads(manifest.read_text(encoding='utf-8-sig'))
    for item in parsed.values():
        for target in [item.get('file'),*item.get('css',[]),*item.get('assets',[])]:
            if target and not (build/target).resolve().is_relative_to(build.resolve()):raise ValueError('Invalid build reference.')
            if target and not (build/target).is_file():raise ValueError('Missing build asset.')
    for path in sorted(build.rglob('*')):
        if path.is_file():
            if path.suffix.lower() not in {'.json','.js','.css','.map','.png','.jpg','.jpeg','.svg','.webp','.gif','.ico','.woff','.woff2','.ttf','.eot'}:raise ValueError('Unexpected build file.')
            name=path.relative_to(root).as_posix();entries[name]=checked_bytes(root,name)
    for name,data in extras.items():
        p=PurePosixPath(name)
        if p.is_absolute() or '..' in p.parts or name in entries:raise ValueError('Invalid handover entry.')
        entries[name]=data
    checksums={name:hashlib.sha256(data).hexdigest() for name,data in entries.items()}
    entries['handover/checksums.json']=json.dumps(checksums,sort_keys=True,indent=2).encode()+b'\n'
    destination=Path(destination);destination.parent.mkdir(parents=True,exist_ok=True);temporary=destination.with_suffix('.zip.tmp')
    try:
        with zipfile.ZipFile(temporary,'w',compression=zipfile.ZIP_DEFLATED) as archive:
            for name,data in sorted(entries.items()):
                item=zipfile.ZipInfo(name,date_time=(2026,12,29,0,0,0));item.compress_type=zipfile.ZIP_DEFLATED;item.external_attr=0o100644<<16;archive.writestr(item,data)
        os.replace(temporary,destination)
    finally:
        if temporary.exists():temporary.unlink()
    return {'files':len(entries),'bytes':destination.stat().st_size,'sha256':hashlib.sha256(destination.read_bytes()).hexdigest()}

def build():
    inspect()
    names=subprocess.check_output(['git','-C',str(ROOT),'ls-files','-z'],text=True).split('\0')
    changed=subprocess.check_output(['git','-C',str(ROOT),'diff','HEAD','--name-only'],text=True).splitlines()
    if any(eligible(name) for name in changed):raise ValueError('Commit source changes before packaging.')
    head=subprocess.check_output(['git','-C',str(ROOT),'rev-parse','HEAD'],text=True).strip()
    plan={'status':'prepared_not_deployed','domain':'logigate.hongayetu.com','existing_meta_callback':'https://aduaneiro.hongayetu.com/api/webhooks/whatsapp','existing_callback_action':'preserve','source_commit':head,'remote_root':None,'server_stack':None,'current_domain_service':None,'public_ingress_ready':False,'real_webhook_ready':False,'outbound_transport':'blocked','meta_registration':'not_performed','remote_changes':0,'pending':['Restore SSH authentication and inspect target read-only','Identify current domain service and non-conflicting installation directory','Prepare authenticated isolated ingress; never expose interface-demo bridge','Prepare separate receive-only callback for dedicated app without weakening SimulationOnly','Verify dedicated app IDs, credentials and HTTPS before publication']}
    extras={'handover/plan.json':json.dumps(plan,indent=2).encode()+b'\n','handover/staging.env.example':(ROOT/'deploy/meta-review/staging.env.example').read_bytes(),'handover/README.md':(ROOT/'docs/operations/logigate-test-transfer.md').read_bytes()}
    destination=ROOT/'storage/app/meta-review/transfer/enterprise-test-source.zip';artifact=write_archive(ROOT,names,destination,extras)
    receipt={**plan,'artifact':str(destination),**artifact,'excluded':['.env','credentials','databases','storage contents','session cookies','vendor','node_modules','test/demo servers','SSH keys']}
    (destination.parent/'transfer-receipt.json').write_text(json.dumps(receipt,indent=2)+'\n',encoding='utf-8')
    return receipt

if __name__=='__main__':
    try:print(json.dumps(build(),indent=2,ensure_ascii=True))
    except Exception as error:
        print(json.dumps({'status':'package_not_created','failure_type':type(error).__name__}));raise SystemExit(1)
