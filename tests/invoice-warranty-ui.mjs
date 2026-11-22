// Isolated test profile, generated HTML from the production invoice template.
import {createRequire} from 'node:module';
import fs from 'node:fs/promises';
import {fileURLToPath} from 'node:url';
const require=createRequire(import.meta.url),{chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const artifact=name=>new URL('./artifacts/'+name,import.meta.url);
const cases=JSON.parse(await fs.readFile(artifact('warranty-cases.json'),'utf8'));
const browser=await chromium.launch({headless:true,executablePath:process.env.CHROME_PATH||'C:/Program Files/Google/Chrome/Application/chrome.exe'});
const page=await browser.newPage({viewport:{width:1440,height:1000}}),results=[],errors=[];
page.on('pageerror',error=>errors.push(error.message));
const check=(name,ok)=>{results.push({name,status:ok?'PASS':'FAIL'});console.log((ok?'PASS ':'FAIL ')+name);if(!ok)throw new Error(name);};
const goto=name=>page.goto(artifact('warranty-'+name+'.html').href);
try {
    for(const item of cases){
        await goto(item.name);const note=page.locator('[data-testid="warranty-note"]');
        check('34 browser catatan '+item.name,item.expected===null?await note.count()===0:await note.innerText()===item.expected&&await note.getAttribute('data-warranty-status')===item.state);
    }
    for(const width of [375,768,1440])for(const name of ['active','expired']) {
        await page.setViewportSize({width,height:1000});await goto(name);const note=page.locator('[data-testid="warranty-note"]');await note.scrollIntoViewIfNeeded();
        check('34 '+name+' '+width+'px tanpa overflow',await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
        check('34 '+name+' '+width+'px catatan terbaca',await note.isVisible()&&await note.evaluate(node=>node.clientHeight>=parseFloat(getComputedStyle(node).lineHeight)));
        if(width===375||width===1440)await page.screenshot({path:fileURLToPath(artifact('warranty-'+name+'-'+width+'.jpg')),fullPage:false});
    }
    await page.emulateMedia({media:'print'});
    for(const name of ['active','last-day','expired','none','nonfinal-8','long-active']) {
        await goto(name);check('34 print catatan dan toolbar '+name,await page.locator('.print-toolbar').isHidden()&&(name==='none'||name==='nonfinal-8'?await page.locator('[data-testid="warranty-note"]').count()===0:await page.locator('[data-testid="warranty-note"]').isVisible()));
        await page.pdf({path:fileURLToPath(artifact('warranty-'+name+'.pdf')),format:'A4',printBackground:true,preferCSSPageSize:true,displayHeaderFooter:false});
    }
    check('34 browser tidak memiliki error JavaScript',errors.length===0);
} finally {
    await fs.writeFile(artifact('warranty-browser-results.json'),JSON.stringify({results,errors,pass:results.filter(r=>r.status==='PASS').length,fail:results.filter(r=>r.status==='FAIL').length},null,2));await browser.close();
}
