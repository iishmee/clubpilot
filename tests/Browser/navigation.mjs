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
   await page.locator('.cp-user-menu .dropdown-toggle').click();const logout=page.getByRole('button',{name:/sign out/i});await logout.scrollIntoViewIfNeeded();assert(await logout.isVisible());checks.push({role,viewport,test:'account-menu-signout-reachable',pass:true});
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
