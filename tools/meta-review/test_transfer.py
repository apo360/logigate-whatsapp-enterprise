import hashlib,json,tempfile,unittest,zipfile
from pathlib import Path
from transfer import eligible,checked_bytes,write_archive

class TransferBoundaryTest(unittest.TestCase):
    def test_private_files_and_demo_are_excluded(self):
        for name in ['.env','storage/app/meta-review/credentials.env','database/development.sqlite','vendor/autoload.php','node_modules/pkg.js','tests/fixture.php','tools/interface-demo/serve.py','bootstrap/cache/config.php','public/storage/token.txt','public/hot','app/../.env','/app/file.php','app\\file.php','app/credentials.env','app/.secret','public/upload.sqlite','app/sample.pem']:
            self.assertFalse(eligible(name),name)
        for name in ['app/Support/SimulationOnly.php','public/index.php','public/.htaccess','composer.lock','database/migrations/example.php']:
            self.assertTrue(eligible(name),name)
    def test_archive_contains_only_selected_source_and_build(self):
        with tempfile.TemporaryDirectory() as temporary:
            root=Path(temporary);(root/'app').mkdir();(root/'app/test.php').write_text('<?php // fixture')
            (root/'public/build').mkdir(parents=True);(root/'public/build/manifest.json').write_text('{"app":{"file":"app.css"}}');(root/'public/build/app.css').write_text('body{}');(root/'.env').write_text('SECRET=fictional');output=root/'private/source.zip'
            result=write_archive(root,['app/test.php','.env','storage/not-present'],output,{'handover/plan.json':b'{}'})
            with zipfile.ZipFile(output) as archive:
                self.assertNotIn('.env',archive.namelist());self.assertIn('public/build/app.css',archive.namelist());sums=json.loads(archive.read('handover/checksums.json'))
                for name,digest in sums.items():self.assertEqual(digest,hashlib.sha256(archive.read(name)).hexdigest())
            self.assertEqual(result['sha256'],hashlib.sha256(output.read_bytes()).hexdigest())
    def test_private_key_material_is_refused(self):
        with tempfile.TemporaryDirectory() as temporary:
            root=Path(temporary);(root/'file.php').write_text('-----BEGIN OPENSSH PRIVATE KEY-----')
            with self.assertRaises(ValueError):checked_bytes(root,'file.php')
    def test_missing_build_reference_is_refused(self):
        with tempfile.TemporaryDirectory() as temporary:
            root=Path(temporary);(root/'public/build').mkdir(parents=True);(root/'public/build/manifest.json').write_text('{"app":{"file":"missing.css"}}')
            with self.assertRaises(ValueError):write_archive(root,[],root/'result.zip',{})
if __name__=='__main__':unittest.main()
