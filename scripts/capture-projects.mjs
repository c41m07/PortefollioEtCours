import { chromium } from 'playwright';
import { mkdir, writeFile, readFile } from 'node:fs/promises';
const projects=[
    { slug:'vite-gourmand', url:'http://localhost/', title:'Vite & Gourmand', width:1440, height:1000 },
    { slug:'memory-game', url:'http://memory-game.localhost/', title:'Memory Game', width:900, height:680 },
    { slug:'cv-perso', url:'http://cv.localhost/', title:'CV de Kévin', width:1440, height:1000 },
    { slug:'diablo-frame', url:'http://diablof.localhost/', title:'Frame Lab', width:1440, height:1000 },
];
await mkdir('public/images',{recursive:true});
const browser=await chromium.launch({executablePath:process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE});
const provenance=[];
try {
    for (const project of projects) {
        const context=await browser.newContext({viewport:{width:project.width,height:project.height},reducedMotion:'reduce'});
        const page=await context.newPage();
        try {
            const response=await page.goto(project.url,{waitUntil:'networkidle',timeout:30000});
            if (!response?.ok() || !(await page.title()).includes(project.title)) throw new Error(`Unexpected page for ${project.slug}`);
            await page.evaluate(()=>document.fonts.ready);
            await page.addStyleTag({content:'.sf-toolbar { display: none !important; }'});
            if(project.slug==='memory-game') {
                // Le navigateur de capture Linux ne dispose pas toujours de glyphes emoji.
                // Cette police temporaire ne modifie pas les sources du jeu.
                const fontPath='.local/capture-fonts/NotoColorEmoji.ttf';
                let font;
                try {font=await readFile(fontPath);} catch {
                    const response=await fetch('https://raw.githubusercontent.com/googlefonts/noto-emoji/main/2D/fonts/NotoColorEmoji.ttf');
                    if(!response.ok) throw new Error('Unable to load the capture emoji font');
                    font=Buffer.from(await response.arrayBuffer());
                    await mkdir('.local/capture-fonts',{recursive:true});await writeFile(fontPath,font);
                }
                await page.addStyleTag({content:`@font-face {font-family: 'Capture Emoji';src:url(data:font/ttf;base64,${font.toString('base64')})} .card-content {font-family:'Capture Emoji',sans-serif}`});
                await page.evaluate(()=>document.fonts.load('48px "Capture Emoji"'));

                const indices=await page.locator('#game-board .card').evaluateAll(cards=>[0,cards.findIndex((card,index)=>index>0&&card.dataset.value===cards[0].dataset.value)]);
                for(const index of indices) await page.locator('#game-board .card').nth(index).click();
                await page.locator('#game-board .matched').first().waitFor();
            }
            await page.screenshot({path:`public/images/${project.slug}.jpg`,type:'jpeg',quality:85,animations:'disabled'});
            provenance.push({slug:project.slug,url:project.url,capturedAt:new Date().toISOString(),viewport:{width:project.width,height:project.height},notes:project.slug==='memory-game'?'A matched pair obtained by clicking the actual game. Noto Color Emoji loaded temporarily for the Linux capture; game sources unchanged.':project.slug==='cv-perso'?'Existing test portrait and empty sections; no private contact details in this viewport.':'Actual local application; Symfony development toolbar hidden for capture.'});
            console.log(`Captured ${project.slug}`);
        } finally {await context.close();}
    }
} finally {await browser.close();}
await writeFile('docs/PROJECT-SCREENSHOTS.json',JSON.stringify(provenance,null,2)+'\n');
