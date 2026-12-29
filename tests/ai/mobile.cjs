const { U, nyit, beallit, mind, ok, futtat } = require('./common.cjs');
const assert = require('assert/strict');
futtat(async () => {
  beallit({ access: mind('everyone'), guest_daily: 1 }, { varj: .2 }); const { b, p } = await nyit({ viewport: { width: 375, height: 740 }, hasTouch: true, isMobile: true }); await p.goto(U + '/tervezd-meg/'); await p.waitForFunction(() => window.NB_STUDIO);
  await p.locator('[data-nb-tool="ai"]:visible').first().click(); await p.waitForSelector('#nb-ai-text:visible'); await p.waitForTimeout(400);
  await p.fill('#nb-ai-text', 'Vidám róka'); await p.click('#nb-ai-make'); await p.waitForFunction(() => window.NB_STUDIO.designImages().length === 1); await p.waitForTimeout(700);
  assert.ok(await p.locator('#nb-ai-text').isHidden()); ok('mobilon a kész kép után bezárul a panel, látszik a póló');
  await p.locator('[data-nb-tool="ai"]:visible').first().click(); await p.fill('#nb-ai-text', 'Másik róka'); await p.click('#nb-ai-make').catch(() => {}); await p.waitForTimeout(700); console.log('  üzenet:', (await p.locator('#nb-ai-error').textContent()).trim(), '|', (await p.locator('#nb-ai-left').textContent()).trim());
  assert.equal(await p.evaluate(() => window.NB_STUDIO.designImages().length), 1); await p.click('[data-nb-ai-tool="background"]'); assert.ok(await p.locator('#nb-ai-left').isHidden()); ok('háttértörlésnél nem ír napi keretet'); await p.click('#nb-ai-back'); await p.click('[data-nb-ai-tool="portrait"]');
  await p.goto(U + '/ai-ajandektervezo/'); await p.waitForTimeout(500); assert.ok(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth)); ok('ajándéktervező elfogyott kerettel, nincs vízszintes görgetés');
  assert.deepEqual(p.hibak, []); await b.close();
});
