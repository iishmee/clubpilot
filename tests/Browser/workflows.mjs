import fs from 'node:fs/promises';
import path from 'node:path';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE_PATH || '/private/tmp/clubpilot-visual-tools/node_modules/playwright');
const baseDir = process.env.CLUBPILOT_VISUAL_DIR || (await fs.readFile('/private/tmp/clubpilot-visual-current.path','utf8')).trim();
const settings = JSON.parse(await fs.readFile(path.join(baseDir,'settings.json'),'utf8'));
const ids = JSON.parse(await fs.readFile(path.join(baseDir,'fixtures.json'),'utf8'));
const roles = ['admin', 'organizer', 'officer', 'treasurer', 'member', 'volunteer'];
const viewport = process.env.VISUAL_VIEWPORT || 'desktop';
const size = {desktop:{width:1440,height:900},tablet:{width:768,height:1024},mobile:{width:390,height:844}}[viewport];
const baseURL = process.env.ACCEPTANCE_BASE_URL || settings.APP_URL;
const output = path.join(baseDir,'artifacts',`workflows-${viewport}${process.env.VISUAL_RUN_LABEL ? '-'+process.env.VISUAL_RUN_LABEL : ''}`);await fs.mkdir(output,{recursive:true});
const browser=await chromium.launch({executablePath:process.env.CHROME_EXECUTABLE || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
const report={viewport,size,baseURL,startedAt:new Date().toISOString(),checks:[],downloads:[],errors:[]};
const pages={};
for(const role of roles){
 const context=await browser.newContext({viewport:size,acceptDownloads:true});const page=await context.newPage();page.on('dialog',d=>d.accept());page.on('pageerror',e=>report.errors.push({role,message:e.message}));pages[role]=page;
 await page.goto(baseURL+'/login');await page.locator('#email').fill(`${role}@clubpilot.example.test`);await page.locator('#password').fill(settings.CLUBPILOT_DEMO_PASSWORD);
 await Promise.all([page.waitForURL('**/dashboard'),page.locator('button[type=submit]').click()]);
 report.checks.push({feature:'AUTH',label:`${role}-normal-session-login`,pass:true});
}

const iso=(offset)=>new Date(Date.now()+offset*3600000).toISOString().slice(0,16);
const date=new Date().toISOString().slice(0,10);
async function go(role,url){const page=pages[role];const r=await page.goto(baseURL+url,{waitUntil:'load'});assert.equal(r.status(),200,`${role} ${url}`);assert(!page.url().endsWith('/login'),`Session expired for ${role}`);return page;}
async function shot(page,name){await page.screenshot({path:path.join(output,`${name}.png`),fullPage:true,animations:'disabled'});}
async function submit(page,target,data={},buttonSelector){
 let chosenButton = buttonSelector;
 const form=page.locator(`form[action$="${target}"]`).first();assert.equal(await form.count(),1,`Form ${target}`);
 for(const [name,value] of Object.entries(data)){
  const field=form.locator(`[name="${name}"]`);
  if(await field.count() && await field.first().evaluate(e=>e.tagName==='BUTTON')) { chosenButton=`[name="${name}"][value="${value}"]`; continue; }
  if(await field.first().getAttribute('type') === 'radio') { await form.locator(`[name="${name}"][value="${value}"]`).check(); continue; }
  assert.equal(await field.count(),1,`Field ${name} in ${target}`);
  if (await field.getAttribute('type') === 'hidden') { assert.equal(await field.inputValue(), String(value)); continue; }
  const tag=await field.evaluate(e=>e.tagName.toLowerCase());
  if(tag==='select')await field.selectOption(String(value));else await field.fill(String(value));
 }
 assert.equal(await form.evaluate(f=>f.checkValidity()),true,`Native validation in ${target}`);
 const button=chosenButton?form.locator(chosenButton):form.locator('button:not([type=button]):not([type=reset]),input[type=submit]').first();
 const [r]=await Promise.all([page.waitForNavigation({waitUntil:'load'}),button.click()]);
 assert.equal(r?.status(),200,`${target} response`);
 const errors=await page.locator('.cp-alert-danger').count()?await page.locator('.cp-alert-danger').innerText():'';assert.equal(errors,'',`${target} validation: ${errors}`);
}
async function step(feature,label,fn){if ((process.env.VISUAL_SKIP_FEATURES||'').split(',').includes(feature)) return;try{await fn();report.checks.push({feature,label,pass:true});console.log(`${viewport} ${feature} ${label} PASS`);}catch(e){report.checks.push({feature,label,pass:false,error:e.message.slice(0,1400)});console.log(`${viewport} ${feature} ${label} FAIL ${e.message.slice(0,300)}`);for(const [role,page]of Object.entries(pages)){if(page.url()!=='about:blank')await shot(page,`failure-${feature}-${role}`).catch(()=>{});}}await fs.writeFile(path.join(output,'report.json'),JSON.stringify(report,null,2));}
async function download(page,locator,name){const [file]=await Promise.all([page.waitForEvent('download'),locator.click()]);const filename=`${name}-${file.suggestedFilename()}`;const saved=path.join(output,filename);await file.saveAs(saved);const bytes=await fs.readFile(saved);assert(bytes.length>30);report.downloads.push({name,filename,bytes:bytes.length});return bytes;}
let proposalId,eventId,reservationId,newLoanId,announcementId,newFeedbackId; const eventStarts=iso(96), eventEnds=iso(99);
try{
 await step('F01','proposal-upload-and-approval',async()=>{
  let p=await go('member','/club-proposals/create');await p.locator('[name=constitution]').setInputFiles(path.join(baseDir,'evidence.pdf'));
  await submit(p,'/club-proposals',{name:`Browser ${viewport} Astronomy Club`,details:'Fictional visual acceptance proposal with constitution.',objectives:'Learn astronomy and support student participation.'});proposalId=p.url().match(/club-proposals\/(\d+)/)[1];
  await shot(p,'F01-proposal-submitted');p=await go('admin',`/club-proposals/${proposalId}`);await submit(p,`/club-proposals/${proposalId}/approve`);assert.match(await p.locator('main').innerText(),/approved/i);await shot(p,'F01-approved');
  p=await go('member','/clubs');assert.match(await p.locator('main').innerText(),new RegExp(`Browser ${viewport} Astronomy Club`));
 });
 await step('F02','membership-application-and-officer-approval',async()=>{
  let p=await go('member','/memberships/create');await submit(p,'/memberships',{club_id:ids.joinClub,semester:'Fall 2026',application_message:'I would like to contribute to visual arts activities.'});
  p=await go('officer','/memberships');const row=p.locator('tr').filter({hasText:'Visual Creative Arts Club'}).filter({hasText:'Demo Member'});await row.getByRole('link',{name:'View',exact:true}).click();const memberId=p.url().match(/memberships\/(\d+)/)[1];await submit(p,`/memberships/${memberId}/approve`);assert.match(await p.locator('main').innerText(),/active/i);await shot(p,'F02-membership-approved');
  const feedback=await p.locator('[role=status],.alert-success').count();report.checks.push({feature:'F02',label:'success-message-visible',pass:feedback>0});
 });
 await step('F03','vote-and-publish-results',async()=>{
  let p=await go('member',`/elections/${ids.election}/vote`);await p.locator(`[name=candidate_id][value="${ids.candidate}"]`).check();await submit(p,`/elections/${ids.election}/vote`);assert.match(await p.locator('main').innerText(),/vot/i);await shot(p,'F03-vote-recorded');
  p=await go('admin',`/elections/${ids.endedElection}/results`);await submit(p,`/elections/${ids.endedElection}/publish-results`);assert.match(await p.locator('main').innerText(),/published/i);await shot(p,'F03-results-published');
 });
 await step('F04','payment-submit-review-and-receipt',async()=>{
  let p=await go('member',`/dues/members/${ids.dues}`);await submit(p,`/dues/members/${ids.dues}/payments`,{method:'bank_transfer',transaction_reference:`VISUAL-${viewport}-001`,payment_date:date,payment_note:'Fictional manually verified payment.'});await shot(p,'F04-payment-submitted');
  p=await go('treasurer',`/dues/members/${ids.dues}`);const form=p.locator('form[action*="/dues/payments/"][action$="/approve"]').first();const target=new URL(await form.getAttribute('action')).pathname;await submit(p,target,{review_note:'Verified against fictional local demonstration records.'});await p.getByRole('link',{name:'View Payment Receipt'}).click();assert.match(await p.locator('body').innerText(),/125.50/);await shot(p,'F04-receipt');
 });
 await step('F05','equipment-request-approve-issue-return',async()=>{
  let p=await go('member','/loans/create');const membershipValue=await p.locator('[name=membership_id] option').filter({hasText:'Demo Robotics Club'}).first().getAttribute('value');
  await submit(p,'/loans',{membership_id:membershipValue,equipment_id:ids.equipment,requested_quantity:1,starts_at:iso(4),ends_at:iso(5),request_note:'Fictional microphone request.'});newLoanId=p.url().match(/loans\/(\d+)/)?.[1];await shot(p,'F05-request-submitted');
  p=await go('officer',`/loans/${ids.loan}`);for(const action of ['approve','issue','return'])await submit(p,`/loans/${ids.loan}/${action}`);assert.match(await p.locator('main').innerText(),/returned/i);await shot(p,'F05-returned');
 });
 await step('F06','event-revision-validation-and-approval',async()=>{
  let p=await go('organizer','/events/create');await submit(p,'/events',{club_id:ids.club,club_name:'Demo Robotics Club',title:`Browser ${viewport} Team Workshop`,description:'A fictional browser-tested event proposal.',objectives:'Practice safe event operations.',requirements:'Projector and accessible seating.',starts_at:eventStarts,ends_at:eventEnds});eventId=p.url().match(/events\/(\d+)/)[1];await submit(p,`/events/${eventId}/submit`);
  p=await go('admin',`/events/${eventId}`);const form=p.locator(`form[action$="/events/${eventId}/review"]`);await form.locator('[name=decision]').selectOption('revision_requested');await Promise.all([p.waitForNavigation({waitUntil:'load'}),form.locator('button').click()]);assert.match(await p.locator('.cp-alert-danger').innerText(),/feedback/i);await shot(p,'F06-required-feedback-validation');
  await submit(p,`/events/${eventId}/review`,{decision:'revision_requested',feedback:'Clarify the accessible entrance.'});p=await go('organizer',`/events/${eventId}/edit`);await submit(p,`/events/${eventId}`,{requirements:'Projector, accessible seating, and a clearly marked step-free entrance.'});await submit(p,`/events/${eventId}/submit`);
  p=await go('admin',`/events/${eventId}`);await submit(p,`/events/${eventId}/review`,{decision:'approved',feedback:'Accessible entrance confirmed.'});assert.match(await p.locator('main').innerText(),/approved/i);await shot(p,'F06-approved-event');
 });
 await step('F07','venue-request-and-approval',async()=>{
  let p=await go('organizer',`/events/${eventId}/reservations/create`);await submit(p,`/events/${eventId}/reservations`,{venue_id:ids.venue,starts_at:eventStarts,ends_at:eventEnds});const link=p.locator('a[href*="/reservations/"]').filter({hasText:'Request details'}).last();reservationId=new URL(await link.getAttribute('href')).pathname.match(/reservations\/(\d+)/)[1];
  p=await go('admin',`/reservations/${reservationId}`);await submit(p,`/reservations/${reservationId}/review`,{decision:'approved'});assert.match(await p.locator('main').innerText(),/confirmed booking/i);await shot(p,'F07-approved-reservation');
 });
 await step('F08','agenda-create-and-display',async()=>{
  let p=await go('organizer',`/events/${eventId}/agenda/create`);await submit(p,`/events/${eventId}/agenda`,{title:'Browser robotics demonstration',description:'A visual agenda entry.',room:'Studio B',starts_at:iso(97),ends_at:iso(98)});assert.match(await p.locator('main').innerText(),/Browser robotics demonstration/);await shot(p,'F08-agenda');
 });
 await step('F09','waitlist-promotion',async()=>{
  let p=await go('volunteer','/my-registrations');assert.match(await p.locator('main').innerText(),/waitlist/i);await shot(p,'F09-waitlisted');p=await go('officer','/my-registrations');await submit(p,`/registrations/${ids.registrations.officer}`);p=await go('volunteer','/my-registrations');assert.match(await p.locator('main').innerText(),/confirmed/i);await shot(p,'F09-promoted');
 });
 await step('F10','invalid-code-and-authorized-checkin',async()=>{
  let p=await go('organizer',`/events/${ids.event}/check-in`);const target=`/events/${ids.event}/check-in`;const form=p.locator(`form[action$="${target}"]`);await form.locator('[name=check_in_code]').fill('NOT-A-REAL-CODE');await Promise.all([p.waitForNavigation({waitUntil:'load'}),form.locator('button').click()]);assert(await p.locator('.cp-alert-danger').count());await shot(p,'F10-invalid-code');await submit(p,target,{check_in_code:'VISUALME'});assert.match(await p.locator('main').innerText(),/Demo Member/);await shot(p,'F10-checked-in');
 });
 await step('F11','volunteer-application-acceptance',async()=>{
  const p=await go('organizer',`/volunteer-opportunities/${ids.opportunity}`);await submit(p,`/volunteer-applications/${ids.application}/review`,{},'[name=decision][value=accepted]');assert.match(await p.locator('main').innerText(),/accepted/i);await shot(p,'F11-accepted');
 });
 await step('F12','shift-create-assign-and-volunteer-schedule',async()=>{
  let p=await go('organizer',`/volunteer-opportunities/${ids.opportunity}/shifts`);await submit(p,`/volunteer-opportunities/${ids.opportunity}/shifts`,{title:'Browser afternoon desk',duties:'Welcome attendees and provide accessible event directions.',starts_at:iso(3),ends_at:iso(4),capacity:1});const article=p.locator('article').filter({hasText:'Browser afternoon desk'});const form=article.locator('form[action$="/assign"]');const target=new URL(await form.getAttribute('action')).pathname;await submit(p,target,{user_id:ids.users.volunteer});p=await go('volunteer','/my-shifts');assert.match(await p.locator('main').innerText(),/accessible event directions/);await shot(p,'F12-assigned-schedule');
 });
 await step('F13','task-progress-evidence-and-supervisor-verification',async()=>{
  let p=await go('volunteer','/my-tasks');await submit(p,`/tasks/${ids.task}/status`,{status:'in_progress'});const evidenceForm = p.locator(`form[action$="/tasks/${ids.task}/evidence"]`);
  await evidenceForm.locator('input[type=file]').setInputFiles({name:'invalid.exe',mimeType:'application/octet-stream',buffer:Buffer.from([0,1,2,3,0,255,6,0,8,0,9,255,0,127])});
  await Promise.all([p.waitForNavigation({waitUntil:'load'}), evidenceForm.locator('button').click()]);assert.match(await p.locator('.cp-alert-danger').innerText(),/evidence/i);await shot(p,'F13-invalid-evidence-validation');
  await p.locator(`form[action$="/tasks/${ids.task}/evidence"] input[type=file]`).setInputFiles(path.join(baseDir,'evidence.pdf'));await submit(p,`/tasks/${ids.task}/evidence`);assert.match(await p.locator('main').innerText(),/submitted/i);await shot(p,'F13-evidence-submitted');
  p=await go('organizer',`/volunteer-opportunities/${ids.opportunity}/tasks`);await submit(p,`/tasks/${ids.task}/verify`,{decision:'verified',feedback:'Completed checklist reviewed.'});assert.match(await p.locator('main').innerText(),/verified/i);await shot(p,'F13-evidence-verified');
 });
 await step('F14','timed-hours-submission-and-review',async()=>{
  let p=await go('volunteer','/service-hours/create');await submit(p,'/service-hours',{volunteer_opportunity_id:ids.pastOpportunity,starts_at:iso(-24),ends_at:iso(-22),description:'Browser-tested preparation period.'});await shot(p,'F14-hours-submitted');p=await go('organizer','/service-hours');await submit(p,`/service-hours/${ids.hours}/review`,{},'[name=decision][value=approved]');assert.match(await p.locator('main').innerText(),/2.00/);await shot(p,'F14-hours-approved');
 });
 await step('F15','participant-volunteer-pdf-downloads-and-verification',async()=>{
  let p=await go('organizer',`/events/${ids.pastEvent}/roster`);await submit(p,`/events/${ids.pastEvent}/participant-certificates`,{user_id:ids.users.member});p=await go('organizer','/certificates');await submit(p,`/volunteer-opportunities/${ids.pastOpportunity}/certificates`);await shot(p,'F15-issued-certificates');
  for(const role of ['member','volunteer']){p=await go(role,'/certificates');const bytes=await download(p,p.getByRole('link',{name:'Download PDF'}).first(),`${role}-certificate`);assert(bytes.subarray(0,5).toString()==='%PDF-');assert(bytes.toString().includes('Demo '+role[0].toUpperCase()+role.slice(1)));await shot(p,`F15-${role}-download`);}
 });
 await step('F16','budget-revision-and-approval',async()=>{
  let p=await go('organizer',`/budgets/${ids.budget}`);await submit(p,`/budgets/${ids.budget}/submit`);p=await go('admin',`/budgets/${ids.budget}`);await submit(p,`/budgets/${ids.budget}/review`,{decision:'revision_requested',feedback:'Reduce printing quantities.'});p=await go('organizer',`/budgets/${ids.budget}`);const item=p.locator('form[action*="/items/"]').first();const target=new URL(await item.getAttribute('action')).pathname;await submit(p,target,{quantity:3});await shot(p,'F16-budget-revision');await submit(p,`/budgets/${ids.budget}/submit`);p=await go('admin',`/budgets/${ids.budget}`);await submit(p,`/budgets/${ids.budget}/review`,{decision:'approved',feedback:'Revised items approved.'});await shot(p,'F16-budget-approved');
 });
 await step('F17','private-receipt-upload-review-and-reimbursement',async()=>{
  let p=await go('organizer','/expenses/create');await p.locator('[name=receipt]').setInputFiles(path.join(baseDir,'evidence.pdf'));await submit(p,'/expenses',{event_id:ids.event,description:`Browser ${viewport} supporting receipt`,amount:'45.25',expense_date:date,receipt_reference:`VISUAL-${viewport}-RECEIPT`});const claimId=p.url().match(/expenses\/(\d+)/)[1];await shot(p,'F17-receipt-uploaded');
  p=await go('admin',`/expenses/${claimId}`);await submit(p,`/expenses/${claimId}/review`,{decision:'approved',review_comment:'Fictional receipt checked.'});await submit(p,`/expenses/${claimId}/reimburse`,{method:'cash',reference:`MANUAL-${viewport}`});assert.match(await p.locator('main').innerText(),/reimbursed/i);const bytes=await download(p,p.getByRole('link',{name:'Download supporting receipt'}),'supporting-receipt');assert(bytes.subarray(0,5).toString()==='%PDF-');await shot(p,'F17-reimbursed');
 });
 await step('F18','announcement-notification-and-read-status',async()=>{
  let p=await go('organizer','/announcements/create');await submit(p,'/announcements',{title:`Browser ${viewport} club announcement`,body:'Bring your welcome materials to the workshop.',audience:'members',club_id:ids.club});announcementId=p.url().match(/announcements\/(\d+)/)[1];await shot(p,'F18-announcement-posted');p=await go('member','/notifications');await p.locator(`a[href$="/announcements/${announcementId}"]`).first().click();assert.match(await p.locator('main').innerText(),/welcome materials/);await shot(p,'F18-notification-read');
  const before=await p.goto(baseURL+`/announcements/${ids.scheduled}`);assert.equal(before.status(),403);
  const runnerSettings=JSON.parse(await fs.readFile(process.env.ACCEPTANCE_SETTINGS || path.join(baseDir,'desktop-final','settings.json'),'utf8'));
  execFileSync('php',['artisan','clubpilot:publish-announcements'],{env:{...process.env,...runnerSettings},stdio:'pipe'});
  p=await go('member',`/announcements/${ids.scheduled}`);assert.match(await p.locator('main').innerText(),/Visual scheduled workshop reminder/);await shot(p,'F18-scheduled-publication');
 });
 await step('F19','attendee-feedback-and-improvement-action',async()=>{
  let p=await go('member','/feedback/create');await submit(p,'/feedback',{event_id:ids.pastEvent,rating:5,comments:'More hands-on practice and clearer directional signage please.'});await shot(p,'F19-feedback-submitted');p=await go('organizer','/improvement-actions/create');await submit(p,'/improvement-actions',{event_id:ids.pastEvent,title:`Browser ${viewport} workshop improvement`,description:'Provide a longer hands-on session and clearer signage.',status:'pending'});assert.match(await p.locator('main').innerText(),/clearer signage/);await shot(p,'F19-improvement-action');
 });
 await step('F20','filtered-analytics-and-csv-download',async()=>{
  const p=await go('admin',`/analytics?club_id=${ids.club}`);assert.match(await p.locator('main').innerText(),/reimbursements/i);const bytes=await download(p,p.getByRole('link',{name:'Export this report as CSV'}),'analytics');assert.match(bytes.toString(),/metric,value/);assert.match(bytes.toString(),/reimbursements/);await shot(p,'F20-filtered-analytics');
 });
 await step('AUTH','cross-role-access-boundaries',async()=>{for(const [role,url]of [['member','/event-reviews'],['officer',`/expenses/${ids.claim}`],['member',`/tasks/${ids.task}/evidence`]]){const response=await pages[role].goto(baseURL+url);assert.equal(response.status(),role==='volunteer'?200:403);}});
}finally{report.finishedAt=new Date().toISOString();report.summary={checks:report.checks.length,passed:report.checks.filter(c=>c.pass).length,failed:report.checks.filter(c=>!c.pass).length,downloads:report.downloads.length,pageErrors:report.errors.length};await fs.writeFile(path.join(output,'report.json'),JSON.stringify(report,null,2));console.log(JSON.stringify(report.summary));await browser.close();if(report.summary.failed)process.exitCode=1;}
