/* Sima tervező: „AI kép” panel */
const { U, nyit, beallit, mod, mind, ok, futtat } = require('./common.cjs');
const assert = require('assert/strict');
 const kepek = p => p.evaluate(() => window.NB_STUDIO.designImages().map(o => ({ tag: o.__nb_ai || '', name: o.__nb_layer_name, w: (o._originalElement || o.getElement()).naturalWidth, src: (o._originalElement || o.getElement()).src.slice(0, 15), dw: Math.round(o.getScaledWidth()), dh: Math.round(o.getScaledHeight()) })));
const db = async (p, n) => p.waitForFunction(n => window.NB_STUDIO && window.NB_STUDIO.designImages().length === n, n, { timeout: 9000 }).catch(async e => { throw new Error('nem lett ' + n + ' kép, van: ' + JSON.stringify(await kepek(p)) + ' ' + JSON.stringify(p.hibak) + new Error().stack.split('\n').slice(2, 4)); });
futtat(async () => {
  beallit({ access: mind('everyone'), guest_daily: 40 }, { varj: .5 });
  const { b, p } = await nyit(); const panel = () => p.click('.nb-rail [data-nb-tool="ai"]');
  await p.goto(U + '/tervezd-meg/'); await p.waitForFunction(() => window.NB_STUDIO); await panel(); await p.fill('#nb-ai-text', 'Mackó'); await p.click('#nb-ai-make'); await db(p, 1); await p.waitForTimeout(2500); let k;
  // Más tervvel érkező ajándékminta kérdez
  mod({ varj: .3 }); await p.goto(U + '/ai-ajandektervezo/'); await p.selectOption('#ng-recipient', 'Mamának'); await p.selectOption('#ng-topic', 'Olvasás'); await p.click('[data-ng-act="make"]'); await p.waitForSelector('.ng-tees .ng-card', { timeout: 30000 }); await p.click('[data-ng-act="use"]'); await p.waitForURL('**/tervezd-meg/'); await p.waitForSelector('text=Van egy félbehagyott terved'); await p.click('#nb-dialog-ok'); await db(p, 1); assert.equal((await kepek(p))[0].tag, 'gift:dark'); await p.waitForTimeout(300); assert.match(await p.evaluate(() => document.querySelector('#nb-color').selectedOptions[0].textContent), /Fekete/); ok('félbehagyott tervnél megkérdezi, tiszta termékre teszi');
  // Újratöltés készítés közben
  mod({ varj: 4 }); await panel(); if (await p.locator('#nb-ai-home').isHidden()) await p.click('#nb-ai-back'); await p.fill('#nb-ai-text', 'Alvó cica holdfényben'); await p.click('#nb-ai-make'); await p.waitForTimeout(1800); await p.reload(); await p.waitForFunction(() => window.NB_STUDIO); await p.waitForTimeout(600); await p.click('text=Folytatom', { timeout: 3000 }).catch(() => {}); await p.waitForFunction(() => window.NB_STUDIO.designImages().some(o => /^design/.test(o.__nb_ai || '')), null, { timeout: 25000 }); k = await kepek(p); ok('újratöltés közben is megérkezik a kép: ' + k.map(x => x.tag).join(', ')); assert.equal(k.length, 2);
  // Elutasított kérés
  mod({ varj: .2 }); await panel(); await p.fill('#nb-ai-text', 'TILTOTT dolog'); await p.click('#nb-ai-make'); await p.waitForSelector('#nb-ai-error:visible', { timeout: 20000 }); assert.match(await p.locator('#nb-ai-error').textContent(), /Fogalmazd meg másképp/); assert.ok(await p.locator('#nb-ai-make').isEnabled()); ok('elutasított kérésnél érthető üzenet');
  assert.deepEqual(p.hibak, []); await b.close();
});
