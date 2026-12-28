// A fő tervező rendelési útvonala a böngészőben: árkijelzés, lejárt biztonsági kód, nyomdai fájl és
// előnézet, csak hátoldali terv, nagy fotó, visszavonás és a nagy piszkozat visszatöltése.
const fs = require('fs');
const path = require('path');
const assert = require('assert/strict');
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const root = path.resolve(process.env.NB_ROOT || path.join(__dirname, '..'));
const fabricPath = process.env.FABRIC_JS_PATH || path.join(root, 'tmp/ui-qa/fabric.min.js');
assert.ok(fs.existsSync(fabricPath), 'Set FABRIC_JS_PATH to Fabric.js 5.3.0 (the plugin dependency).');

const fixture = {
  rest: 'http://nb.test/api/', nonce: 'lejart', nonce_url: 'http://nb.test/ajax?action=nb_designer_nonce', nb_product_id: 1, max_request_bytes: 64 * 1024 * 1024,
  settings: {
    products: [1], types: ['Póló'], type_products: { 'póló': 1 }, color_palette: ['Fehér', 'Fekete'], double_sided_fee: 1500,
    catalog: { 1: {
      title: 'Póló', price_value: 4990, price_text: '4 990 Ft', types: ['Póló'], colors: ['Fehér', 'Fekete'], sizes: ['S', 'XL'],
      map: { 'póló|fehér': { mockup_index: 0, mockup_back_index: 0 }, 'póló|fekete': { mockup_index: 0, mockup_back_index: 0 } },
      display_fees: { print: { '': 3600, 'póló|fehér': 1400, 'póló|fekete': 3600 }, sizes: { XL: 300 }, double: 1500 }
    } },
    mockups: [{ image_url: 'http://nb.test/shirt.svg', canvas_w: 480, canvas_h: 640, area: { x: 145, y: 170, w: 190, h: 253, width_mm: 300, height_mm: 400, dpi: 300 } }]
  }
};
const shirt = '<svg xmlns="http://www.w3.org/2000/svg" width="480" height="640"><rect width="480" height="640" fill="#fff"/><path d="M120 80h240v500H120z" fill="#eee"/></svg>';
const html = '<!doctype html><html lang="hu"><meta charset="utf-8"><link rel="stylesheet" href="/assets/css/designer.css">' + fs.readFileSync(path.join(root, 'templates/designer-page.php'), 'utf8') + '<script>window.NB_DESIGNER=' + JSON.stringify(fixture) + '</script><script src="/fabric.js"></script><script>fabric.Canvas=new Proxy(fabric.Canvas,{construct(T,args){window.qaCanvas=new T(...args);return window.qaCanvas;}})</script><script src="/assets/js/designer-app.js"></script></html>';

const text = async (page, id) => (await page.locator(id).textContent()).replace(/\s/g, '');
const images = page => page.evaluate(() => window.qaCanvas.getObjects().filter(o => o.type === 'image' && !o.__nb_bg).map(o => o.getSrc().length));
const png = (page, url) => page.evaluate(async src => {
  const img = new Image();
  img.src = src;
  await img.decode();
  const canvas = document.createElement('canvas');
  canvas.width = img.width; canvas.height = img.height;
  const ctx = canvas.getContext('2d', { willReadFrequently: true });
  ctx.drawImage(img, 0, 0);
  const data = ctx.getImageData(0, 0, img.width, img.height).data;
  let blue = 0, painted = 0;
  for (let i = 0; i < data.length; i += 4) {
    if (data[i + 3] > 0) painted++;
    if (data[i + 3] > 200 && data[i] < 90 && data[i + 1] < 140 && data[i + 2] > 200) blue++;
  }
  return { w: img.width, h: img.height, blue, painted };
}, url);

