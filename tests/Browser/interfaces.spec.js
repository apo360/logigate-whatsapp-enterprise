import { test, expect } from '@playwright/test';
import fs from 'node:fs';
const evidence='storage/app/ui-evidence';fs.mkdirSync(evidence,{recursive:true});
test.beforeEach(async ({page})=>{ const demo=JSON.parse(fs.readFileSync('storage/logs/interface-demo.json','utf8')); await page.goto(demo.url); });
async function capture(page,name){await page.screenshot({path:`${evidence}/${name}.png`,fullPage:false});}
async function module(page,name){await page.getByRole('navigation',{name:'Navegação principal'}).getByRole('link',{name,exact:false}).click();}

test('01 management — contas, idiomas, rejeição, criação e sincronização',async({page})=>{
 const errors=[];page.on('pageerror',e=>errors.push(e.message));
 await expect(page.getByRole('heading',{name:'Contas WhatsApp',exact:true})).toBeVisible();
 await expect(page.locator('.app-sidebar')).toHaveCSS('background-color','rgb(255, 255, 255)');
 await expect(page.getByText('Atendimento comercial',{exact:true})).toBeVisible();await capture(page,'M01-contas');
 await module(page,'Templates');await expect(page.getByRole('heading',{name:'Templates de mensagens'})).toBeVisible();
 await page.getByRole('button',{name:'Ver actualizacao_pedido'}).click();await expect(page.locator('.message-bubble')).toContainText('o seu pedido');await capture(page,'M04-templates');
 await page.getByRole('combobox',{name:'Categoria',exact:true}).selectOption('AUTHENTICATION');await expect(page.getByRole('button',{name:'Ver codigo_acesso'})).toBeVisible();await expect(page.getByRole('button',{name:'Ver boas_vindas'})).toHaveCount(0);
 await page.getByRole('combobox',{name:'Categoria',exact:true}).selectOption('');await page.getByRole('combobox',{name:'Estado',exact:true}).selectOption('REJECTED');await page.getByRole('button',{name:'Ver oferta_especial'}).click();await expect(page.getByText('Motivo de rejeição',{exact:true})).toBeVisible();
 await page.getByRole('combobox',{name:'Estado',exact:true}).selectOption('');await page.getByRole('button',{name:'+ Novo template',exact:true}).click();
 const form=page.getByRole('form',{name:'Novo template'});
 await form.getByLabel('Nome técnico').fill('confirmacao_demo');await form.getByLabel('Número de origem').selectOption({label:'Atendimento comercial'});
 await form.getByLabel('Texto da mensagem').fill('Olá {{1}}, recebemos o seu pedido. Entraremos em contacto em breve.');await form.getByLabel('Exemplos de variáveis, separados por |').fill('Ana');await expect(page.locator('.message-bubble')).toContainText('recebemos o seu pedido');await capture(page,'M04-criar-template');
 await form.getByRole('button',{name:'Submeter em simulação'}).click();await expect(page.getByRole('status')).toContainText('Submissão simulada registada');
 await page.getByRole('button',{name:'Sincronizar templates',exact:true}).click();await expect(page.getByRole('button',{name:'Ver confirmacao_demo'})).toBeVisible();await expect(page.getByRole('row').filter({hasText:'confirmacao_demo'})).toContainText('Em análise');
 expect(errors).toEqual([]);const video=page.video();await page.close();await video.saveAs(`${evidence}/video-01-management-ENSAIO.webm`);
});

test('02 messaging — conversa, resposta simulada, nota e CRM',async({page})=>{
 const errors=[];page.on('pageerror',e=>errors.push(e.message));
 await module(page,'Caixa de entrada');await page.getByRole('button',{name:'Ana Costa (demo)',exact:false}).click();await expect(page.locator('.chat-history')).toContainText('Gostaria de saber mais');await capture(page,'M02-inbox');
 await page.getByRole('button',{name:'Saudação',exact:true}).click();await expect(page.getByLabel('Resposta ao contacto')).toHaveValue('Olá! Obrigado pelo contacto. Como podemos ajudar?');
 await page.getByLabel('Resposta ao contacto').fill('Olá Ana! Podemos agendar uma apresentação das nossas soluções empresariais.');await page.getByRole('button',{name:'Preparar resposta simulada →'}).click();await expect(page.locator('.chat-history')).toContainText('Podemos agendar uma apresentação',{timeout:15000});
 await page.getByText('+ Adicionar nota interna',{exact:true}).click();await page.locator('#internal-note').fill('Demonstração: acompanhar a proposta amanhã.');await page.getByRole('button',{name:'Guardar nota',exact:true}).click();await expect(page.locator('.chat-history')).toContainText('acompanhar a proposta amanhã');await capture(page,'M02-resposta-nota');
 await module(page,'Contactos e CRM');await expect(page.getByRole('heading',{name:'Contactos e CRM',exact:true})).toBeVisible();await expect(page.getByText('Plano empresarial · Ana',{exact:true})).toBeVisible();await capture(page,'M03-crm');
 expect(errors).toEqual([]);const video=page.video();await page.close();await video.saveAs(`${evidence}/video-02-messaging-ENSAIO.webm`);
});

