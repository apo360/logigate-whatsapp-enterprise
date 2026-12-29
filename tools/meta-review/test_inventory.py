import json,tempfile,unittest
from unittest.mock import patch
from pathlib import Path
from inventory import validate_input,validate_inventory
from assets import configure
ROOT=Path(__file__).resolve().parents[2]
class InventoryBoundaryTest(unittest.TestCase):
    def baseline(self):return json.loads((ROOT/'deploy/meta-review/assets.example.json').read_text(encoding='utf-8'))
    def test_partial_ids_do_not_enable_any_transport(self):
        inventory=self.baseline();inventory.update(meta_app_id='123456',phase='assets_inventory_only')
        self.assertFalse(validate_inventory(inventory));self.assertFalse(inventory['transport_enabled'])
    def test_complete_ids_remain_unverified_and_blocked(self):
        inventory=self.baseline();inventory.update(meta_app_id='123456',business_portfolio_id='234567',waba_id='345678',phone_number_id='456789',phase='assets_inventory_only')
        self.assertTrue(validate_inventory(inventory));self.assertFalse(inventory['approved_real_send'])
    def test_shared_app_is_recorded_without_registering_callback(self):
        inventory=self.baseline();inventory['app_relationship']='shared_with_erp';validate_inventory(inventory);self.assertIsNone(inventory['callback_url'])
    def test_secrets_are_rejected_before_touching_private_inventory(self):
        path=ROOT/'storage/app/meta-review/assets.json';before=path.read_bytes()
        with self.assertRaises(ValueError):configure({'access_token':'must-not-be-stored'})
        self.assertEqual(before,path.read_bytes())
    def test_non_string_ids_are_refused_to_avoid_loss_of_precision(self):
        with self.assertRaises(ValueError):validate_input({'meta_app_id':123456})
    def test_activation_flags_are_never_accepted(self):
        for field in ['callback_registered','own_credentials_provisioned','transport_enabled','approved_real_send']:
            inventory=self.baseline();inventory[field]=True
            with self.assertRaises(ValueError):validate_inventory(inventory)
    def test_callback_changes_are_refused(self):
        inventory=self.baseline();inventory['callback_url']='https://demo.example.test/webhooks/meta'
        with self.assertRaises(ValueError):validate_inventory(inventory)
    def test_origins_cannot_include_credentials_or_query(self):
        for value in ['http://example.test','https://token@example.test','https://example.test/?token=x','https://example.test/path']:
            with self.assertRaises(ValueError):validate_input({'public_https_origin':value})
    def test_import_changes_only_inventory_and_keeps_real_operations_blocked(self):
        with tempfile.TemporaryDirectory() as directory:
            root=Path(directory);target=root/'storage/app/meta-review/assets.json';target.parent.mkdir(parents=True);target.write_text(json.dumps(self.baseline()),encoding='utf-8')
            with patch('assets.inspect'):
                result=configure({'meta_app_id':'123456','app_relationship':'shared_with_erp'},root)
            stored=json.loads(target.read_text(encoding='utf-8'))
            self.assertEqual('123456',stored['meta_app_id']);self.assertFalse(stored['transport_enabled']);self.assertFalse(stored['callback_registered']);self.assertTrue(result['shared_app_decision_pending']);self.assertEqual(0,result['meta_requests'])
    def test_malformed_url_does_not_echo_a_secret_into_errors(self):
        try:validate_input({'public_https_origin':'https://example.test:do-not-log-this'})
        except ValueError as error:self.assertNotIn('do-not-log-this',str(error))
        else:self.fail('Invalid URL must be refused')
if __name__=='__main__':unittest.main()
