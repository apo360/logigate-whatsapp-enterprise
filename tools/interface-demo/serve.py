"""Loopback-only browser bridge to a persistent in-memory test kernel. No real transport."""
import argparse, base64, json, os, secrets, subprocess, threading, sys
from pathlib import Path
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import urlsplit
ROOT=Path(__file__).resolve().parents[2]
ARGS=argparse.ArgumentParser(description='DemonstraÃ§Ã£o isolada; transporte real bloqueado')
ARGS.add_argument('--port',type=int,choices=[8011,8012],default=8011)
PORT=ARGS.parse_args().port
ORIGIN=f'http://127.0.0.1:{PORT}'
COOKIE='wae_meta_review_access' if PORT==8012 else 'wae_demo_access'
PROFILE='meta-review' if PORT==8012 else 'demo'
if PORT==8012 and ROOT.name!='logigate-whatsapp-enterprise':raise SystemExit('A porta de revisÃ£o sÃ³ pode ser usada no checkout dedicado.')
TOKEN=secrets.token_urlsafe(32)
LOCK=threading.Lock()
class Handler(BaseHTTPRequestHandler):
    def log_message(self,*args): pass
    def do_GET(self): self.handle_demo()
    def do_POST(self): self.handle_demo()
    def handle_demo(self):
        if self.command=='POST':
            LOG.write(json.dumps({'host':self.headers.get('Host'),'origin':self.headers.get('Origin'),'fetch_site':self.headers.get('Sec-Fetch-Site'),'demo_cookie_valid':f'{COOKIE}={TOKEN}' in self.headers.get('Cookie','').split('; ')})+'\n');LOG.flush()
        if self.headers.get('Host')!=f'127.0.0.1:{PORT}': self.send_error(403);return
        path=urlsplit(self.path).path
        if path==f'/__demo/{TOKEN}':
            self.send_response(303);self.send_header('Set-Cookie',f'{COOKIE}={TOKEN}; HttpOnly; SameSite=Strict; Path=/');self.send_header('Location','/workspace/channels');self.end_headers();return
        if f'{COOKIE}={TOKEN}' not in self.headers.get('Cookie','').split('; '): self.send_error(403,'Open the temporary demo URL first');return
        if self.command=='POST' and not (self.headers.get('Origin')==f'http://127.0.0.1:{PORT}' or (self.headers.get('Origin') in [None,'null'] and self.headers.get('Sec-Fetch-Site')=='same-origin')): self.send_error(403);return
        size=int(self.headers.get('Content-Length',0))
        if size>262144: self.send_error(413);return
        if path.startswith(('/.','/storage/','/vendor/','/tests/','/tools/','/deploy/')): self.send_error(404);return
        if path.startswith('/build/'):
            target=(ROOT/'public'/path.lstrip('/')).resolve()
            if not target.is_relative_to((ROOT/'public/build').resolve()) or not target.is_file():self.send_error(404);return
            self.send_response(200);self.send_header('Content-Type','text/css' if target.suffix=='.css' else 'application/javascript');self.end_headers();self.wfile.write(target.read_bytes());return
        command={'method':self.command,'path':self.path,'headers':dict(self.headers),'body':self.rfile.read(size).decode('utf-8') if size else ''}
        with LOCK:
            WORKER.stdin.write(json.dumps(command)+'\n');WORKER.stdin.flush();line=WORKER.stdout.readline()
        if not line:self.send_error(503);return
        data=json.loads(line);body=base64.b64decode(data['body']);self.send_response(data['status'])
        for key,values in data['headers'].items():
            if key.lower() not in ['content-length','transfer-encoding','connection','set-cookie','content-encoding']:
                for value in values:self.send_header(key,value)
        self.send_header('Cache-Control','no-store');self.send_header('Content-Length',str(len(body)));self.end_headers();self.wfile.write(body)
server=ThreadingHTTPServer(('127.0.0.1',PORT),Handler)
LOG=(ROOT/'storage/logs/interface-demo-worker.txt').open('w',encoding='utf-8')
WORKER=subprocess.Popen(['php','tools/interface-demo/worker.php'],cwd=ROOT,stdin=subprocess.PIPE,stdout=subprocess.PIPE,stderr=LOG,text=True,encoding='utf-8',env={**os.environ,'APP_ENV':'testing','WAE_DEMO_ORIGIN':ORIGIN,'WAE_DEMO_PROFILE':PROFILE})
ready=WORKER.stdout.readline()
if not ready or not json.loads(ready).get('ready'): server.server_close();WORKER.terminate();raise SystemExit('Isolated fixture failed; see storage/logs/interface-demo-worker.txt')
url=f'http://127.0.0.1:{PORT}/__demo/{TOKEN}'
(ROOT/'storage/logs/interface-demo.json').write_text(json.dumps({'url':url,'host':'127.0.0.1','port':PORT,'pid':os.getpid(),'fixture':'testing SQLite :memory:','real_requests':0,'profile':PROFILE,'cookie':COOKIE,'root':str(ROOT),'transport':'blocked'}),encoding='utf-8')
print('Ambiente '+PROFILE+' pronto: '+url+' (apenas loopback; sem envios reais)',flush=True)
try:server.serve_forever()
finally:server.server_close();WORKER.terminate();WORKER.wait(timeout=10);LOG.close()
