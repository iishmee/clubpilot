import fs from 'node:fs/promises';
import path from 'node:path';
import assert from 'node:assert/strict';
import {createRequire} from 'node:module';
const require=createRequire(import.meta.url);
const {chromium}=require(process.env.PLAYWRIGHT_MODULE_PATH||'/private/tmp/clubpilot-visual-tools/node_modules/playwright');
const root=process.env.CLUBPILOT_VISUAL_DIR||(await fs.readFile('/private/tmp/clubpilot-visual-current.path','utf8')).trim();
const settings=JSON.parse(await fs.readFile(path.join(root,'settings.json'),'utf8'));
const base=process.env.ACCEPTANCE_BASE_URL||'http://127.0.0.1:8770';
const output=path.join(root,'artifacts','navigation');await fs.mkdir(output,{recursive:true});
const browser=await chromium.launch({executablePath:process.env.CHROME_EXECUTABLE || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
const checks=[];
try{
 for(const role of ['admin','organizer','officer','treasurer','member','volunteer']){
  const context=await browser.newContext({viewport:{width:1440,height:900}});const page=await context.newPage();await page.goto(base+'/login');
  await page.getByRole('button',{name:/sign in/i}).click();assert.equal(await page.locator('#email').evaluate(e=>e.validity.valueMissing),true);checks.push({role,test:'native-required-login-validation',pass:true});
  await page.locator('#email').fill(`${role}@clubpilot.example.test`);await page.locator('#password').fill(settings.CLUBPILOT_DEMO_PASSWORD);
  await page.locator('#toggle-password').click();assert.equal(await page.locator('#password').getAttribute('type'),'text');await page.locator('#toggle-password').click();assert.equal(await page.locator('#password').getAttribute('type'),'password');checks.push({role,test:'password-visibility-toggle',pass:true});
  await Promise.all([page.waitForURL('**/dashboard'),page.getByRole('button',{name:/sign in/i}).click()]);checks.push({role,test:'login',pass:true});
  for(const [viewport,width,height] of [['desktop',1440,900],['tablet',768,1024],['mobile',390,844]]){
   await page.setViewportSize({width,height});await page.goto(base+'/dashboard');if(width<992)await page.getByRole('button',{name:'Toggle navigation'}).click();
   const navigation=page.getByRole('navigation',{name:'Main',exact:true});
   for(const [label,allowed] of [['Club positions',role==='admin'],['Event proposals',['admin','organizer'].includes(role)],['Proposal review',role==='admin'],['Reservation review',role==='admin'],['My tasks',!['admin','organizer'].includes(role)],['My shifts',!['admin','organizer'].includes(role)],['Budgets',['admin','organizer'].includes(role)],['Expense claims',['admin','organizer','treasurer'].includes(role)],['Analytics',['admin','organizer','officer','treasurer'].includes(role)],['Improvement actions',['admin','organizer'].includes(role)]]){
    assert.equal(await navigation.locator('a').filter({hasText:new RegExp(`^\\s*${label}\\s*$`)}).count(),allowed?1:0,`${role}: ${label}`);
   }
   checks.push({role,viewport,test:'preserved-role-specific-menu-visibility',pass:true});
   await navigation.locator('summary').filter({hasText:'Clubs'}).click();
   await navigation.getByRole('link',{name:'Club directory',exact:true}).click();await page.waitForURL('**/clubs');
   if(width<992)await page.getByRole('button',{name:'Toggle navigation'}).click();
   assert.equal(await navigation.locator('[aria-current="page"]').innerText(),'Club directory');
   assert.equal(await navigation.locator('.cp-nav-group.active[open] summary').innerText(),'Clubs');
   await navigation.locator('summary').filter({hasText:'Communication'}).click();
   assert.equal(await navigation.getByRole('link',{name:'Club directory',exact:true}).isVisible(),false);
   const categoryBadge=navigation.locator('summary').filter({hasText:'Communication'}).locator('.badge');
   const notificationBadge=navigation.locator('a').filter({hasText:'Notifications'}).locator('.badge');
   assert.equal(await categoryBadge.count(),await notificationBadge.count());
   if(await categoryBadge.count())assert.equal(await notificationBadge.textContent(),await categoryBadge.textContent());
   checks.push({role,viewport,test:'active-page-accordion-and-notification-count',pass:true});
   if(width===1440){
    await page.setViewportSize({width,height:600});
    await navigation.locator('summary').filter({hasText:'Clubs'}).click();
    assert(await navigation.evaluate(e=>e.scrollHeight>e.clientHeight));
    const before=await page.evaluate(()=>scrollY);await navigation.evaluate(e=>{e.scrollTop=e.scrollHeight;});assert.equal(await page.evaluate(()=>scrollY),before);
    checks.push({role,viewport,test:'independent-sidebar-scroll',pass:true});await page.setViewportSize({width,height});
    await page.getByRole('button',{name:'Toggle navigation'}).click();assert.equal(await page.locator('#cp-sidebar').evaluate(e=>Math.round(e.getBoundingClientRect().width)),76);
    await navigation.locator('summary').filter({hasText:'Clubs'}).click();assert(await navigation.getByRole('link',{name:'Club directory',exact:true}).isVisible());
    assert.equal(await page.getByRole('button',{name:'Toggle navigation'}).getAttribute('aria-expanded'),'true');checks.push({role,viewport,test:'compact-sidebar-expands-category',pass:true});
   }
   const logout=page.getByRole('button',{name:/sign out/i});await logout.scrollIntoViewIfNeeded();assert(await logout.isVisible());checks.push({role,viewport,test:'sidebar-signout-reachable',pass:true});
   if(viewport==='mobile'){await Promise.all([page.waitForURL('**/login'),logout.click()]);assert(await page.locator('#email').isVisible());checks.push({role,viewport,test:'real-signout',pass:true});}
  }
  await context.close();
 }
 const context=await browser.newContext();const page=await context.newPage();
 for(const role of ['member','volunteer']){
  const report=JSON.parse(await fs.readFile(path.join(root,'artifacts','workflows-desktop-accepted','report.json'),'utf8'));
  const name=report.downloads.find(d=>d.name===`${role}-certificate`).filename;const number=name.match(/CP-\d{4}-[A-Z0-9]+/)[0];const response=await page.goto(base+'/api/certificates/verify/'+number);assert.equal(response.status(),200);const payload=JSON.parse(await page.locator('body').innerText());assert.equal(payload.valid,true);assert.equal(payload.category,role==='member'?'participant':'volunteer');for(const key of ['name','email','student_id','user_id'])assert(!Object.hasOwn(payload,key));checks.push({role,test:'minimal-certificate-verification',pass:true});
 }
 await context.close();
}finally{const report={checks,summary:{checks:checks.length,passed:checks.filter(c=>c.pass).length,failed:checks.filter(c=>!c.pass).length},completedAt:new Date().toISOString()};await fs.writeFile(path.join(output,'report.json'),JSON.stringify(report,null,2));console.log(JSON.stringify(report.summary));await browser.close();}
