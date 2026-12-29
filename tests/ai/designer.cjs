/* Sima tervező: „AI kép” panel */
const { U, FOTO, nyit, beallit, naplo, fajlok, sql, mind, ok, futtat } = require('./common.cjs');
const assert = require('assert/strict');
 const kepek = p => p.evaluate(() => window.NB_STUDIO.designImages().map(o => ({ tag: o.__nb_ai || '', name: o.__nb_layer_name, w: (o._originalElement || o.getElement()).naturalWidth, src: (o._originalElement || o.getElement()).src.slice(0, 15), dw: Math.round(o.getScaledWidth()), dh: Math.round(o.getScaledHeight()) })));
const db = async (p, n) => p.waitForFunction(n => window.NB_STUDIO && window.NB_STUDIO.designImages().length === n, n, { timeout: 9000 }).catch(async e => { throw new Error('nem lett ' + n + ' kép, van: ' + JSON.stringify(await kepek(p)) + ' ' + JSON.stringify(p.hibak) + new Error().stack.split('\n').slice(2, 4)); });
futtat(async () => {
  beallit({ access: mind('everyone'), guest_daily: 40 }, { varj: .5 });
  const { b, p } = await nyit(); await p.goto(U + '/tervezd-meg/'); await p.waitForFunction(() => window.NB_STUDIO);
  const panel = () => p.click('.nb-rail [data-nb-tool="ai"]'); await panel();
  await p.waitForSelector('#nb-ai-left:visible'); assert.match(await p.locator('#nb-ai-left').textContent(), /40 képet/);
  await p.click('#nb-ai-make'); assert.match(await p.locator('#nb-ai-error').textContent(), /Írd le/); ok('üres leírásnál szól');
  await p.fill('#nb-ai-text', 'Gitározó mackó, felirat: „Hangosan szeretem”'); await p.click('#nb-ai-make'); await p.waitForSelector('#nb-ai-busy:visible'); await db(p, 1);
  let k = await kepek(p); assert.equal(k[0].tag, 'design:light'); assert.equal(k[0].w, 1152); assert.equal(k[0].src, 'data:image/png;'); let g = naplo().filter(r => /images/.test(r.path)); assert.equal(g[0].n, 1); assert.match(g[0].prompt, /Gitározó mackó/); assert.match(g[0].prompt, /„Hangosan szeretem”/); assert.match(g[0].prompt, /Világos/); assert.ok(!/Téma|Stílus:/.test(g[0].prompt)); ok('képtervezés: leírásból kép a terven, körítés nélkül');
  await p.waitForTimeout(700); assert.equal(fajlok().length, 0); assert.equal(sql("select concat(request,result) from {jobs} order by id desc limit 1"), ''); ok('az ideiglenes kép és a leírás rögtön törölve a szerverről'); assert.ok(await p.locator('#nb-ai-recent').isHidden() === false);
  assert.ok(await p.locator('#nb-image-lowres-warning, #nb-low-res-warning').evaluateAll(a => a.every(e => e.hidden))); ok('nincs téves „kis felbontás” figyelmeztetés');
  // Átszínezés színváltáskor
  await p.selectOption('#nb-color', { label: 'Fekete' }, { force: true }).catch(() => {}); await p.evaluate(() => { const s = document.querySelector('#nb-color'); s.value = [...s.options].find(o => /Fekete/.test(o.textContent)).value; s.dispatchEvent(new Event('change', { bubbles: true })); });
  await p.waitForSelector('.nb-toast-action'); await p.click('.nb-toast-action:has-text("Átszínezem")'); await p.waitForFunction(() => window.NB_STUDIO.designImages()[0]?.__nb_ai === 'design:dark', null, { timeout: 20000 }); k = await kepek(p); assert.equal(k.length, 1); g = naplo().filter(r => r.path === 'images/edits'); assert.equal(g.length, 1); assert.match(g[0].prompt, /sötét \(fekete\)/); ok('sötét pólóra váltáskor átszínezhető, a helyén marad');
  // Portré fotóból
  await panel(); await p.click('[data-nb-ai-tool="portrait"]'); assert.equal(await p.locator('.nb-ai-style').count(), 16); await p.click('.nb-ai-style:has-text("Pop art")'); await p.setInputFiles('#nb-ai-file', FOTO); await p.waitForSelector('#nb-ai-source:visible');
  await p.click('#nb-ai-photo-make'); assert.match(await p.locator('#nb-ai-error').textContent(), /hozzájárulást/); await p.check('#nb-ai-consent'); await p.fill('#nb-ai-wish', 'napszemüveg'); await p.click('#nb-ai-photo-make'); await db(p, 2); g = naplo().filter(r => r.path === 'images/edits'); assert.match(g[1].prompt, /Pop art portré/); assert.match(g[1].prompt, /napszemüveg/); ok('portré: 16 stílus, hozzájárulás, kérés'); await p.waitForTimeout(500); assert.equal(fajlok().length, 0);
  // Karikatúra és rajzfilmfigura
  await panel(); await p.click('#nb-ai-back'); await p.click('[data-nb-ai-tool="caricature"]'); await p.selectOption('#nb-ai-recipient', 'Apának'); await p.selectOption('#nb-ai-occasion', 'Születésnapra'); await p.click('#nb-ai-photo-make'); await db(p, 3); g = naplo().filter(r => r.path === 'images/edits'); assert.match(g[2].prompt, /karikatúrát/); assert.match(g[2].prompt, /Apának/); assert.match(g[2].prompt, /Születésnapra/); ok('karikatúra alkalomhoz és címzetthez');
  await panel(); await p.click('#nb-ai-back'); await p.click('[data-nb-ai-tool="cartoon"]'); assert.ok(await p.locator('#nb-ai-gift-fields').isHidden()); await p.click('#nb-ai-photo-make'); await db(p, 4); ok('rajzfilmfigura');
  // Háttértörlés egyszínű hátterű képen, a kijelölt képen
  await p.setInputFiles('#nb-file', FOTO).catch(async () => p.setInputFiles('input[type=file][id*="upload"], #nb-upload-input', FOTO)); await db(p, 5); await p.click('#nb-ai-cutout-selected'); await p.waitForFunction(() => { const o = window.NB_STUDIO.selectedImage(); const e = o && (o._originalElement || o.getElement()); if (!e || !e.src.startsWith('data:image/png')) return false; const c = document.createElement('canvas'); c.width = c.height = 4; const x = c.getContext('2d'); x.drawImage(e, 0, 0, 4, 4, 0, 0, 4, 4); return x.getImageData(0, 0, 1, 1).data[3] === 0; }, null, { timeout: 25000 }); assert.equal((await kepek(p)).length, 5); ok('feltöltött kép háttere törölve, a helyén marad');
  await p.waitForTimeout(400); await p.click('#nb-undo-btn'); await p.waitForTimeout(900); assert.equal((await kepek(p)).length, 5); ok('visszavonható');
  // Piszkozat: újratöltés után az AI-jelölés is megmarad
  await p.waitForTimeout(2500); await p.reload(); await p.waitForFunction(() => window.NB_STUDIO); await p.click('text=Folytatom').catch(() => {}); await db(p, 5); k = await kepek(p); assert.equal(k[0].tag, 'design:dark'); ok('piszkozatból visszatöltve megvannak a képek');
  assert.deepEqual(p.hibak, []); await b.close();
});
