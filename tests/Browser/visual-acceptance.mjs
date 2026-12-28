import fs from 'node:fs/promises';
import path from 'node:path';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';
const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE_PATH || '/private/tmp/clubpilot-visual-tools/node_modules/playwright');
const baseDir = process.env.CLUBPILOT_VISUAL_DIR || (await fs.readFile('/private/tmp/clubpilot-visual-current.path', 'utf8')).trim();
const settings = JSON.parse(await fs.readFile(path.join(baseDir, 'settings.json'), 'utf8'));
const ids = JSON.parse(await fs.readFile(path.join(baseDir, 'fixtures.json'), 'utf8'));
settings.APP_URL = process.env.ACCEPTANCE_BASE_URL || settings.APP_URL;
const phase = process.env.VISUAL_PHASE || 'baseline';
const output = path.join(baseDir, 'artifacts', phase);
await fs.mkdir(output, { recursive: true });
const browser = await chromium.launch({ executablePath: process.env.CHROME_EXECUTABLE || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
const sizes = { desktop: { width: 1440, height: 900 }, tablet: { width: 768, height: 1024 }, mobile: { width: 390, height: 844 } };
const roles = ['admin', 'organizer', 'officer', 'treasurer', 'member', 'volunteer'];
const report = { phase, startedAt: new Date().toISOString(), browser: await browser.version(), viewports: sizes, checks: [], screenshots: [], errors: [], assets: [] };
const sessions = {};
const common = [['dashboard', '/dashboard'], ['clubs', '/clubs'], ['club-proposals', '/club-proposals'], ['memberships', '/memberships'], ['elections', '/elections'], ['dues', '/dues'], ['equipment', '/equipment'], ['loans', '/loans'], ['events-open', '/open-events'], ['registrations', '/my-registrations'], ['volunteering', '/volunteer-opportunities'], ['service-hours', '/service-hours'], ['certificates', '/certificates'], ['announcements', '/announcements'], ['notifications', '/notifications'], ['feedback', '/feedback']];
const featurePages = [
 ['F01', 'admin', `/club-proposals/${ids.proposal}`], ['F02', 'officer', '/memberships'], ['F03', 'member', `/elections/${ids.election}/vote`],
 ['F04', 'treasurer', `/dues/charges/${ids.charge}`], ['F05', 'officer', `/loans/${ids.loan}`], ['F06', 'admin', `/events/${ids.reviewEvent}`],
 ['F07', 'admin', `/reservations/${ids.reservation}`], ['F08', 'organizer', `/events/${ids.event}/agenda`], ['F09', 'member', '/my-registrations'],
 ['F10', 'organizer', `/events/${ids.event}/check-in`], ['F11', 'organizer', `/volunteer-opportunities/${ids.opportunity}`],
 ['F12', 'organizer', `/volunteer-opportunities/${ids.opportunity}/shifts`], ['F13', 'volunteer', '/my-tasks'], ['F14', 'organizer', '/service-hours'],
 ['F15', 'organizer', '/certificates'], ['F16', 'organizer', `/budgets/${ids.budget}`], ['F17', 'admin', `/expenses/${ids.claim}`],
 ['F18', 'member', '/notifications'], ['F19', 'organizer', '/feedback'], ['F20', 'admin', '/analytics']
];
async function capture(page, name) {
 const file = `${name}.png`; await page.screenshot({ path: path.join(output, file), fullPage: true, animations: 'disabled' }); report.screenshots.push(file);
}
async function audit(page, role, viewport, label, url) {
 const response = await page.goto(settings.APP_URL + url, { waitUntil: 'load', timeout: 30000 });
 const status = response.status();
 const dom = await page.evaluate(() => ({
  title: document.title, heading: document.querySelector('h1,h2')?.textContent?.trim(),
  width: innerWidth, documentWidth: document.documentElement.scrollWidth,
  bootstrapLoaded: getComputedStyle(document.querySelector('.container') || document.body).maxWidth,
  overflow: [...document.querySelectorAll('body *')].filter(e => {
   const r = e.getBoundingClientRect(); const c = getComputedStyle(e);
   return r.width > 0 && c.display !== 'none' && c.visibility !== 'hidden' && (r.right > innerWidth + 2 || r.left < -2)
    && !e.closest('.table-responsive') && !e.closest('.dropdown-menu:not(.show)') && !e.closest('.collapse:not(.show)') && !e.classList.contains('visually-hidden-focusable');
  }).slice(0, 10).map(e => ({ tag: e.tagName, cls: e.className?.baseVal ?? e.className, text: e.textContent.trim().slice(0, 70), right: Math.round(e.getBoundingClientRect().right) })),
  tables: [...document.querySelectorAll('table')].map(t => ({ columns: t.querySelectorAll('thead th').length, scrollContainer: !!t.closest('.table-responsive'), width: Math.round(t.getBoundingClientRect().width) }))
 }));
 const check = { role, viewport, label, url, status, ...dom, pass: status === 200 && dom.documentWidth <= dom.width + 2 };
 report.checks.push(check);
 if (status !== 200 || dom.documentWidth > dom.width + 2) console.log(JSON.stringify({ defect: label, role, viewport, status, width: dom.width, documentWidth: dom.documentWidth, overflow: dom.overflow.slice(0,3) }));
 return check;
}
try {
 if (process.env.VISUAL_USE_SESSIONS === '1') Object.assign(sessions, JSON.parse(await fs.readFile(path.join(baseDir, 'sessions.json'), 'utf8')));
 else for (const role of roles) {
  const context = await browser.newContext({ viewport: sizes.desktop }); const page = await context.newPage();
  await page.goto(settings.APP_URL + '/login');
  await page.locator('#email').fill(`${role}@clubpilot.example.test`); await page.locator('#password').fill(settings.CLUBPILOT_DEMO_PASSWORD);
  await Promise.all([page.waitForURL('**/dashboard'), page.locator('button[type=submit]').click()]);
  sessions[role] = await context.storageState(); await context.close();
 }
 for (const [viewport, size] of Object.entries(sizes)) {
  const contexts = {};
  for (const role of roles) {
   const context = await browser.newContext({ viewport: size, storageState: sessions[role], acceptDownloads: true }); const page = await context.newPage(); contexts[role] = {context,page};
   page.on('pageerror', e => report.errors.push({role,viewport,error:e.message}));
   page.on('requestfailed', r => report.assets.push({role,viewport,url:r.url(),failure:r.failure()?.errorText}));
   await audit(page, role, viewport, 'dashboard', '/dashboard'); await capture(page, `${viewport}-${role}-dashboard`);
   try {
    if (viewport !== 'desktop') { await page.getByRole('button', {name:'Toggle navigation'}).click(); await page.locator('#cp-sidebar.show').waitFor(); }
    await page.locator('.cp-nav-group summary').filter({hasText:'Clubs'}).click();
    await page.getByRole('link', {name:'Club directory',exact:true}).click(); await page.waitForURL('**/clubs');
    report.checks.push({role,viewport,label:'navigation-accordion',pass:true});
   } catch (e) { report.checks.push({role,viewport,label:'navigation-accordion',pass:false,error:e.message.slice(0,350)}); }
   try {
    await page.goto(settings.APP_URL+'/dashboard');
    if(viewport!=='desktop') await page.getByRole('button',{name:'Toggle navigation'}).click();
    const signout=page.getByRole('button',{name:/sign out/i});await signout.scrollIntoViewIfNeeded();
    const rect=await signout.boundingBox();assert(rect && rect.y>=0 && rect.y<size.height);
    await capture(page,`${viewport}-${role}-navigation-menu`);
    if (viewport !== 'desktop') { await page.keyboard.press('Escape'); await page.locator('#cp-sidebar.show').waitFor({state:'hidden'}); assert.equal(await signout.isVisible(),false); }
    else { await page.getByRole('button',{name:'Toggle navigation'}).click(); assert.equal(await page.locator('#cp-sidebar').evaluate(e=>Math.round(e.getBoundingClientRect().width)),76); await page.getByRole('button',{name:'Toggle navigation'}).click(); }
    report.checks.push({role,viewport,label:'sidebar-account-reachable-and-navigation-dismissed',pass:true});
   } catch(e) {report.checks.push({role,viewport,label:'sidebar-account-reachable-and-navigation-dismissed',pass:false,error:e.message.slice(0,350)});}

   for (const [label,url] of common.filter(([l])=>l!=='dashboard')) await audit(page,role,viewport,label,url);
   if (['admin','organizer','officer','treasurer'].includes(role)) await audit(page,role,viewport,'analytics','/analytics');
   if (['admin','organizer'].includes(role)) {
    for (const [label,url] of [['event-proposals','/events'],['budgets','/budgets'],['expenses','/expenses'],['improvements','/improvement-actions']]) await audit(page,role,viewport,label,url);
   }
   console.log(`Scanned ${viewport} ${role}`);
  }
  for (const [feature,role,url] of featurePages) { const {page} = contexts[role]; await audit(page,role,viewport,feature,url); await capture(page,`${viewport}-${feature}-${role}`); }
  for (const {context} of Object.values(contexts)) await context.close();
 }
 await fs.writeFile(path.join(baseDir,'sessions.json'),JSON.stringify(sessions),{mode:0o600});
} catch (e) {report.fatal=e.stack;console.error(e.message);} finally {
 report.finishedAt=new Date().toISOString(); report.summary={checks:report.checks.length,passed:report.checks.filter(c=>c.pass).length,failed:report.checks.filter(c=>!c.pass).length,screenshots:report.screenshots.length,pageErrors:report.errors.length,failedRequests:report.assets.length};
 await fs.writeFile(path.join(output,'report.json'),JSON.stringify(report,null,2));console.log(JSON.stringify(report.summary));await browser.close();if(report.fatal || report.summary.failed) process.exitCode=1;
}