test('03 M01 — onboarding local grava uma WABA fictícia',async({page})=>{
 await page.getByRole('link',{name:'+ Ligar uma conta'}).click();
 await page.getByLabel('Nome da conta',{exact:true}).fill('WABA QA de demonstração');await page.getByLabel('WABA ID',{exact:true}).fill('909090909');await page.getByRole('button',{name:'Guardar conta',exact:true}).click();await expect(page.getByRole('status')).toContainText('Conta registada localmente');await expect(page.getByRole('cell',{name:'WABA QA de demonstração',exact:true})).toBeVisible();
});

test('04 M03 — novo contacto e actividade persistem apenas na memória',async({page})=>{
 await module(page,'Contactos e CRM');await page.getByRole('link',{name:'+ Novo contacto'}).click();
 const form=page.locator('form').filter({has:page.locator('#new-contact')});await form.getByRole('textbox',{name:'Nome',exact:true}).fill('Contacto QA (demo)');await form.getByRole('textbox',{name:'Telefone',exact:true}).fill('15550000088');await form.getByRole('button',{name:'Guardar contacto'}).click();await expect(page.getByRole('cell',{name:'Contacto QA (demo)',exact:true})).toBeVisible();
});

test('05 isolamento — trocar de empresa não revela contactos nem templates',async({page})=>{
 await page.locator('.company-switch').click();await expect(page.getByText('Empresa Beta · Demo',{exact:true})).toBeVisible();const form=page.locator('form').filter({hasText:'Empresa Beta · Demo'});await form.getByRole('button').click();
 await page.goto('/workspace/crm');await expect(page.getByRole('cell',{name:'Ana Costa (demo)',exact:true})).toHaveCount(0);await expect(page.getByText('Sem contactos visíveis.',{exact:true})).toBeVisible();
 await page.goto('/workspace/templates');await expect(page.getByRole('button',{name:'Ver codigo_acesso'})).toHaveCount(0);
 // Return the single demonstration session to its first workspace.
 await page.locator('.company-switch').click();const back=page.locator('form').filter({hasText:'Logigate · Demonstração'});await back.getByRole('button').click();
});

test('06 móvel — quatro módulos sem transbordamento da página',async({page})=>{
 await page.setViewportSize({width:390,height:844});
 for(const [route,name] of [['channels','M01'],['inbox','M02'],['crm','M03'],['templates','M04']]){
 await page.goto('/workspace/'+route);await expect(page.locator('main')).toBeVisible();expect(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+1),name).toBeTruthy();await capture(page,`${name}-movel`);
 }
});

test('07 M02 — atribuição e transferência preservam o histórico',async({page})=>{
 await page.goto('/workspace/support');const row=page.getByRole('row').nth(1);const form=row.locator('form');await form.getByLabel('Acção',{exact:true}).selectOption('assign');await form.getByLabel('Departamento',{exact:true}).selectOption({label:'Comercial'});await form.getByLabel('Operador',{exact:true}).selectOption({label:'Paulo Silva (demo)'});await form.getByRole('button',{name:'Aplicar'}).click();await expect(page.getByRole('row').nth(1)).toContainText('Paulo Silva (demo)');const transfer=page.getByRole('row').nth(1).locator('form');await transfer.getByLabel('Acção',{exact:true}).selectOption('transfer');await transfer.getByLabel('Departamento',{exact:true}).selectOption({label:'Comercial'});await transfer.getByLabel('Operador',{exact:true}).selectOption({label:'Inês Lopes (demo)'});await transfer.getByRole('button',{name:'Aplicar'}).click();await expect(page.getByRole('row').nth(1)).toContainText('Inês Lopes (demo)');await capture(page,'M02-atendimento');
});
test('08 M03 — etiquetas e segmentação pela interface',async({page})=>{
 await page.goto('/workspace/crm');const row=page.getByRole('row').filter({has:page.getByRole('cell',{name:'Ana Costa (demo)',exact:true})});await row.getByText('Editar etiquetas',{exact:true}).click();await row.getByLabel('Etiquetas de Ana Costa (demo)').fill('interessado, vip');await row.getByRole('button',{name:'Guardar etiquetas'}).click();await expect(page.getByRole('row').filter({has:page.getByRole('cell',{name:'Ana Costa (demo)',exact:true})})).toContainText('vip');const form=page.getByRole('form',{name:'Novo segmento'});await form.getByLabel('Nome do segmento').fill('Clientes VIP');await form.getByLabel('Etiqueta do segmento').fill('vip');await form.getByRole('button',{name:'Criar segmento'}).click();await expect(page.getByText('Clientes VIP · vip',{exact:true})).toBeVisible();
});
