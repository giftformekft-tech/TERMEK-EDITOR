/**
 * AI ajándéktervező: egy képernyőn megadható válaszok, két kész minta, majd „Pólóra teszem”.
 * Három indulás: Segítsetek kitalálni / Leírom az ötletem / Fényképből.
 */
(function () {
  'use strict';
  const root = document.getElementById('nb-ai-gift');
  const ai = window.NBAI;
  const data = window.NB_AI_GIFT;
  if (!root || !ai || !data) return;
  const cfg = ai.cfg;
  const app = root.querySelector('[data-ng-app]');
  const quotaEl = root.querySelector('[data-ng-quota]');
  const privacyUrl = root.dataset.privacy || '';

  const STORE_KEY = 'nb_ai_gift_v1';
  const OTHER = '__egyeb';
  const PHOTO_TOOLS = { caricature: ['Karikatúra', 'Vicces, szerethető túlzás'], role: ['Vicces szerepek', 'Király, űrhajós, kalóz…'], cartoon: ['Rajzfilmfigura', 'Vidám rajzolt figura'], portrait: ['Portré', 'Művészi stílusokban'] };
  const photoTools = Object.keys(PHOTO_TOOLS).filter(tool => cfg.tools.indexOf(tool) !== -1);
  const VISIBLE_STYLES = 6;
  // Ezeknél a fotós eszközöknél a vevő egy képes listából választ, a többi kérdés elmarad: [állapotmező, cím, hiányzó választás].
  const PICK = { portrait: ['photoStyle', 'Stílus', 'Válassz stílust.'], role: ['photoRole', 'Kinek a bőrébe bújjon?', 'Válassz figurát.'] };

  const esc = value => String(value === null || value === undefined ? '' : value).replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));

  const fresh = () => ({
    v: 1, at: Date.now(), step: 'form', tab: 'help', read: false,
    recipient: '', topic: '', topicText: '', occasion: '', style: (cfg.styles.gift[0] || {}).id || '', caption: '', ownCaption: false, wish: '',
    tone: 'dark', text: '', shift: 0, photoTool: photoTools[0] || '', photoStyle: (cfg.styles.portrait[0] || {}).id || '', photoRole: (cfg.styles.role[0] || {}).id || '',
    jobs: [], sel: [0, 0], pending: null
  });
  let S = fresh();
  // A fotó csak a lap memóriájában él, a böngésző tárolójába nem kerül.
  let photo = '';
  let consent = false;
  let quota = { left: undefined, limit: undefined, member: false };
  let allStyles = false;
  let message = '';
  let missing = false;
  let progress = null;

  // --- Állapot megőrzése ------------------------------------------------------
  function save() {
    try { window.localStorage.setItem(STORE_KEY, JSON.stringify(S)); } catch (e) { /* tiltott tároló */ }
  }

  function load() {
    try {
      const stored = JSON.parse(window.localStorage.getItem(STORE_KEY) || 'null');
      if (!stored || stored.v !== 1) return;
      S = Object.assign(fresh(), stored);
      const limit = Date.now() - cfg.keep_hours * 3600 * 1000;
      S.jobs = (S.jobs || []).filter(job => job.at > limit);
      if (S.pending && S.pending.at < limit) S.pending = null;
      if (!S.jobs[S.sel[0]] || !S.jobs[S.sel[0]].images[S.sel[1]]) S.sel = [0, 0];
      if (S.step === 'busy' || (S.step === 'result' && !S.jobs.length)) S.step = S.jobs.length ? 'result' : 'form';
      if (S.tab === 'photo' && !photoTools.length) S.tab = 'help';
    } catch (e) {
      S = fresh();
    }
  }

  // --- Adatok -------------------------------------------------------------------
  const topicOf = () => data.topics.find(topic => topic.name === S.topic);
  const topicName = () => (S.topic === OTHER ? S.topicText.trim() : S.topic);
  const styleOf = (kind, id) => cfg.styles[kind].find(style => style.id === id);

  /** Anyák napja csak nőnek, apák napja csak férfinak szól. */
  function occasions() {
    const who = S.recipient.toLowerCase();
    return data.occasions.filter(name => {
      const occasion = name.toLowerCase();
      if (!who) return true;
      if (occasion.indexOf('anyák') === 0) return /any|mam|dédi|feles/.test(who);
      if (occasion.indexOf('apák') === 0) return /ap[aáo]|pap|dédi|férj/.test(who);
      return true;
    });
  }

  function captions() {
    const topic = topicOf();
    if (!topic) return [];
    const recipient = data.recipients.find(item => item.name === S.recipient);
    const call = recipient ? recipient.call : '';
    return topic.captions
      .filter(text => call || text.indexOf('{ki}') === -1)
      .map(text => text.replace('{ki}', call))
      .concat(topic.group === 'Munka' ? ['Ez nem munka, ez hivatás'] : ['Ez nem hobbi, ez életforma', 'Hétvégére születtem']);
  }

  function suggest() {
    if (S.ownCaption) return;
    const list = captions();
    S.caption = S.tab === 'photo' ? S.caption : (list[(S.shift * 3) % Math.max(1, list.length)] || '');
  }

  // --- Képernyőrészek --------------------------------------------------------------
  const SHIRT = '<svg viewBox="0 0 480 520" aria-hidden="true" focusable="false"><path d="M165 30 60 75 14 205l88 34 24-52-8 312q122 22 244 0l-8-312 24 52 88-34-46-130L315 30q-75 48-150 0Z"/><path class="ng-tee-seam" d="M165 30q75 86 150 0M126 187l6-62M354 187l-6-62"/></svg>';
  const tee = (src, tone, alt) => `<span class="ng-tee ng-tee--${tone === 'light' ? 'light' : 'dark'}">${SHIRT}${src ? `<img src="${esc(src)}" alt="${esc(alt || '')}">` : ''}</span>`;

  const option = (value, label, current) => `<option value="${esc(value)}"${current === value ? ' selected' : ''}>${esc(label)}</option>`;
  const select = (key, label, placeholder, body, required) => `<label class="ng-field${missing && required && !S[key] ? ' is-missing' : ''}"><span>${label}</span><select data-ng-key="${key}" id="ng-${key}"><option value="">${placeholder}</option>${body}</select></label>`;

  function whoFields(required) {
    const topics = group => data.topics.filter(topic => topic.group === group).map(topic => option(topic.name, topic.name, S.topic)).join('');
    return `<div class="ng-three">
      ${select('recipient', 'Kinek lesz?', required ? 'Válassz' : 'Mindegy', data.recipients.map(item => option(item.name, item.name, S.recipient)).join(''), required)}
      ${select('topic', 'Hobbi vagy munka', required ? 'Válassz' : 'Mindegy', `<optgroup label="Hobbi">${topics('Hobbi')}</optgroup><optgroup label="Munka">${topics('Munka')}</optgroup>${option(OTHER, 'Egyéb, beírom', S.topic)}`, required)}
      ${select('occasion', 'Alkalom', 'Csak úgy', occasions().map(name => option(name, name, S.occasion)).join(''))}
    </div>${S.topic === OTHER ? `<label class="ng-field${missing && !S.topicText.trim() ? ' is-missing' : ''}"><span>Mi a hobbija vagy a munkája?</span><input type="text" id="ng-topicText" data-ng-key="topicText" maxlength="40" value="${esc(S.topicText)}" placeholder="Pl. méhészkedés"></label>` : ''}`;
  }

  function styleCards(kind, current, action) {
    const list = cfg.styles[kind];
    const index = list.findIndex(style => style.id === current);
    // A figurákból kevés van, azok mind látszanak.
    const open = allStyles || kind === 'role' || index >= VISIBLE_STYLES;
    const cards = list.slice(0, open ? list.length : VISIBLE_STYLES).map(style => `<button type="button" class="ng-style" data-ng-act="${action}" data-id="${esc(style.id)}" aria-pressed="${style.id === current}">${style.image ? `<img src="${esc(style.image)}" alt="" loading="lazy">` : ''}<span>${esc(style.name)}</span></button>`).join('');
    return `<div class="ng-styles">${cards}</div>${open || list.length <= VISIBLE_STYLES ? '' : '<button type="button" class="ng-link" data-ng-act="all">Több stílus</button>'}`;
  }

  function exactLine() {
    const caption = S.caption.trim();
    if (caption) return `Pontosan ezt írjuk rá: <b>„${esc(caption)}”</b>`;
    const style = S.tab === 'photo' ? null : styleOf('gift', S.style);
    if (style && style.caption) return 'Ehhez a stílushoz írj feliratot.';
    return 'Felirat nélkül készül.';
  }

  function captionField() {
    const list = captions();
    const start = list.length ? (S.shift * 3) % list.length : 0;
    const shown = list.concat(list).slice(start, start + Math.min(3, list.length));
    return `<label class="ng-field"><span>Felirat${S.tab === 'photo' ? ' (nem kötelező)' : ''}</span><input type="text" id="ng-caption" data-ng-key="caption" maxlength="60" value="${esc(S.caption)}" placeholder="${list.length ? 'Felirat nélkül' : 'Írd be, vagy hagyd üresen'}"></label>
      ${list.length ? `<div class="ng-row">${shown.map(text => `<button type="button" class="ng-chip" data-ng-act="caption" data-text="${esc(text)}" aria-pressed="${S.caption === text}">${esc(text)}</button>`).join('')}${list.length > 3 ? '<button type="button" class="ng-link" data-ng-act="more">Mást ajánlj</button>' : ''}</div>` : ''}`;
  }

  const toneField = () => `<fieldset class="ng-tone"><legend>Milyen pólóra?</legend>${[['dark', 'Sötét'], ['light', 'Világos']].map(([key, label]) => `<button type="button" data-ng-act="tone" data-id="${key}" aria-pressed="${S.tone === key}"><i class="ng-dot ng-dot--${key}"></i>${label}</button>`).join('')}</fieldset>`;

  const notice = () => (message ? `<p class="ng-note" role="alert" data-ng-note>${esc(message)}</p>` : '');

  const makeRow = () => `${notice()}<div class="ng-end"><button type="button" class="ng-btn" data-ng-act="make">Elkészítem a mintát</button><p class="ng-muted" data-ng-exact>${exactLine()}</p></div>`;

  function helpForm() {
    return `${S.read ? '<h2 tabindex="-1">Így értettem, jó lesz?</h2>' : ''}${whoFields(true)}
      <h3>Stílus</h3>${styleCards('gift', S.style, 'style')}
      ${captionField()}
      ${S.read || S.wish ? `<label class="ng-field"><span>Mi legyen még a képen? (nem kötelező)</span><input type="text" id="ng-wish" data-ng-key="wish" maxlength="200" value="${esc(S.wish)}"></label>` : ''}
      ${toneField()}${makeRow()}
      ${photoTools.length ? '<p class="ng-muted ng-tip">Van róla egy jó fényképed? <button type="button" class="ng-link" data-ng-act="tab" data-id="photo">Készítsünk abból mintát</button></p>' : ''}`;
  }

  function writeForm() {
    return `<label class="ng-field"><span>Írd le, milyen pólót szeretnél</span><textarea id="ng-text" data-ng-key="text" rows="5" maxlength="500" placeholder="Kinek lesz, mit szeret, milyen stílus tetszene?">${esc(S.text)}</textarea></label>
      <p class="ng-muted">Például: „Apukám imád horgászni. Valami retrós, naplementés pólót szeretnék neki a születésnapjára.”</p>
      ${notice()}<div class="ng-end"><button type="button" class="ng-btn" data-ng-act="understand">Tovább</button></div>`;
  }

  function photoForm() {
    const pick = PICK[S.photoTool];
    return `<div class="ng-photo">${photo ? `<img src="${photo}" alt="A kiválasztott fotó">` : ''}<label class="ng-file${photo ? ' ng-file--small' : ''}"><input type="file" id="ng-file" accept="image/jpeg,image/png,image/webp"><b>${photo ? 'Másik fotó' : 'Fotó kiválasztása'}</b>${photo ? '' : '<small>Szemből készült, éles képpel lesz a legjobb.</small>'}</label></div>
      <h3>Mi legyen belőle?</h3>
      <div class="ng-kinds${photoTools.length === 4 ? ' ng-kinds--pairs' : ''}">${photoTools.map(tool => `<button type="button" class="ng-kind" data-ng-act="kind" data-id="${tool}" aria-pressed="${S.photoTool === tool}">${cfg.tool_images[tool] ? `<img src="${esc(cfg.tool_images[tool])}" alt="">` : ''}<span><b>${PHOTO_TOOLS[tool][0]}</b><small>${PHOTO_TOOLS[tool][1]}</small></span></button>`).join('')}</div>
      ${pick ? `<h3>${pick[1]}</h3>${styleCards(S.photoTool, S[pick[0]], pick[0])}` : whoFields(false)}
      ${captionField()}${toneField()}
      <label class="ng-check"><input type="checkbox" id="ng-consent"${consent ? ' checked' : ''}><span>Hozzájárulok, hogy a fotót a minta elkészítéséhez az OpenAI feldolgozza. Ha gyerek van rajta, a szülője is beleegyezett. A fotót utána töröljük.${privacyUrl ? ` <a href="${esc(privacyUrl)}" target="_blank" rel="noopener">Adatkezelés</a>` : ''}</span></label>
      ${makeRow()}`;
  }

  function samplePreview() {
    const pick = PICK[S.photoTool];
    if (S.tab === 'photo' && !pick) return tee(cfg.tool_images[S.photoTool] || '', S.tone, '');
    const style = S.tab === 'photo' ? styleOf(S.photoTool, S[pick[0]]) : styleOf('gift', S.style);
    if (!style) return tee('', S.tone, '');
    return tee((S.tone === 'light' && style.light) || style.image, S.tone, '');
  }

  const countWord = n => ['', 'Egy', 'Két', 'Három', 'Négy'][n] || n;

  const views = {
    form() {
      const tabs = [['help', 'Segítsetek kitalálni!'], ['write', 'Leírom az ötletem!']].concat(photoTools.length ? [['photo', 'Fényképből']] : []);
      const body = S.tab === 'write' ? writeForm() : S.tab === 'photo' ? photoForm() : helpForm();
      return `<div class="ng-top"><h1 tabindex="-1">Egyedi póló, ami róla szól</h1>${S.jobs.length ? '<button type="button" class="ng-link" data-ng-act="results">Vissza a mintáimhoz</button>' : ''}</div>
        <div class="ng-work"><section class="ng-panel"><div class="ng-tabs">${tabs.map(([key, label]) => `<button type="button" data-ng-act="tab" data-id="${key}" aria-pressed="${S.tab === key}">${label}</button>`).join('')}</div>${body}</section>
        <aside class="ng-look">${samplePreview()}<p class="ng-muted">Stílusminta. A tiéd egyedi lesz.</p></aside></div>`;
    },
    busy: () => `<section class="ng-panel ng-wait"><h2 tabindex="-1">Készül a mintád</h2><div class="ng-bar"><i data-ng-bar></i></div><p role="status"><b data-ng-stage>Rajzoljuk a mintát…</b></p><p class="ng-muted">Ez 1–2 perc. Ha közben bezárod az oldalt, akkor is elkészül, itt megtalálod.</p></section>`,
    result() {
      const [jobIndex, imageIndex] = S.sel;
      const job = S.jobs[jobIndex];
      const older = S.jobs.map((entry, index) => ({ entry, index })).filter(item => item.index !== jobIndex);
      const badCaption = job.images[imageIndex] && job.images[imageIndex].caption_ok === false;
      return `<section class="ng-panel"><h2 tabindex="-1">${job.images.length > 1 ? 'Melyik tetszik?' : 'Elkészült a mintád'}</h2>
        <div class="ng-tees">${job.images.map((image, index) => `<button type="button" class="ng-card" data-ng-act="pick" data-job="${jobIndex}" data-i="${index}" aria-pressed="${index === imageIndex}">${tee(image.preview, job.tone, `${index + 1}. minta`)}<span>${index === imageIndex ? 'Kiválasztva' : 'Ezt választom'}</span></button>`).join('')}</div>
        ${badCaption ? '<p class="ng-note">Nézd meg jól a feliratot, mert eltérhet attól, amit kértél. Ha nem jó, kérj másikat.</p>' : ''}${notice()}
        <div class="ng-end ng-end--center"><button type="button" class="ng-btn" data-ng-act="use">Pólóra teszem</button><button type="button" class="ng-btn ng-btn--line" data-ng-act="again">${countWord(data.variants)} másikat kérek</button><button type="button" class="ng-link" data-ng-act="edit">Módosítok rajta</button></div>
        ${older.length ? `<h3>Korábbi mintáid</h3><div class="ng-older">${older.map(({ entry, index }) => entry.images.map((image, i) => `<button type="button" data-ng-act="pick" data-job="${index}" data-i="${i}" aria-label="Korábbi minta">${tee(image.preview, entry.tone, '')}</button>`).join('')).join('')}</div>` : ''}
        <p class="ng-muted ng-tip">A mintáid ${cfg.keep_hours} óráig maradnak meg. Amelyiket a pólóra teszed, az a terveddel együtt megmarad.</p></section>`;
    },
    quota: () => `<section class="ng-panel"><h2 tabindex="-1">${quota.left > 0 ? `Ma már csak ${quota.left} képed maradt` : 'Mára elfogytak az ingyenes képeid'}</h2>
      <p>${quota.member ? 'Holnap újra készíthetsz mintát.' : 'Jelentkezz be, és ma még készíthetsz mintát. A bejelentkezés új lapon nyílik, utána gyere vissza ide.'} ${S.jobs.length ? 'Az eddigi mintáid megmaradnak.' : ''}</p>
      <div class="ng-end">${quota.member ? '' : `<a class="ng-btn" href="${esc(cfg.login_url)}" target="_blank" rel="noopener">Bejelentkezem</a>`}${S.jobs.length ? '<button type="button" class="ng-btn ng-btn--line" data-ng-act="results">Vissza a mintáimhoz</button>' : ''}${cfg.ready_url ? `<a class="ng-btn ng-btn--line" href="${esc(cfg.ready_url)}">Kész mintákat nézek</a>` : ''}<button type="button" class="ng-link" data-ng-act="form">Vissza az űrlaphoz</button></div></section>`
  };

  function draw(focusHeading) {
    app.innerHTML = views[S.step]();
    quotaEl.textContent = ai.leftText(quota.left);
    save();
    if (focusHeading) {
      const top = root.getBoundingClientRect().top;
      if (top < 0 || top > window.innerHeight * 0.6) root.scrollIntoView({ block: 'start' });
      const heading = app.querySelector('h1, h2');
      if (heading) heading.focus({ preventScroll: true });
    }
  }

  function go(step) {
    S.step = step;
    message = '';
    missing = false;
    draw(true);
  }

  function say(text) {
    message = text;
    draw();
    const target = app.querySelector('.is-missing, [data-ng-note]');
    if (target) target.scrollIntoView({ block: 'center', behavior: 'smooth' });
  }

  // --- Képkészítés ------------------------------------------------------------------
  function request() {
    const base = { context: 'gift', tone: S.tone, caption: S.caption.trim() };
    if (S.tab === 'photo') {
      const pick = PICK[S.photoTool];
      const plain = !!pick;
      return Object.assign(base, { tool: S.photoTool, style: pick ? S[pick[0]] : '', recipient: plain ? '' : S.recipient, topic: plain ? '' : topicName(), occasion: plain ? '' : S.occasion });
    }
    return Object.assign(base, { tool: 'gift', recipient: S.recipient, topic: topicName(), occasion: S.occasion, style: S.style, wish: S.wish.trim() });
  }

  /** Az űrlap válaszai, hogy a „Módosítok rajta” pontosan ide térjen vissza. */
  const answers = () => ({ tab: S.tab, recipient: S.recipient, topic: S.topic, topicText: S.topicText, occasion: S.occasion, style: S.style, caption: S.caption, wish: S.wish, tone: S.tone, photoTool: S.photoTool, photoStyle: S.photoStyle, photoRole: S.photoRole });

  async function make(params, form) {
    const withPhoto = params.tool !== 'gift';
    go('busy');
    try {
      const made = await ai.post('ai/create', withPhoto ? Object.assign({}, params, { photo, consent }) : params);
      quota.left = made.left;
      S.pending = { job: made.job, params, form, at: Date.now() };
      save();
      await follow();
    } catch (err) {
      stopped(err);
    }
  }

  async function follow() {
    const pending = S.pending;
    if (S.step !== 'busy') go('busy');
    if (progress) progress.stop();
    progress = ai.progress(app.querySelector('[data-ng-bar]'), app.querySelector('[data-ng-stage]'));
    try {
      const images = await ai.watch(pending.job, progress.stage);
      S.jobs.unshift({ job: pending.job, images, tone: pending.params.tone, params: pending.params, form: pending.form, at: Date.now() });
      // A legutóbbi három kérés képei maradnak kéznél, a régebbieket azonnal töröljük.
      S.jobs.splice(3).forEach(old => ai.post('ai/release', { job: old.job }).catch(() => {}));
      S.sel = [0, 0];
      S.pending = null;
      go('result');
    } finally {
      progress.stop();
    }
  }

  function stopped(err) {
    if (!err || !err.userMessage) console.error(err);
    // Hálózati hibánál a kép közben elkészülhet, ezért a feladatot nem felejtjük el.
    if (!err || err.code !== 'network') S.pending = null;
    if (err && err.code === 'nb_ai_quota') {
      quota.left = err.data.left || 0;
      quota.member = !!err.data.member;
      go('quota');
      return;
    }
    go('form');
    say((err && err.userMessage) || 'Most nem sikerült. Próbáld újra később.');
  }

  async function understand(button) {
    if (S.text.trim().length < 10) { say('Írd le pár szóval, kinek lesz, és mit szeret.'); return; }
    button.disabled = true;
    button.textContent = 'Értelmezzük…';
    try {
      const fields = await ai.post('ai/understand', { text: S.text });
      Object.assign(S, {
        tab: 'help', read: true, recipient: fields.recipient, occasion: fields.occasion, wish: fields.wish, shift: 0,
        topic: fields.topic || (fields.topic_text ? OTHER : ''), topicText: fields.topic ? '' : fields.topic_text,
        style: fields.style || S.style, caption: fields.caption, ownCaption: !!fields.caption
      });
      if (occasions().indexOf(S.occasion) === -1) S.occasion = '';
      suggest();
      message = '';
      missing = !S.recipient || !topicName();
      draw(true);
    } catch (err) {
      say((err && err.userMessage) || 'Ezt most nem sikerült értelmezni. Próbáld újra, vagy válassz a listákból.');
    }
  }

  const actions = {
    tab(btn) {
      S.tab = btn.dataset.id;
      S.read = false;
      message = '';
      missing = false;
      allStyles = false;
      if (S.tab !== 'photo') suggest();
      else if (!S.ownCaption) S.caption = '';
      draw();
    },
    style(btn) { S.style = btn.dataset.id; message = ''; draw(); focusStyle(btn); },
    photoStyle(btn) { S.photoStyle = btn.dataset.id; message = ''; draw(); focusStyle(btn); },
    photoRole(btn) { S.photoRole = btn.dataset.id; message = ''; draw(); focusStyle(btn); },
    all() { allStyles = true; draw(); },
    kind(btn) { S.photoTool = btn.dataset.id; message = ''; draw(); },
    tone(btn) { S.tone = btn.dataset.id; draw(); },
    caption(btn) { S.caption = btn.dataset.text; S.ownCaption = true; message = ''; draw(); },
    more() { S.shift += 1; S.ownCaption = false; if (S.tab !== 'photo') suggest(); draw(); },
    understand,
    make() {
      const isPhoto = S.tab === 'photo';
      if (isPhoto) {
        if (!photo) { say('Válassz egy fotót.'); return; }
        const pick = PICK[S.photoTool];
        if (pick && !styleOf(S.photoTool, S[pick[0]])) { say(pick[2]); return; }
        if (!consent) { say('A fotóhoz pipáld be a hozzájárulást.'); return; }
      } else {
        if (!S.recipient || !topicName()) { missing = true; say('Még azt add meg, kinek lesz, és mi a hobbija vagy a munkája.'); return; }
        const style = styleOf('gift', S.style);
        if (!style) { say('Válassz stílust.'); return; }
        if (style.caption && !S.caption.trim()) { say('Ehhez a stílushoz kell felirat. Válassz egyet, vagy írj sajátot.'); return; }
      }
      make(request(), answers());
    },
    pick(btn) { S.sel = [Number(btn.dataset.job), Number(btn.dataset.i)]; draw(); },
    again() {
      const job = S.jobs[S.sel[0]];
      if (job.params.tool !== 'gift' && !photo) {
        // Oldalfrissítés után a fotó már nincs meg.
        Object.assign(S, job.form, { ownCaption: true, read: false });
        go('form');
        say('Ehhez válaszd ki újra a fotót.');
        return;
      }
      make(job.params, job.form);
    },
    edit() {
      Object.assign(S, S.jobs[S.sel[0]].form, { ownCaption: true, read: false });
      go('form');
    },
    use() {
      const job = S.jobs[S.sel[0]];
      try {
        window.sessionStorage.setItem('nb_ai_handover', JSON.stringify({ url: job.images[S.sel[1]].url, tone: job.tone, at: Date.now() }));
        window.sessionStorage.setItem('nb_ai_from_gift', '1');
      } catch (e) {
        say('A böngésződ nem engedi átadni a mintát. Kapcsold ki a privát módot, és próbáld újra.');
        return;
      }
      save();
      window.location.href = cfg.designer_url;
    },
    results() { go(S.jobs.length ? 'result' : 'form'); },
    form() { go('form'); }
  };

  function focusStyle(btn) {
    const same = app.querySelector(`[data-ng-act="${btn.dataset.ngAct}"][data-id="${btn.dataset.id}"]`);
    if (same) same.focus({ preventScroll: true });
  }

  app.addEventListener('click', evt => {
    const btn = evt.target.closest('[data-ng-act]');
    if (btn && !btn.disabled && actions[btn.dataset.ngAct]) actions[btn.dataset.ngAct](btn);
  });

  app.addEventListener('input', evt => {
    const key = evt.target.dataset.ngKey;
    if (!key || evt.target.tagName === 'SELECT') return;
    S[key] = evt.target.value;
    if (key === 'caption') {
      S.ownCaption = !!S.caption.trim();
      const line = app.querySelector('[data-ng-exact]');
      if (line) line.innerHTML = exactLine();
    }
    save();
  });

  app.addEventListener('change', async evt => {
    const target = evt.target;
    if (target.id === 'ng-consent') { consent = target.checked; return; }
    if (target.id === 'ng-file') {
      const file = target.files && target.files[0];
      if (!file) return;
      try {
        photo = await ai.readPhoto(file);
        message = '';
        draw();
      } catch (err) {
        say(err.userMessage || 'Ezt a fotót nem sikerült megnyitni.');
      }
      return;
    }
    if (target.tagName !== 'SELECT') return;
    const key = target.dataset.ngKey;
    S[key] = target.value;
    message = '';
    if (key === 'recipient' && occasions().indexOf(S.occasion) === -1) S.occasion = '';
    if (key === 'topic') S.shift = 0;
    if (key !== 'occasion') suggest();
    draw();
    const same = document.getElementById(key === 'topic' && S.topic === OTHER ? 'ng-topicText' : target.id);
    if (same) same.focus({ preventScroll: true });
  });

  function loadQuota() {
    ai.post('ai/status').then(status => {
      quota = status;
      quotaEl.textContent = ai.leftText(quota.left);
      if (S.step === 'quota' && (quota.left === null || quota.left >= data.variants)) go('form');
    }).catch(() => {});
  }

  load();
  if (window.location.hash === '#mintak' && S.jobs.length && !S.pending) S.step = 'result';
  if (S.pending) {
    S.step = 'busy';
    draw();
    follow().catch(stopped);
  } else {
    draw();
  }
  loadQuota();
  // Bejelentkezés után, a lapra visszatérve frissül a keret.
  document.addEventListener('visibilitychange', () => { if (!document.hidden && S.step === 'quota') loadQuota(); });
  // A böngésző Vissza gombjával visszatérve is a friss állapot látszódjon.
  window.addEventListener('pageshow', evt => { if (evt.persisted) { load(); draw(); } });
})();
