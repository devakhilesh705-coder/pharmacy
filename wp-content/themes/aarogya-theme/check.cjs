const {chromium}=require('playwright-core');
(async()=>{
const browser=await chromium.launch({channel:'msedge',headless:true});
try{
const p=await browser.newPage();
p.on('pageerror',e=>console.log(e.message));
p.on('console',m=>{if(['warning','error'].includes(m.type())) console.log(m.text())});
const root='http://localhost/aarogya-pharmacy/';
for(const path of ['', 'about','drug-licence','pharmacist','medicine-stock','medicine-price-list','contact']){
const r=await p.goto(root+path+(path?'/':''));console.log(path,r.status(),await p.locator('h1').first().innerText({timeout:3000}));
await p.evaluate(()=>document.fonts.ready);
if(!path){
await p.hover('.intro .btn'); await p.mouse.wheel(0,650); await p.waitForTimeout(900);
console.log('scroll',await p.evaluate(()=>[scrollY,document.documentElement.className,getComputedStyle(document.querySelector('.progress')).transform]));
await p.keyboard.press('Home');await p.waitForTimeout(600);
}
for(const width of [1440,1100,768,390,320]){
await p.setViewportSize({width,height:850});
if(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth)) console.log('overflow',width);
if(!path&&[1440,390].includes(width)){
await p.waitForTimeout(900);
await p.screenshot({path:process.env.TEMP+'/aar'+width+'.jpg'});
}
}
await p.click('#menu-toggle');if(!await p.isVisible('#site-menu'))throw Error('menu');
await p.keyboard.press('Escape');if(await p.isVisible('#site-menu'))throw Error('escape');
}
await p.emulateMedia({reducedMotion:'reduce'});await p.goto(root);
console.log('reduced',await p.evaluate(()=>document.documentElement.className));
await p.route(/assets\/(effects|interactions).js/,r=>r.abort());await p.goto(root);await p.click('#menu-toggle');
console.log('fallback',await p.isVisible('#site-menu'),await p.isVisible('h1'));
}finally{await browser.close()}
})();

