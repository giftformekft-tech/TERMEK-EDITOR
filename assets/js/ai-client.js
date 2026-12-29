/**
 * Az AI-funkciók közös böngészőoldali része (a tervező „AI kép” panelje és az AI ajándéktervező
 * is ezt használja): kérések a szerver felé, a készülő kép figyelése és a fotók előkészítése.
 */
(function () {
  'use strict';
  const cfg = window.NB_AI;
  if (!cfg || window.NBAI) return;

  const PHOTO_MAX_EDGE = 1536;
  const POLL_MS = 2500;
  const GIVE_UP_MS = 12 * 60 * 1000;
  const wait = ms => new Promise(resolve => setTimeout(resolve, ms));

  function fail(message, code, data) {
    const err = new Error(code || 'nb-ai');
    err.userMessage = message;
    err.code = code || '';
    err.data = data || {};
    return err;
  }

  // Gyorsítótárból kiszolgált oldalon lejárt lehet a biztonsági kód: egyszer frisset kérünk.
  async function refreshNonce() {
    try {
      const res = await fetch(cfg.nonce_url, { credentials: 'same-origin', cache: 'no-store' });
      const data = await res.json();
      if (!data || !data.nonce) return false;
      cfg.nonce = data.nonce;
      return true;
    } catch (e) {
      return false;
    }
  }

  async function post(path, body, retried) {
    let res;
    try {
      res = await fetch(cfg.rest + path, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
        body: JSON.stringify(body || {})
      });
    } catch (e) {
      throw fail('Nincs kapcsolat. Ellenőrizd az internetet, és próbáld újra.', 'network');
    }
    const data = await res.json().catch(() => null);
    if (res.ok && data) return data;
    const code = (data && data.code) || '';
    if (res.status === 403 && !retried && code.indexOf('nb_ai') !== 0 && await refreshNonce()) return post(path, body, true);
    throw fail((data && code && data.message) || 'Most nem sikerült. Próbáld újra később.', code || 'http-' + res.status, data && data.data);
  }

  /**
   * Végigkíséri a feladatot. Az indító kérés addig fut, amíg a kép készül, ezért nem várjuk meg;
   * az állapotot külön kérdezzük le. onStage: 'queued' | 'draw' | 'check' | 'fix'.
   */
  async function watch(job, onStage) {
    const started = Date.now();
    let running = false;
    let lastRun = 0;
    const run = () => {
      running = true;
      lastRun = Date.now();
      post('ai/run', { job }).catch(() => {}).then(() => { running = false; });
    };
    let misses = 0;
    let first = true;
    while (Date.now() - started < GIVE_UP_MS) {
      let state = null;
      try {
        state = await post('ai/job', { job });
        misses = 0;
      } catch (err) {
        if (err.code === 'nb_ai_gone') throw err;
        // Mobilon a képernyőzár vagy a gyenge jel megszakíthatja a kérést; a kép közben készül.
        misses += 1;
        if (misses > 20) throw err;
      }
      if (state) {
        if (state.status === 'done') return state.images;
        if (state.status === 'failed' || state.status === 'gone') throw fail(state.error || 'A kép készítése nem sikerült.', 'nb_ai_' + state.status);
        if (state.status === 'queued' && !running && (first || Date.now() - lastRun > 5000)) run();
        if (onStage) onStage(state.status === 'queued' ? 'queued' : (state.stage || 'draw'));
      }
      first = false;
      await wait(POLL_MS);
    }
    throw fail('A kép a vártnál tovább készül. Próbáld újra később.', 'timeout');
  }

  function loadImage(src) {
    return new Promise((resolve, reject) => {
      const img = new Image();
      img.onload = () => resolve(img);
      img.onerror = () => reject(fail('Ezt a képet nem sikerült megnyitni. Próbálj másikat.', 'image'));
      img.src = src;
    });
  }

  /** Kép vagy vászon kicsinyítve, fehér alapon JPEG-ként: ennyi elég a portréhoz, és mobilneten is gyors. */
  function shrink(source, width, height, keepAlpha) {
    const scale = Math.min(1, PHOTO_MAX_EDGE / Math.max(width, height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(width * scale));
    canvas.height = Math.max(1, Math.round(height * scale));
    const ctx = canvas.getContext('2d');
    if (!keepAlpha) {
      ctx.fillStyle = '#ffffff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);
    }
    ctx.drawImage(source, 0, 0, canvas.width, canvas.height);
    return keepAlpha ? canvas.toDataURL('image/png') : canvas.toDataURL('image/jpeg', 0.9);
  }

  async function readPhoto(file) {
    if (!file) throw fail('Válassz egy fotót.', 'photo');
    if (file.size > 40 * 1024 * 1024) throw fail('A fotó túl nagy. Válassz kisebbet.', 'photo');
    const url = URL.createObjectURL(file);
    try {
      const img = await loadImage(url);
      if (Math.min(img.naturalWidth, img.naturalHeight) < 200) throw fail('Ez a fotó túl kicsi. Válassz nagyobbat.', 'photo');
      return shrink(img, img.naturalWidth, img.naturalHeight);
    } finally {
      URL.revokeObjectURL(url);
    }
  }

  /** Egy kép címe data URL-ként, hogy a tervezővel együtt mentődjön, és az ideiglenes fájl törölhető legyen. */
  async function toDataUrl(url) {
    const res = await fetch(url, { credentials: 'same-origin' }).catch(() => null);
    if (!res || !res.ok) throw fail('Ez a kép már törlődött. Készíts újat.', 'nb_ai_gone');
    const blob = await res.blob();
    return new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = () => resolve(String(reader.result));
      reader.onerror = () => reject(fail('Nem sikerült betölteni a képet.', 'image'));
      reader.readAsDataURL(blob);
    });
  }

  const STAGES = {
    queued: 'Sorra kerülsz, máris kezdjük…',
    draw: 'Rajzoljuk a mintát…',
    check: 'Ellenőrizzük a feliratot…',
    fix: 'Kijavítjuk a feliratot…'
  };

  /** Időre becsült folyamatjelző: a szolgáltató nem ad százalékot. */
  function progress(bar, label) {
    const started = Date.now();
    const tick = () => {
      const seconds = (Date.now() - started) / 1000;
      if (bar) bar.style.width = Math.min(96, 100 * (1 - Math.exp(-seconds / 38))).toFixed(1) + '%';
      if (label && seconds > 75 && label.dataset.slow !== '1') {
        label.dataset.slow = '1';
        label.textContent = 'Még egy kis türelem, mindjárt kész…';
      }
    };
    if (label) delete label.dataset.slow;
    tick();
    const timer = setInterval(tick, 500);
    return {
      stage: key => { if (label && label.dataset.slow !== '1') label.textContent = STAGES[key] || STAGES.draw; },
      stop: () => clearInterval(timer)
    };
  }

  function leftText(left) {
    if (left === null || left === undefined) return '';
    return left > 0 ? `Ma még ${left} képet készíthetsz ingyen.` : 'Mára elfogytak az ingyenes képeid.';
  }

  window.NBAI = { cfg, post, watch, readPhoto, shrink, loadImage, toDataUrl, progress, leftText, fail };
})();
