/* Ajándéktervező: teljes út a két mintától a pólóig és vissza */
const { U, FOTO, nyit, beallit, mod, naplo, fajlok, sql, mind, ok, futtat } = require('./common.cjs');
const assert = require('assert/strict');

futtat(async () => {
  beallit({ access: mind('everyone'), guest_daily: 40 });
  const { b, p } = await nyit();
  await p.goto(U + '/ai-ajandektervezo/'); await p.waitForSelector('.ng-panel');
  await p.click('[data-ng-act="make"]'); assert.ok(await p.locator('.ng-field.is-missing').count() === 2); ok('hiányzó mezők jelzése');
  await p.selectOption('#ng-recipient', 'Apának'); await p.selectOption('#ng-topic', 'Horgászat');
  assert.equal(await p.inputValue('#ng-caption'), 'Apa horgászni ment'); assert.ok(!(await p.locator('#ng-occasion').textContent()).includes('Anyák napjára')); ok('felirat ajánlás, anyák napja szűrve');
  await p.selectOption('#ng-occasion', 'Születésnapra'); await p.click('[data-ng-act="style"][data-id="retro"]');
  mod({ varj: 2, hibas_felirat: 1 });
  await p.click('[data-ng-act="make"]'); await p.waitForSelector('.ng-wait');
  await p.waitForSelector('.ng-tees .ng-card', { timeout: 30000 }); await p.waitForTimeout(500);
  assert.equal(await p.locator('.ng-tees .ng-card').count(), 2); assert.equal(await p.locator('.ng-note').count(), 0);
  let n = naplo(); const gen = n.filter(r => r.path === 'images/generations'); assert.deepEqual(gen.map(r => r.n), [2, 1]); ok('két minta, a hibás feliratú egyszer újrakészült');
  assert.match(gen[0].prompt, /Téma: Horgászat/); assert.match(gen[0].prompt, /„Apa horgászni ment”/); assert.match(gen[0].prompt, /Akinek készül: Apának/); assert.match(gen[0].prompt, /Sötét/); assert.ok(!/külön kérése/.test(gen[0].prompt)); assert.equal(gen[0].background, 'transparent'); ok('prompt rendben');
  assert.match(await p.locator('[data-ng-quota]').textContent(), /38 képet/); ok('a javítás nem fogyasztja a keretet');
  assert.equal(fajlok().length, 4); ok('4 ideiglenes fájl (2 kép + 2 előnézet)');
  // oldalfrissítés után is megvan
  await p.reload(); await p.waitForSelector('.ng-tees .ng-card'); ok('frissítés után is megvannak a minták');
  // második kör
  mod({ varj: .3 }); await p.click('[data-ng-act="again"]'); await p.waitForSelector('.ng-wait'); await p.waitForSelector('.ng-older', { timeout: 30000 }); assert.equal(await p.locator('.ng-older button').count(), 2); ok('korábbi minták is láthatók');
  await p.click('.ng-tees .ng-card:nth-child(2)'); await p.click('[data-ng-act="use"]');
  await p.waitForURL('**/tervezd-meg/'); await p.waitForFunction(() => window.NB_STUDIO && window.NB_STUDIO.designImages().length === 1, null, { timeout: 15000 });
  await p.waitForTimeout(800); await p.locator('#nb-designer').scrollIntoViewIfNeeded();
  let st = await p.evaluate(() => { const o = window.NB_STUDIO.designImages()[0]; const e = o._originalElement || o.getElement(); const a = o.canvas.__nb_area; const c = o.getCenterPoint(); return { tag: o.__nb_ai, w: e.naturalWidth, data: e.src.slice(0, 15), cx: c.x - (a.x + a.w / 2), cy: c.y - (a.y + a.h / 2), color: document.querySelector('#nb-color').selectedOptions[0].textContent }; });
  assert.equal(st.tag, 'gift:dark'); assert.equal(st.w, 1152); assert.equal(st.data, 'data:image/png;'); assert.ok(Math.abs(st.cx) < 1 && Math.abs(st.cy) < 1); assert.match(st.color, /Fekete/); ok('a minta teljes méretben, középen, fekete pólón: ' + JSON.stringify(st));
  assert.ok(await p.locator('#nb-ai-gift-back').isVisible()); ok('látszik a „Mégis másik mintát kérek” gomb');
  await p.click('#nb-ai-gift-back'); await p.waitForSelector('.ng-tees .ng-card'); ok('vissza az ajándéktervezőbe, a minták megvannak');
  // másik minta: a régi helyére kerül, kérdés nélkül
  await p.click('.ng-older button'); await p.click('[data-ng-act="use"]'); await p.waitForURL('**/tervezd-meg/'); await p.waitForFunction(() => window.NB_STUDIO && window.NB_STUDIO.designImages().length === 1, null, { timeout: 15000 }); await p.waitForTimeout(1200);
  assert.equal(await p.evaluate(() => window.NB_STUDIO.designImages().length), 1); assert.equal(await p.locator('.nb-modal:visible, [role="dialog"]:visible').count(), 0); ok('a másik minta a régi helyére került');
  // Módosítok rajta: visszaadja a válaszokat
  await p.click('#nb-ai-gift-back'); await p.waitForSelector('.ng-tees'); await p.click('[data-ng-act="edit"]'); assert.equal(await p.inputValue('#ng-recipient'), 'Apának'); assert.equal(await p.inputValue('#ng-occasion'), 'Születésnapra'); ok('módosításnál megmaradtak a válaszok');
  // Leírom az ötletem
  await p.click('[data-id="write"]'); await p.fill('#ng-text', 'Egy tűzoltó kollégánk megy nyugdíjba, legyen rajta az, hogy „Szolgálat letelt”.'); await p.click('[data-ng-act="understand"]'); await p.waitForSelector('text=Így értettem, jó lesz?');
  assert.equal(await p.inputValue('#ng-recipient'), 'Kollégának'); assert.equal(await p.inputValue('#ng-topic'), 'Tűzoltó'); assert.equal(await p.inputValue('#ng-occasion'), 'Nyugdíjazásra'); assert.equal(await p.inputValue('#ng-caption'), 'Szolgálat letelt'); ok('a leírásból kitöltött űrlap');
  await p.click('[data-id="write"]'); await p.fill('#ng-text', 'Apukám méhészkedik, valami retrósat szeretnék neki.'); await p.click('[data-ng-act="understand"]'); await p.waitForSelector('text=Így értettem, jó lesz?');
  assert.equal(await p.inputValue('#ng-topicText'), 'méhészkedés'); assert.equal(await p.inputValue('#ng-caption'), ''); ok('ismeretlen téma beírva, a kitalált feliratot eldobtuk');
  await p.click('[data-id="write"]'); await p.fill('#ng-text', 'Legyen rajta Batman, ahogy horgászik apával.'); await p.click('[data-ng-act="understand"]'); await p.waitForSelector('[data-ng-note]'); assert.match(await p.locator('[data-ng-note]').textContent(), /Védett figurát/); ok('védett figura elutasítva');
  // Fényképből
  await p.click('.ng-tabs [data-id="photo"]'); await p.setInputFiles('#ng-file', FOTO); await p.waitForSelector('.ng-photo img'); await p.click('[data-ng-act="kind"][data-id="caricature"]');
  await p.selectOption('#ng-recipient', 'Apának'); await p.selectOption('#ng-topic', 'Grillezés'); await p.click('[data-ng-act="make"]'); assert.match(await p.locator('[data-ng-note]').textContent(), /hozzájárulást/); ok('hozzájárulás nélkül nem megy');
  await p.check('#ng-consent'); await p.click('[data-ng-act="caption"]'); await p.click('[data-ng-act="tone"][data-id="light"]'); assert.ok(await p.isChecked('#ng-consent')); await p.click('[data-ng-act="make"]'); await p.waitForSelector('.ng-tees .ng-card', { timeout: 30000 });
  n = naplo().filter(r => r.path === 'images/edits'); assert.equal(n.length, 1); assert.equal(n[0].photos, 1); assert.match(n[0].prompt, /karikatúrát/); assert.match(n[0].prompt, /Grillezés/); assert.match(n[0].prompt, /Világos/); ok('karikatúra a fotóból, a téma és a felirat a kérésben');
  assert.equal(fajlok().filter(f => f.endsWith('.jpg')).length, 0); ok('a vevő fotója már törölve');
  assert.ok(!(await p.evaluate(() => localStorage.getItem('nb_ai_gift_v1'))).includes('data:image')); ok('a fotó nem kerül a böngésző tárolójába');
  assert.equal(await p.locator('.ng-older button').count(), 4); mod({ varj: .2 }); await p.click('[data-ng-act="again"]'); await p.waitForSelector('.ng-wait'); await p.waitForSelector('.ng-tees .ng-card', { timeout: 30000 }); await p.waitForTimeout(800); assert.equal(fajlok().length, 12); ok('legfeljebb 3 kérés képei maradnak a szerveren');
  // Vicces szerepek
  await p.click('[data-ng-act="edit"]'); await p.click('[data-ng-act="kind"][data-id="role"]'); assert.equal(await p.locator('.ng-style').count(), 8); assert.equal(await p.locator('#ng-recipient').count(), 0); await p.click('[data-ng-act="photoRole"][data-id="szerep-urhajos"]'); await p.click('[data-ng-act="make"]'); await p.waitForSelector('.ng-wait'); await p.waitForSelector('.ng-tees .ng-card', { timeout: 30000 });
  n = naplo().filter(r => r.path === 'images/edits'); assert.match(n[n.length - 1].prompt, /Szerep: Űrhajós/); assert.ok(!/Téma/.test(n[n.length - 1].prompt)); ok('vicces szerep a fotóból: csak a figurát kell kiválasztani');
  // hiba
  await p.evaluate(() => {}); await p.click('[data-ng-act="edit"]'); await p.click('.ng-tabs [data-id="help"]'); await p.selectOption('#ng-topic', '__egyeb'); await p.fill('#ng-topicText', 'HIBA'); await p.fill('#ng-caption', 'x'); await p.click('[data-ng-act="make"]'); await p.waitForSelector('[data-ng-note]', { timeout: 30000 }); assert.match(await p.locator('[data-ng-note]').textContent(), /nem sikerült/); assert.equal(await p.inputValue('#ng-topicText'), 'HIBA'); ok('hibánál érthető üzenet, a válaszok megmaradnak');
  assert.match(sql("select note from {jobs} where status='failed' order by id desc limit 1"), /OpenAI HTTP 500/); ok('a hiba oka az admin naplójában');
  assert.deepEqual(p.hibak, []); await b.close();
});
