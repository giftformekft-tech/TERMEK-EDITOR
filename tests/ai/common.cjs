/* Közös segédek: eldobható WordPress + OpenAI-utánzat (lásd tests/README.md) */
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');

const DIR = process.env.NB_WP_DIR;
if (!DIR) { console.error('Add meg az NB_WP_DIR (eldobható WordPress mappája) és az NB_WP_URL változót.'); process.exit(2); }
const U = exports.U = process.env.NB_WP_URL || 'http://127.0.0.1:8099';
const STATE = exports.STATE = path.join(DIR, 'wp-content/nb-ai-test/');
exports.FILES = path.join(DIR, 'wp-content/uploads/nb-ai/');
exports.FOTO = STATE + 'foto.jpg';

const setup = exports.setup = (...args) => execFileSync(process.env.PHP_BINARY || 'php', ['-d', 'display_errors=0', path.join(__dirname, 'setup.php'), ...args], { maxBuffer: 1e8, env: { ...process.env, NB_WP_URL: U } }).toString();
exports.mind = level => ({ design: level, portrait: level, role: level, cartoon: level, caricature: level, background: level, gift: level });
/** Beállítások átírása, napló és ideiglenes képek ürítése; a második érték az utánzatot vezérli (varj: mp, hibas_felirat: db). */
exports.beallit = (settings, mode) => setup('reset', JSON.stringify(settings), JSON.stringify(mode || {}));
exports.mod = mode => fs.writeFileSync(STATE + 'mod.json', JSON.stringify(mode));
exports.naplo = () => fs.readFileSync(STATE + 'openai.log', 'utf8').trim().split('\n').filter(Boolean).map(line => JSON.parse(line));
exports.fajlok = () => fs.readdirSync(exports.FILES).filter(file => /\.(png|jpg|webp)$/.test(file));
exports.sql = query => setup('sql', query).trim();
exports.allapot = () => JSON.parse(setup('state'));
exports.ok = message => console.log('  ok –', message);
exports.futtat = test => { setup('shop'); test().then(() => console.log('PASS')).catch(error => { console.error('HIBA', String(error.stack || error).slice(0, 1200)); process.exit(1); }); };

exports.nyit = async (options = {}) => {
  const b = await chromium.launch(process.env.CHROME_PATH ? { executablePath: process.env.CHROME_PATH } : {});
  const c = await b.newContext({ viewport: { width: 1280, height: 900 }, ...options });
  c.setDefaultTimeout(12000);
  if (process.env.FABRIC_JS_PATH) await c.route('**/cdn.jsdelivr.net/**', route => route.fulfill({ contentType: 'text/javascript', body: route.request().url().includes('fabric') ? fs.readFileSync(process.env.FABRIC_JS_PATH) : '' }));
  await c.route(/fonts\.(googleapis|gstatic)\.com|gravatar\.com/, route => route.abort());
  const p = await c.newPage();
  p.hibak = [];
  p.on('pageerror', error => p.hibak.push(error.message));
  return { b, c, p };
};
exports.belep = async (p, user) => { await p.goto(U + '/wp-login.php'); await p.fill('#user_login', user); await p.fill('#user_pass', user); await p.click('#wp-submit'); await p.waitForLoadState(); };
