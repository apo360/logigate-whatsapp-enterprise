import json,unittest
from readonly import ReadOnlyGraph,plan
from pathlib import Path
ROOT=Path(__file__).resolve().parents[2]
class Response:
    status=200
    def read(self,n):return json.dumps({'data':{'is_valid':True,'app_id':'123456'}}).encode()
class Connection:
    def __init__(self,response=None):self.requests=[];self.response=response or Response();self.closed=False
    def set_debuglevel(self,value):self.debug=value
    def request(self,method,path,headers):self.requests.append((method,path,headers))
    def getresponse(self):return self.response
    def close(self):self.closed=True
class ReadOnlyBoundaryTest(unittest.TestCase):
    def setUp(self):
        self.assets=json.loads((ROOT/'deploy/meta-review/assets.example.json').read_text(encoding='utf-8'))
        self.assets.update(meta_app_id='123456',business_portfolio_id='234567',waba_id='345678',phone_number_id='456789')
        self.token='fictional-test-token-000000000000'
    def test_requests_are_get_only_and_audit_never_contains_credentials(self):
        connection=Connection();client=ReadOnlyGraph(self.token,self.assets,lambda:connection);client.get('token_metadata')
        self.assertEqual('GET',connection.requests[0][0]);self.assertNotIn(self.token,json.dumps(client.audit));self.assertTrue(connection.closed);self.assertEqual(0,connection.debug)
    def test_messages_registration_templates_and_arbitrary_targets_are_refused(self):
        client=ReadOnlyGraph(self.token,self.assets,lambda:Connection())
        for label in ['messages','register','templates','https://evil.example.test','/456789/messages']:
            with self.assertRaises(ValueError):client.get(label)
        self.assertEqual([],client.audit)
    def test_provider_error_body_is_not_exposed(self):
        class Error(Response):
            status=400
            def read(inner,n):return json.dumps({'error':{'code':190,'error_subcode':463,'message':self.token}}).encode()
        client=ReadOnlyGraph(self.token,self.assets,lambda:Connection(Error()));result=client.get('app');self.assertNotIn(self.token,json.dumps(result));self.assertEqual(190,result['code'])
    def test_redirects_are_not_followed(self):
        response=Response();response.status=302;connection=Connection(response);client=ReadOnlyGraph(self.token,self.assets,lambda:connection)
        self.assertEqual('redirect_refused',client.get('app')['reason']);self.assertEqual(1,len(connection.requests))
    def test_incomplete_or_non_numeric_identifiers_cannot_build_a_plan(self):
        self.assets['phone_number_id']='https://evil.example.test'
        with self.assertRaises(ValueError):plan(self.assets)
if __name__=='__main__':unittest.main()
