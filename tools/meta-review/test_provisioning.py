import hashlib, importlib.util, unittest
from pathlib import Path
ROOT=Path(__file__).resolve().parents[2]
spec=importlib.util.spec_from_file_location('review_bootstrap',ROOT/'tools/meta-review/bootstrap.py')
bootstrap=importlib.util.module_from_spec(spec);spec.loader.exec_module(bootstrap)
class ProvisioningBoundaryTest(unittest.TestCase):
    def test_existing_environment_is_refused_without_rotating_key(self):
        before=hashlib.sha256((ROOT/'storage/app/meta-review/local.env').read_bytes()).hexdigest()
        with self.assertRaisesRegex(RuntimeError,'env jÃ¡ existe'):bootstrap.provision(ROOT)
        self.assertEqual(before,hashlib.sha256((ROOT/'storage/app/meta-review/local.env').read_bytes()).hexdigest())
    def test_other_application_cannot_be_provisioned(self):
        with self.assertRaisesRegex(RuntimeError,'worktree dedicada'):bootstrap.provision(ROOT.parent/'logigate')
if __name__=='__main__':unittest.main()
