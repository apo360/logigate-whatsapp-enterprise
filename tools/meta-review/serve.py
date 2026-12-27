"""Run the isolated reviewer after a strict local preflight."""
import subprocess,sys
from check import ROOT,inspect

inspect()
raise SystemExit(subprocess.call([sys.executable,str(ROOT/'tools/interface-demo/serve.py'),'--port','8012'],cwd=ROOT))