(async () => {
  const browser = await chromium.launch({ ...(process.env.CHROME_PATH ? { executablePath: process.env.CHROME_PATH } : {}), headless: true });
  const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
  const calls = { save: [], cart: [], nonce: 0 };
  const errors = [];
  await context.route('**/*', async route => {
    const request = route.request();
    const u = new URL(request.url());
    const json = (body, status = 200) => route.fulfill({ status, contentType: 'application/json', body: JSON.stringify(body) });
    if (u.pathname === '/') return route.fulfill({ contentType: 'text/html', body: html });
    if (u.pathname === '/fabric.js') return route.fulfill({ path: fabricPath, contentType: 'application/javascript' });
    if (u.pathname === '/shirt.svg') return route.fulfill({ contentType: 'image/svg+xml', body: shirt });
    if (u.pathname === '/ajax') { calls.nonce++; return json({ nonce: 'friss' }); }
    if (u.pathname.startsWith('/api/')) {
      if (request.headers()['x-wp-nonce'] !== 'friss') return json({ code: 'rest_forbidden', message: 'Érvénytelen biztonsági token.' }, 403);
      if (u.pathname === '/api/save') { calls.save.push(JSON.parse(request.postData())); return json({ design_id: 77, design_key: 'kulcs' }); }
      if (u.pathname === '/api/add-to-cart') { calls.cart.push(JSON.parse(request.postData())); return json({ ok: true }); }
      return json({});
    }
    const file = path.join(root, u.pathname);
    return fs.existsSync(file) ? route.fulfill({ path: file }) : route.abort();
  });
  const open = async () => {
    const page = await context.newPage();
    page.on('pageerror', e => errors.push(e.message));
    await page.goto('http://nb.test/');
    await page.waitForTimeout(500);
    return page;
  };
  const addText = async (page, value) => {
    await page.locator('.nb-rail [data-nb-tool="text"]').click();
    await page.locator('#nb-text-input').fill(value);
    await page.locator('#nb-add-text').click();
    await page.waitForTimeout(150);
  };
  const order = async page => {
    const before = calls.cart.length;
    await page.evaluate(() => { document.getElementById('nb-toasts').innerHTML = ''; });
    await page.locator('#nb-add-to-cart').click();
    for (let i = 0; i < 120 && calls.cart.length === before; i++) {
      await page.waitForTimeout(250);
      if (await page.locator('.nb-toast', { hasText: /Nem sikerült|Mentési hiba|legalább egy|túl nagy a/ }).count()) break;
    }
    return calls.cart.length > before;
  };
  try {
    let page = await open();

    // Ár: a nyomat, a méretfelár és a kétoldalas felár is látszik rendelés előtt.
    await page.locator('#nb-size-buttons .nb-pill').nth(0).click();
    assert.equal(await text(page, '#nb-studio-total'), '6390Ft', 'print fee of the chosen colour in the total');
    assert.equal(await text(page, '#nb-price-print'), '+1400Ft', 'print fee row');
    assert.equal(await page.locator('#nb-price-size-row').isVisible(), false, 'no size surcharge for S');
    await page.locator('#nb-size-buttons .nb-pill').nth(1).click();
    assert.equal(await text(page, '#nb-price-total'), '6690Ft', 'size surcharge in the summary');
    await page.locator('#nb-modal-color-list .nb-swatch').nth(1).click();
    assert.equal(await text(page, '#nb-price-total'), '8890Ft', 'print fee follows the colour');

    // Üres terv nem rendelhető, és ezt érthetően jelzi.
    assert.equal(await order(page), false, 'empty design is not ordered');
    await page.locator('.nb-toast', { hasText: 'legalább egy képet vagy feliratot' }).waitFor({ state: 'visible' });

    // Lejárt biztonsági kód mellett is sikerül a rendelés.
    await addText(page, 'Hajrá');
    assert.equal(await order(page), true, 'order succeeds with an expired nonce');
    assert.equal(calls.nonce, 1, 'nonce refreshed once');
    assert.deepEqual([calls.cart[0].design_id, calls.cart[0].design_key], [77, 'kulcs'], 'the cart request proves the ownership of the design');
    const first = calls.save[0];
    const print = await png(page, first.print_png_base64);
    assert.deepEqual([print.w, print.h], [first.print_width_px, first.print_height_px], 'reported print size');
    assert.ok(Math.abs(print.w / (300 / 25.4) - 300) < 3, 'print file is ~300 dpi: ' + print.w);
    assert.ok(print.painted > 1000, 'print file has the text');
    const preview = await png(page, first.png_base64);
    assert.equal(preview.blue, 0, 'no print area frame on the preview');
    assert.ok(preview.painted > 1000, 'preview has the product');
    assert.equal(await page.evaluate(() => window.qaCanvas.__nb_area_rect.visible), true, 'frame is back in the editor');
    await page.close();

    // Csak hátoldali terv.
    page = await open();
    await page.locator('#nb-size-buttons .nb-pill').nth(0).click();
    await page.locator('button[data-nb-side="back"]').click();
    await page.waitForTimeout(300);
    await addText(page, 'Hát');
    assert.equal(await order(page), true, 'back-only design can be ordered');
    const back = calls.save[1];
    assert.equal((await png(page, back.print_png_base64)).painted, 0, 'front print file is empty');
    assert.ok((await png(page, back.print_png_back_base64)).painted > 1000, 'back print file has the text');
    await page.close();

    // Nagy fotó: kisebbre kódolva, a visszavonás és a piszkozat is megőrzi.
    page = await open();
    const photo = Buffer.from((await page.evaluate(() => {
      const canvas = document.createElement('canvas');
      canvas.width = 5600; canvas.height = 4200;
      const ctx = canvas.getContext('2d');
      const tile = ctx.createImageData(700, 700);
      for (let i = 0; i < tile.data.length; i += 4) { const n = Math.random() * 70; tile.data[i] = 80 + n; tile.data[i + 1] = 90 + n; tile.data[i + 2] = 100 + n; tile.data[i + 3] = 255; }
      for (let x = 0; x < 5600; x += 700) for (let y = 0; y < 4200; y += 700) ctx.putImageData(tile, x, y);
      return canvas.toDataURL('image/jpeg', 0.9);
    })).split(',')[1], 'base64');
    assert.ok(photo.length > 6 * 1024 * 1024, 'test photo is large');
    await page.locator('#nb-size-buttons .nb-pill').nth(0).click();
    await page.setInputFiles('#nb-upload', { name: 'foto.jpg', mimeType: 'image/jpeg', buffer: photo });
    await page.waitForFunction(() => window.qaCanvas.getObjects().some(o => o.type === 'image'), null, { timeout: 20000 });
    const [stored] = await images(page);
    assert.ok(stored < photo.length * 4 / 3 * 0.9, 'photo re-encoded to the print size');
    await page.waitForTimeout(700);
    await addText(page, 'Felirat a fotón');
    await page.waitForTimeout(700);
    await page.locator('#nb-undo-btn').click();
    await page.waitForTimeout(500);
    assert.deepEqual(await images(page), [stored], 'undo keeps the photo');
    await page.locator('#nb-redo-btn').click();
    await page.waitForTimeout(500);
    assert.deepEqual(await images(page), [stored], 'redo keeps the photo');
    await page.waitForFunction(() => (JSON.parse(localStorage.getItem('nb_designer_draft_v1') || '{}')).large === true, null, { timeout: 10000 });
    assert.equal(await page.locator('#nb-studio-design-status').textContent(), 'Piszkozat mentve', 'large draft saved');
    await page.close();

    page = await open();
    await page.locator('#nb-confirm-ok, [data-nb-confirm="ok"]').or(page.getByRole('button', { name: 'Folytatom' })).first().click();
    await page.waitForFunction(() => window.qaCanvas.getObjects().some(o => o.type === 'image'), null, { timeout: 20000 });
    assert.deepEqual(await images(page), [stored], 'large draft restored after reload');
    await page.waitForTimeout(500);
    // A tárhely korlátjánál nagyobb kérés el sem indul, a vevő érthető üzenetet kap.
    await page.evaluate(() => { window.NB_DESIGNER.max_request_bytes = 2000000; });
    assert.equal(await order(page), false, 'a request above the host limit is not sent');
    assert.match(await page.locator('#nb-toasts').innerText(), /túl nagy a feltöltéshez/);
    // Kis (128 MB PHP-memóriás) tárhelyen a nyomdai fájl kisebb lesz, de a rendelés átmegy.
    const smallHost = 19173961;
    await page.evaluate(max => { window.NB_DESIGNER.max_request_bytes = max; }, smallHost);
    assert.equal(await order(page), true, 'photo design can be ordered');
    const photoSave = calls.save[2];
    assert.ok(JSON.stringify(photoSave).length <= smallHost, 'the request fits the small host');
    assert.ok(photoSave.print_width_px >= 2000, 'print file is still at least as large as before 2.5: ' + photoSave.print_width_px);
    console.log(`photo: ${(photo.length / 1048576).toFixed(1)} MB → ${(stored * 0.75 / 1048576).toFixed(1)} MB, print ${photoSave.print_width_px}×${photoSave.print_height_px}px ${(photoSave.print_png_base64.length * 0.75 / 1048576).toFixed(1)} MB, request ${(JSON.stringify(photoSave).length / 1048576).toFixed(1)} MB`);
    await page.waitForTimeout(300);
    assert.equal(await page.evaluate(() => localStorage.getItem('nb_designer_draft_v1')), null, 'draft cleared after the order');
    await page.close();

    // Ha a böngésző sehova nem tud menteni, a vevő figyelmeztetést kap.
    page = await context.newPage();
    await page.addInitScript(() => {
      Storage.prototype.setItem = () => { throw new DOMException('full', 'QuotaExceededError'); };
      Object.defineProperty(window, 'indexedDB', { value: undefined });
    });
    await page.goto('http://nb.test/');
    await page.waitForTimeout(400);
    await addText(page, 'Nem menthető');
    await page.locator('.nb-toast', { hasText: 'nem tudja megjegyezni' }).waitFor({ state: 'visible', timeout: 5000 });
    assert.deepEqual(errors, [], 'no JavaScript errors');
    console.log('PASS: prices before ordering, expired nonce, print resolution, clean preview, back-only design, large photo with undo and draft, draft warning');
  } finally {
    await browser.close();
  }
})().catch(e => { console.error(e); process.exit(1); });
