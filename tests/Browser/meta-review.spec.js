import {test, expect} from '@playwright/test';
import fs from 'node:fs';
const origin='http://127.0.0.1:8012';
const demo=()=>JSON.parse(fs.readFileSync('storage/logs/interface-demo.json','utf8'));
test('review profile — watermark, own cookie and no credential disclosure',async({page})=>{
 await page.goto(demo().url);await expect(page.getByText('META TEST · SEM ENVIOS',{exact:true})).toBeVisible();
 const cookies=await page.context().cookies(origin);const access=cookies.find(c=>c.name==='wae_meta_review_access');expect(access?.httpOnly).toBe(true);expect(access?.sameSite).toBe('Strict');expect(cookies.some(c=>c.name==='wae_demo_access')).toBe(false);
 await expect(page.locator('body')).not.toContainText('fictional-meta-token');
});
test('review boundary — anonymous and foreign-origin writes are denied',async({page,request})=>{
 expect((await request.get(origin+'/workspace/channels')).status()).toBe(403);
 await page.goto(demo().url);const response=await page.request.post(origin+'/workspace/accounts',{headers:{Origin:'https://untrusted.example.test'},form:{name:'Must not exist',external_id:'99119911',environment:'test'}});expect(response.status()).toBe(403);
});
test('review secrets — env and inventory are not web resources',async({page})=>{
 await page.goto(demo().url);
 for(const path of ['/.env','/storage/app/meta-review/assets.json','/storage/logs/interface-demo.json']) { const response=await page.request.get(origin+path);expect(response.status()).toBe(404); }
});
test('review origin — browser URLs and updates remain on the separate port',async({page})=>{
 const outside=[];await page.route('**/*',route=>{if(new URL(route.request().url()).origin!==origin){outside.push(route.request().url());return route.abort();}return route.continue();});
 await page.goto(demo().url);await page.getByRole('navigation',{name:'Navegação principal'}).getByRole('link',{name:'Templates M04'}).click();await page.getByRole('button',{name:'Ver actualizacao_pedido'}).click();await expect(page.locator('.message-bubble')).toContainText('o seu pedido');expect(outside).toEqual([]);expect(new URL(page.url()).origin).toBe(origin);
});
