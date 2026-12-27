"""Two PHP applications, isolated in-memory DBs; all HTTP is exchanged through pipes.
No listening port, real HTTP client, production env, persistent fixture or OTP log.
"""
from pathlib import Path
import argparse,json,os,subprocess,sys
from urllib.parse import urlparse
ROOT=Path(__file__).resolve().parents[2]
class Worker:
 def __init__(self,script,env,router):
  self.router=router
  self.p=subprocess.Popen(['php',str(script)],cwd=script.parent,stdin=subprocess.PIPE,stdout=subprocess.PIPE,stderr=subprocess.PIPE,text=True,encoding='utf-8',env=env)
  try:self.ready=self.read()
  except Exception:self.p.kill();self.p.wait(timeout=5);raise
  if self.ready.get('kind')!='ready':
   self.close();raise RuntimeError('Isolated worker failed to boot: '+str(self.ready))
 def read(self):
  line=self.p.stdout.readline()
  while line and not line.strip():line=self.p.stdout.readline()
  if not line:raise RuntimeError('Isolated worker stopped unexpectedly (exit '+str(self.p.poll())+')')
  return json.loads(line)
 def send(self,c):
  self.p.stdin.write(json.dumps(c)+'\n');self.p.stdin.flush()
  while True:
   r=self.read()
   if r['kind']=='http':
    answer=self.router(r);self.p.stdin.write(json.dumps(answer)+'\n');self.p.stdin.flush()
   elif r['kind']=='result':return r.get('data',r)
   else:raise RuntimeError('Isolated command failed: '+str(r))
 def close(self):
  if self.p.poll() is None:
   try:self.send({'op':'stop'});self.p.wait(timeout=5)
   except Exception:self.p.kill();self.p.wait(timeout=5)
class Pair:
 def __init__(self,erp,vendor):
  self.api_requests=[];self.meta_posts=0;self.material_calls=0;self.last_code=None;self.fail_api_once=False;self.fail_meta=False
  env={k:v for k,v in os.environ.items() if not k.startswith(('DB_','AWS_','APP_','CENTRAL_','HONGA_','MAIL_'))}
  env['WAE_VENDOR_AUTOLOAD']=str(vendor)
  self.enterprise=Worker(ROOT/'tools/lote-04/enterprise-worker.php',env,self.route)
  try:self.erp=Worker(erp/'tests/Enterprise/wire-worker.php',env,self.route)
  except Exception:self.enterprise.close();raise
  try:self.created=self.erp.send({'op':'create',**{k:self.enterprise.ready[k] for k in ['integration_id','api_token','shared_secret']}})
  except Exception:self.close();raise
 def route(self,r):
  u=urlparse(r['url']);command={'op':'http',**{k:r[k] for k in ['url','method','headers','body']}}
  if u.hostname=='enterprise.example.test':
   self.api_requests.append((r['headers'],r['body']))
   if self.fail_api_once:self.fail_api_once=False;return {'status':503,'body':{'error':'fictional_outage'}}
   return self.enterprise.send(command)
  if u.hostname=='erp.example.test':
   reply=self.erp.send(command)
   if u.path.endswith('/material'):
    self.material_calls+=1
    if reply['status']==200:self.last_code=reply['body'].get('code')
   return reply
  if u.hostname=='graph.facebook.com' and u.path.endswith('/messages'):
   self.meta_posts+=1;data=json.loads(r['body'])
   assert data['template']['components'][0]['parameters'][0]['text']==self.last_code
   assert data['template']['components'][1]['parameters'][0]['text']==self.last_code
   return {'status':503,'body':{}} if self.fail_meta else {'status':200,'body':{'messages':[{'id':'wamid.WireFixture001'}]}}
  raise RuntimeError('Unexpected destination in intercepted HTTP')
 def close(self):self.enterprise.close();self.erp.close()
def main():
 parser=argparse.ArgumentParser();parser.add_argument('--erp',required=True,type=Path);parser.add_argument('--erp-vendor',required=True,type=Path);args=parser.parse_args();results=[]
 p=Pair(args.erp,args.erp_vendor)
 try:
  p.fail_api_once=True;s=p.erp.send({'op':'job'});assert s['state']=='unknown' and s['credential_unchanged'] and p.meta_posts==0
  p.erp.send({'op':'job'});assert len(p.api_requests)==2 and p.api_requests[0]==p.api_requests[1]
  p.enterprise.send({'op':'receipt','status':'delivered'});p.enterprise.send({'op':'dispatch'});p.enterprise.send({'op':'dispatch'})
  assert p.meta_posts==1 and p.material_calls==1
  p.enterprise.send({'op':'callbacks'});s=p.erp.send({'op':'state'});assert s['state']=='accepted' and s['delivery_state']=='delivered' and s['credential_unchanged'] and not s['otp_in_database']
  assert not p.enterprise.send({'op':'state','code':p.last_code})['otp_in_database']
  p.enterprise.send({'op':'pause'});new=p.erp.send({'op':'new_legacy'});assert new['owner']=='legacy'
  p.erp.send({'op':'job','notification_id':p.created['notification_id']});p.enterprise.send({'op':'dispatch'});assert p.meta_posts==1
  p.enterprise.send({'op':'receipt','status':'read'});p.enterprise.send({'op':'callbacks'});assert p.erp.send({'op':'state'})['version']>=5
  results.append({'scenario':'outage_same_key_early_receipt_rollback_old_callbacks','passed':True,'meta_http':'intercepted once','persistent_otp':False})
 finally:p.close()
 p=Pair(args.erp,args.erp_vendor)
 try:
  p.erp.send({'op':'job'});assert p.erp.send({'op':'consume'})['consumed'];p.enterprise.send({'op':'dispatch'});p.enterprise.send({'op':'callbacks'});assert p.meta_posts==0
  assert p.enterprise.send({'op':'state'})['state']=='rejected'
  results.append({'scenario':'otp_consumed_in_erp_before_material_pull','passed':True,'meta_http':'none'})
 finally:p.close()
 p=Pair(args.erp,args.erp_vendor)
 try:
  p.fail_meta=True;p.erp.send({'op':'job'});p.enterprise.send({'op':'dispatch'});p.enterprise.send({'op':'dispatch'});p.enterprise.send({'op':'callbacks'});s=p.erp.send({'op':'retry'})
  assert p.meta_posts==1 and p.material_calls==1 and s['state']=='unknown' and s['attempt']==1 and s['credential_unchanged']
  results.append({'scenario':'provider_unknown_never_retried_or_fallen_back','passed':True,'meta_http':'intercepted once'})
 finally:p.close()
 print(json.dumps({'scenarios':results,'actual_network_requests':0,'test_databases':'SQLite :memory: in each PHP process','processes_stopped':True},indent=2))
if __name__=='__main__':main()
