"""Remove literal test credentials without copying or printing their values."""
from pathlib import Path
import argparse,subprocess,xml.etree.ElementTree as E
p=argparse.ArgumentParser();p.add_argument('--erp',required=True,type=Path);p.add_argument('--confirm-isolated',action='store_true',required=True);a=p.parse_args();root=a.erp.resolve(strict=True)
branch=subprocess.check_output(['git','branch','--show-current'],cwd=root,text=True).strip()
if not branch.startswith('codex/lote-04'):raise SystemExit('Refused outside isolated LOTE 04 branch.')
file=root/'phpunit.xml';tree=E.parse(file);safe={'DB_HOST':'127.0.0.1','DB_PORT':'1','DB_DATABASE':'logigate_testing_unconfigured','DB_USERNAME':'unconfigured','DB_PASSWORD':'','APP_KEY':''}
for el in tree.getroot().iter('env'):
 name=el.get('name','')
 if name in safe:el.set('value',safe[name])
 elif any(x in name for x in ['SECRET','PASSWORD','ACCESS_KEY','API_TOKEN']):el.set('value','')
tree.write(file,encoding='utf-8',xml_declaration=True)
print('Isolated test configuration sanitised; no credential values exported.')
