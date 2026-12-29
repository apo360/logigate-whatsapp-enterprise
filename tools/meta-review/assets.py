"""Import user-supplied non-secret IDs into private inventory, without contacting Meta."""
import argparse,json,os,tempfile
from pathlib import Path
from check import ROOT,inspect
from inventory import validate_input,validate_inventory

def configure(data,root=ROOT):
    validate_input(data)
    inspect(root)
    target=(Path(root)/'storage/app/meta-review/assets.json').resolve()
    if not target.is_relative_to(Path(root).resolve()):raise ValueError('Inventário fora da worktree dedicada.')
    current=json.loads(target.read_text(encoding='utf-8'))
    current.update(data);current['phase']='assets_inventory_only';current['source']='user_supplied_unverified'
    complete=validate_inventory(current)
    fd,name=tempfile.mkstemp(dir=target.parent,prefix='assets-',suffix='.json')
    try:
        with os.fdopen(fd,'w',encoding='utf-8',newline='\n') as output:json.dump(current,output,indent=2,ensure_ascii=False);output.write('\n')
        os.replace(name,target)
    finally:
        if os.path.exists(name):os.unlink(name)
    return {'status':'inventory_saved_unverified','identifiers_complete':complete,'transport':'blocked','callback_registered':False,'meta_requests':0,'shared_app_decision_pending':current.get('app_relationship','unknown')!='separate'}

if __name__=='__main__':
    args=argparse.ArgumentParser(description='Recolha offline de IDs Meta; nunca enviar segredos neste ficheiro.')
    args.add_argument('--input',required=True,type=Path)
    try:
        file=args.parse_args().input
        if file.stat().st_size>16384:raise ValueError('Ficheiro de entrada demasiado grande.')
        print(json.dumps(configure(json.loads(file.read_text(encoding='utf-8'))),indent=2))
    except Exception as error:raise SystemExit('Recolha recusada: '+str(error))
