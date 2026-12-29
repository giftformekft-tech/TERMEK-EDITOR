/**
 * A tervező „AI kép” panelje: képtervezés leírásból, portré, rajzfilmfigura és karikatúra fotóból,
 * háttértörlés, valamint a visszaút az AI ajándéktervezőbe. A vászonhoz a designer-app.js által
 * adott NB_STUDIO felületen keresztül nyúl.
 */
(function () {
  'use strict';
  const start = () => {
    if (window.NB_STUDIO && window.NBAI) init(window.NB_STUDIO, window.NBAI);
  };
  if (window.NB_STUDIO) start();
  else document.addEventListener('nb-studio-ready', start, { once: true });

  function init(studio, ai) {
    const cfg = ai.cfg;
    const el = id => document.getElementById('nb-ai-' + id);
    const TOOL_NAMES = { design: 'AI-kép', portrait: 'Portré', role: 'Vicces szerepek', cartoon: 'Rajzfilmfigura', caricature: 'Karikatúra', background: 'Háttér törlése' };
    const PENDING_KEY = 'nb_ai_pending';
    const busyBox = el('busy');
    const state = { busy: false, tool: '', photo: '', target: null, style: {}, recent: [] };
    // Ezeknél az eszközöknél a vevő egy képes listából választ: stílust vagy figurát.
    const PICK = { portrait: ['Stílus', 'Válassz stílust.'], role: ['Figura', 'Válassz figurát.'] };
    Object.keys(PICK).forEach(kind => { state.style[kind] = (cfg.styles[kind][0] || {}).id || ''; });

    // --- Vissza az ajándéktervezőbe -------------------------------------------
    const backLink = el('gift-back');
    const showBackLink = () => {
      if (!backLink) return;
      let fromGift = false;
      try { fromGift = window.sessionStorage.getItem('nb_ai_from_gift') === '1'; } catch (e) { /* tiltott tároló */ }
      backLink.hidden = !fromGift;
    };
    showBackLink();
    if (backLink) backLink.addEventListener('click', () => studio.saveDraftNow());

    // --- Világos vagy sötét póló -----------------------------------------------
    // A „…:dark” jelölésű minta betűi sötét pólón látszanak. Ha a vevő világos színre vált,
    // felajánljuk az átszínezett változatot.
    let toneToast = null;
    function checkTone() {
      if (toneToast) toneToast.dismiss();
      toneToast = null;
      const tone = studio.shirtTone();
      if (!tone || state.busy) return;
      const image = studio.designImages().find(obj => /:(dark|light)$/.test(String(obj.__nb_ai || '')) && String(obj.__nb_ai).split(':')[1] !== tone);
      if (!image) return;
      toneToast = studio.toast(
        tone === 'light' ? 'Ez a minta sötét pólóra készült, világoson a világos betűk nehezen látszanak.' : 'Ez a minta világos pólóra készült, sötéten a sötét betűk nehezen látszanak.',
        'warning',
        { duration: 12000, action: { label: 'Átszínezem', onClick: () => recolor(image, tone) } }
      );
    }
    const colorSelect = document.getElementById('nb-color');
    if (colorSelect) colorSelect.addEventListener('change', () => setTimeout(checkTone, 400));

    function imageElement(obj) {
      return obj && typeof obj.getElement === 'function' ? (obj._originalElement || obj.getElement()) : null;
    }

    async function recolor(image, tone) {
      if (state.busy) return;
      const source = imageElement(image);
      if (!source) return;
      const kind = String(image.__nb_ai).split(':')[0];
      await generate(
        { tool: 'recolor', tone, photo: ai.shrink(source, source.naturalWidth || source.width, source.naturalHeight || source.height, true) },
        { target: image, name: 'AI-minta', tag: kind + ':' + tone }
      );
    }

    // --- Közös állapot ------------------------------------------------------------
    const home = el('home');
    const photoView = el('photo');
    const errorEl = el('error');
    // Nézetváltáskor a panel teteje látsszon, ne az előző nézet görgetése.
    const toTop = () => { const body = home && home.closest('.nb-panel-body'); if (body) body.scrollTop = 0; };
    const leftEl = el('left');
    const panel = el('panel');

    function showError(message) {
      if (!errorEl) return;
      errorEl.textContent = message || '';
      errorEl.hidden = !message;
      if (message && errorEl.offsetParent) errorEl.scrollIntoView({ block: 'nearest' });
    }

    function setBusy(busy, local) {
      state.busy = busy;
      if (busyBox) busyBox.hidden = !busy;
      const hint = el('busy-hint');
      if (hint) hint.hidden = !!local;
      if (panel) Array.from(panel.querySelectorAll('.nb-ai-view button, .nb-ai-view input, .nb-ai-view select, .nb-ai-view textarea')).forEach(node => { node.disabled = busy; });
      const cut = document.getElementById('nb-ai-cutout-selected');
      if (cut) cut.disabled = busy;
      if (busy) showError('');
      if (busy && busyBox && busyBox.offsetParent) busyBox.scrollIntoView({ block: 'nearest' });
    }

    function showLeft(left) {
      if (!leftEl) return;
      if (left !== undefined) leftEl.textContent = ai.leftText(left);
      // A háttértörlés nem fogyaszt a napi keretből.
      leftEl.hidden = !leftEl.textContent || (!!photoView && !photoView.hidden && state.tool === 'background');
    }

    let statusLoaded = false;
    function loadStatus() {
      if (statusLoaded) return;
      statusLoaded = true;
      ai.post('ai/status').then(data => showLeft(data.left)).catch(() => { statusLoaded = false; });
    }
    document.querySelectorAll('[data-nb-tool="ai"], [data-nb-tool-open="ai"]').forEach(btn => btn.addEventListener('click', loadStatus));

    function problem(err) {
      if (!err || !err.userMessage) console.error(err);
      const message = (err && err.userMessage) || 'Most nem sikerült. Próbáld újra később.';
      showError(message);
      if (err && err.code === 'nb_ai_quota') showLeft(0);
      // Zárt panelnél is kiderüljön, mi történt.
      if (!errorEl || !errorEl.offsetParent) studio.toast(message, 'error');
    }

    // --- Képkészítés -----------------------------------------------------------------
    function remember(job, meta) {
      try {
        if (job) window.sessionStorage.setItem(PENDING_KEY, JSON.stringify({ job, meta }));
        else window.sessionStorage.removeItem(PENDING_KEY);
      } catch (e) { /* tiltott tároló: csak az oldal újratöltését nem éli túl */ }
    }

    async function finish(job, meta, target) {
      const progress = ai.progress(el('bar'), el('stage'));
      try {
        const images = await ai.watch(job, progress.stage);
        const ready = [];
        for (const image of images) ready.push({ src: await ai.toDataUrl(image.url), ok: image.caption_ok, meta });
        // A képek már a böngészőben vannak, a szerveren nem kell tovább tárolni őket.
        ai.post('ai/release', { job }).catch(() => {});
        ready.forEach(addRecent);
        await place(ready[0], target);
        const badCaption = ready[0].ok === false;
        studio.toast(
          badCaption ? 'Elkészült, de nézd meg jól a feliratot, eltérhet attól, amit kértél.' : (ready.length > 1 ? 'Elkészült. A többi változatot az AI kép panelen találod.' : 'Elkészült, a terveden van.'),
          badCaption ? 'warning' : 'success',
          { duration: 7000 }
        );
        studio.closeTransientPanel();
      } finally {
        progress.stop();
      }
    }

    async function generate(params, meta) {
      if (state.busy) return;
      setBusy(true);
      const target = meta.target || null;
      const saved = { name: meta.name, tag: meta.tag };
      try {
        const made = await ai.post('ai/create', Object.assign({ context: 'designer' }, params));
        showLeft(made.left);
        remember(made.job, saved);
        await finish(made.job, saved, target);
      } catch (err) {
        problem(err);
      } finally {
        remember(null);
        setBusy(false);
      }
    }

    async function place(item, target) {
      if (target && await studio.replaceImageSource(target, item.src, { fit: true, name: item.meta.name, tag: item.meta.tag })) return;
      await studio.addGeneratedImage(item.src, item.meta.name, item.meta.tag);
    }

    function addRecent(item) {
      state.recent.unshift(item);
      state.recent = state.recent.slice(0, 8);
      const box = el('recent');
      const list = el('recent-list');
      if (!box || !list) return;
      list.textContent = '';
      state.recent.forEach((entry, index) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'nb-ai-recent-item';
        btn.setAttribute('aria-label', `${entry.meta.name}, ${index + 1}. kép: felteszem a tervre`);
        const img = document.createElement('img');
        img.src = entry.src;
        img.alt = '';
        btn.appendChild(img);
        btn.addEventListener('click', () => {
          studio.addGeneratedImage(entry.src, entry.meta.name, entry.meta.tag).then(() => studio.closeTransientPanel()).catch(() => studio.toast('Nem sikerült feltenni a képet.', 'error'));
        });
        list.appendChild(btn);
      });
      box.hidden = false;
    }

    const tone = () => studio.shirtTone() || 'dark';

    const makeBtn = el('make');
    if (makeBtn) {
      makeBtn.addEventListener('click', () => {
        const input = el('text');
        const text = input.value.trim();
        if (text.length < 3) {
          showError('Írd le pár szóval, mit szeretnél a pólóra.');
          input.focus();
          return;
        }
        generate({ tool: 'design', text, tone: tone() }, { name: 'AI-kép', tag: 'design:' + tone() });
      });
    }

    // --- Fényképes eszközök ------------------------------------------------------------

    function setPhoto(dataUrl, target) {
      state.photo = dataUrl;
      state.target = target || null;
      el('source').hidden = !dataUrl;
      el('dropzone').hidden = !!dataUrl;
      if (dataUrl) el('source-img').src = dataUrl;
      else el('source-img').removeAttribute('src');
      syncSelected();
    }

    /** A terven lévő kép is lehet forrás: a kijelölt, vagy ha csak egy van, az. */
    function candidate() {
      const images = studio.designImages();
      return studio.selectedImage() || (images.length === 1 ? images[0] : null);
    }

    function syncSelected() {
      const btn = el('use-selected');
      if (btn) btn.hidden = !!state.photo || !candidate();
    }

    function openPhotoTool(tool) {
      state.tool = tool;
      showError('');
      home.hidden = true;
      photoView.hidden = false;
      toTop();
      el('photo-title').textContent = TOOL_NAMES[tool];
      const local = tool === 'background';
      el('style-group').hidden = !PICK[tool];
      el('gift-fields').hidden = tool !== 'caricature';
      el('extra-fields').hidden = local;
      el('photo-make').firstElementChild.textContent = local ? 'Háttér törlése' : 'Elkészítem';
      if (PICK[tool]) renderStyles(tool);
      syncSelected();
      showLeft();
    }

    function renderStyles(kind) {
      const box = el('styles');
      el('style-title').textContent = PICK[kind][0];
      box.textContent = '';
      cfg.styles[kind].forEach(style => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'nb-ai-style';
        btn.setAttribute('aria-pressed', style.id === state.style[kind] ? 'true' : 'false');
        if (style.image) {
          const img = document.createElement('img');
          img.src = style.image;
          img.alt = '';
          img.loading = 'lazy';
          btn.appendChild(img);
        }
        const name = document.createElement('span');
        name.textContent = style.name;
        btn.appendChild(name);
        btn.addEventListener('click', () => {
          state.style[kind] = style.id;
          Array.from(box.children).forEach(other => other.setAttribute('aria-pressed', other === btn ? 'true' : 'false'));
        });
        box.appendChild(btn);
      });
    }

    let cutoutScript = null;
    function loadCutout() {
      if (window.NBCutout) return Promise.resolve();
      if (!cutoutScript) {
        cutoutScript = new Promise((resolve, reject) => {
          const script = document.createElement('script');
          script.src = cfg.cutout.script;
          script.onload = resolve;
          script.onerror = () => { cutoutScript = null; reject(ai.fail('Nem sikerült betölteni a háttértörlőt. Ellenőrizd az internetet, és próbáld újra.', 'network')); };
          document.head.appendChild(script);
        });
      }
      return cutoutScript;
    }

    async function cutBackground(source, target) {
      if (state.busy) return;
      setBusy(true, true);
      const progress = ai.progress(el('bar'), null);
      const stage = el('stage');
      if (stage) stage.textContent = 'Kivágjuk a hátteret…';
      // Zárt panelnél is látszódjon, hogy dolgozik: az első fotónál a modell letöltése is ide számít.
      const note = !busyBox || !busyBox.offsetParent ? studio.toast('Kivágjuk a hátteret, pár másodperc…', 'info', { duration: 60000 }) : null;
      try {
        await loadCutout();
        await new Promise(resolve => setTimeout(resolve, 60));
        const src = await window.NBCutout.run(source, cfg.cutout);
        const tag = target && target.__nb_ai ? target.__nb_ai : '';
        if (!(target && await studio.replaceImageSource(target, src, { fit: true, tag }))) await studio.addGeneratedImage(src, 'Kivágott kép', '');
        if (note) note.dismiss();
        studio.toast('Kész, a háttér eltűnt. A Visszavonás gombbal visszahozhatod.', 'success');
        studio.closeTransientPanel();
        return true;
      } catch (err) {
        if (note) note.dismiss();
        problem(err && err.userMessage ? err : ai.fail('A háttértörlés most nem sikerült. Próbáld újra.', 'cutout'));
        return false;
      } finally {
        progress.stop();
        setBusy(false);
      }
    }

    if (photoView) {
      document.querySelectorAll('[data-nb-ai-tool]').forEach(btn => btn.addEventListener('click', () => openPhotoTool(btn.dataset.nbAiTool)));
      el('back').addEventListener('click', () => { photoView.hidden = true; home.hidden = false; toTop(); showError(''); showLeft(); });
      el('file').addEventListener('change', async evt => {
        const file = evt.target.files && evt.target.files[0];
        evt.target.value = '';
        if (!file) return;
        showError('');
        try {
          if (state.tool === 'background') {
            // Itt az eredeti felbontás marad, mert ez a kép kerül a nyomatra.
            const url = URL.createObjectURL(file);
            const img = await ai.loadImage(url);
            state.original = img;
            setPhoto(url, null);
          } else {
            setPhoto(await ai.readPhoto(file), null);
          }
        } catch (err) {
          problem(err);
        }
      });
      el('source-change').addEventListener('click', () => el('file').click());
      el('use-selected').addEventListener('click', () => {
        const image = candidate();
        const source = imageElement(image);
        if (!source) return;
        state.original = source;
        setPhoto(ai.shrink(source, source.naturalWidth || source.width, source.naturalHeight || source.height), image);
      });
      el('photo-make').addEventListener('click', async () => {
        if (!state.photo) { showError('Válassz egy fotót.'); return; }
        const tool = state.tool;
        if (tool === 'background') {
          if (await cutBackground(state.original, state.target)) setPhoto('', null);
          return;
        }
        if (PICK[tool] && !state.style[tool]) { showError(PICK[tool][1]); return; }
        if (!el('consent').checked) { showError('A fotóhoz pipáld be a hozzájárulást.'); return; }
        const caricature = tool === 'caricature';
        await generate({
          tool,
          tone: tone(),
          photo: state.photo,
          consent: true,
          style: state.style[tool] || '',
          wish: el('wish').value.trim(),
          caption: el('caption').value.trim(),
          recipient: caricature ? el('recipient').value : '',
          occasion: caricature ? el('occasion').value : ''
        }, { name: TOOL_NAMES[tool], tag: 'photo:' + tone(), target: state.target });
        if (state.target) setPhoto(state.photo, null);
      });
    }

    const cutSelected = document.getElementById('nb-ai-cutout-selected');
    if (cutSelected) {
      cutSelected.addEventListener('click', () => {
        const image = studio.selectedImage();
        const source = imageElement(image);
        if (source) cutBackground(source, image);
      });
    }

    document.querySelectorAll('[data-nb-tool="ai"]').forEach(btn => btn.addEventListener('click', () => { if (photoView && !photoView.hidden) syncSelected(); }));

    // Ha közben újratöltődött az oldal, a már megrendelt kép nem vész el.
    try {
      const pending = JSON.parse(window.sessionStorage.getItem(PENDING_KEY) || 'null');
      if (pending && pending.job && pending.meta) {
        setBusy(true);
        studio.ready.then(() => finish(pending.job, pending.meta, null)).catch(problem).then(() => { remember(null); setBusy(false); });
      }
    } catch (e) { /* tiltott tároló */ }
  }
})();
