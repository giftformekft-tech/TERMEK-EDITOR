/**
 * Háttér törlése a vevő böngészőjében. A kép nem kerül a szerverre, és nincs képenkénti díja.
 *  – Egyszínű háttérnél (logó, matrica) a széltől induló színkitöltés ad éles kontúrt.
 *  – Fotónál az U²-Net kis változata keresi meg a főszereplőt; a modell csak ekkor töltődik le.
 */
(function () {
  'use strict';
  if (window.NBCutout) return;

  const MAX_EDGE = 3000;
  let modelPromise = null;

  function userError(message) {
    const err = new Error('cutout');
    err.userMessage = message;
    return err;
  }

  function loadScript(url) {
    return new Promise((resolve, reject) => {
      const el = document.createElement('script');
      el.src = url;
      el.onload = resolve;
      el.onerror = () => reject(new Error('script'));
      document.head.appendChild(el);
    });
  }

  /** 16 bites lebegőpontos számok 32 bitesre. */
  function decodeHalf(buffer) {
    const source = new Uint16Array(buffer);
    const out = new Float32Array(source.length);
    for (let i = 0; i < source.length; i++) {
      const h = source[i];
      const exp = (h >> 10) & 31;
      const frac = h & 1023;
      const value = exp === 0 ? frac / 16777216 : (1 + frac / 1024) * Math.pow(2, exp - 15);
      out[i] = h & 32768 ? -value : value;
    }
    return out;
  }

  async function loadModel(paths) {
    if (!window.tf) await loadScript(paths.tf);
    const tf = window.tf;
    // A felszabadított textúrákat ne tartsa meg: telefonon kevés a videómemória.
    tf.env().set('WEBGL_DELETE_TEXTURE_THRESHOLD', 0);
    await tf.ready();
    if (tf.getBackend() === 'cpu') throw userError('Ez a böngésző nem tudja letörölni a fotó hátterét. Próbáld Chrome-ban vagy másik készüléken.');
    const [graph, buffer] = await Promise.all([
      fetch(paths.model + 'model.json').then(res => { if (!res.ok) throw new Error('model'); return res.json(); }),
      fetch(paths.model + 'weights.bin').then(res => { if (!res.ok) throw new Error('weights'); return res.arrayBuffer(); })
    ]);
    const weights = decodeHalf(buffer);
    graph.ops.forEach(op => {
      if (op.t !== 'conv') return;
      const size = op.s[0] * op.s[1] * op.s[2] * op.s[3];
      op.kernel = tf.tensor4d(weights.subarray(op.w, op.w + size), op.s);
      op.bias = tf.tensor1d(weights.subarray(op.w + size, op.w + size + op.s[3]));
    });
    // Mikor használjuk utoljára az egyes rétegeket: utána azonnal felszabadítjuk, telefonon kevés a memória.
    const last = {};
    graph.ops.forEach((op, index) => op.i.concat(op.like || []).forEach(name => { last[name] = index; }));
    graph.free = graph.ops.map((op, index) => Object.keys(last).filter(name => last[name] === index));
    return graph;
  }

  function runModel(graph, input) {
    const tf = window.tf;
    const values = {};
    values[graph.input] = input;
    graph.ops.forEach((op, index) => {
      const x = values[op.i[0]];
      let y;
      if (op.t === 'conv') {
        y = tf.tidy(() => tf.add(tf.conv2d(x, op.kernel, 1, 'same', 'NHWC', op.d), op.bias));
      } else if (op.t === 'relu') y = tf.relu(x);
      else if (op.t === 'pool') y = tf.maxPool(x, 2, 2, 'same');
      else if (op.t === 'resize') y = tf.image.resizeBilinear(x, values[op.like].shape.slice(1, 3), false, true);
      else if (op.t === 'concat') y = tf.concat(op.i.map(name => values[name]), 3);
      else if (op.t === 'add') y = tf.add(x, values[op.i[1]]);
      else y = tf.sigmoid(x);
      values[op.o] = y;
      graph.free[index].forEach(name => {
        if (name !== graph.output && values[name]) { values[name].dispose(); delete values[name]; }
      });
    });
    return values[graph.output];
  }

  function canvasOf(width, height) {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    return canvas;
  }

  function hasTransparency(pixels) {
    let clear = 0;
    for (let i = 3; i < pixels.length; i += 16) if (pixels[i] < 200) clear += 1;
    return clear > pixels.length / 16 * 0.02;
  }

  /** A háttér színe, ha a kép széle szinte végig egyszínű; különben null. */
  function flatBackground(pixels, w, h) {
    const samples = [];
    const step = Math.max(1, Math.floor((w + h) / 400));
    const take = (x, y) => { const i = (y * w + x) * 4; samples.push([pixels[i], pixels[i + 1], pixels[i + 2]]); };
    for (let x = 0; x < w; x += step) { take(x, 0); take(x, h - 1); }
    for (let y = 0; y < h; y += step) { take(0, y); take(w - 1, y); }
    const middle = [0, 1, 2].map(ch => samples.map(s => s[ch]).sort((a, b) => a - b)[samples.length >> 1]);
    const near = samples.filter(s => Math.hypot(s[0] - middle[0], s[1] - middle[1], s[2] - middle[2]) < 14).length;
    return near / samples.length > 0.96 ? middle : null;
  }

  /** Színkitöltés a széltől befelé, a peremen lágy átmenettel és a háttérszín kivonásával. */
  function removeFlat(image, bg) {
    const { data, width: w, height: h } = image;
    const HARD = 34;
    const SOFT = 110;
    const distance = i => Math.hypot(data[i * 4] - bg[0], data[i * 4 + 1] - bg[1], data[i * 4 + 2] - bg[2]);
    const state = new Uint8Array(w * h);
    const stack = new Int32Array(w * h);
    let top = 0;
    const push = i => { if (!state[i] && distance(i) < HARD) { state[i] = 1; stack[top++] = i; } };
    for (let x = 0; x < w; x++) { push(x); push((h - 1) * w + x); }
    for (let y = 0; y < h; y++) { push(y * w); push(y * w + w - 1); }
    while (top) {
      const i = stack[--top];
      const x = i % w;
      if (x > 0) push(i - 1);
      if (x < w - 1) push(i + 1);
      if (i >= w) push(i - w);
      if (i < w * (h - 1)) push(i + w);
    }
    let removed = 0;
    const edge = [];
    for (let i = 0; i < state.length; i++) {
      if (state[i]) { data[i * 4 + 3] = 0; removed += 1; continue; }
      const x = i % w;
      if ((x > 0 && state[i - 1]) || (x < w - 1 && state[i + 1]) || (i >= w && state[i - w]) || (i < w * (h - 1) && state[i + w])) edge.push(i);
    }
    edge.forEach(i => {
      const alpha = Math.min(1, Math.max(0.05, (distance(i) - HARD * 0.5) / (SOFT - HARD * 0.5)));
      if (alpha >= 1) return;
      for (let ch = 0; ch < 3; ch++) {
        const p = i * 4 + ch;
        data[p] = Math.max(0, Math.min(255, (data[p] - (1 - alpha) * bg[ch]) / alpha));
      }
      data[i * 4 + 3] = Math.round(alpha * 255);
    });
    return removed / state.length;
  }

  function boxMean(src, w, h, r) {
    const tmp = new Float32Array(w * h);
    const out = new Float32Array(w * h);
    for (let y = 0; y < h; y++) {
      let sum = 0;
      for (let x = -r; x < w; x++) {
        if (x + r < w) sum += src[y * w + x + r];
        if (x - r - 1 >= 0) sum -= src[y * w + x - r - 1];
        if (x >= 0) tmp[y * w + x] = sum / (Math.min(w - 1, x + r) - Math.max(0, x - r) + 1);
      }
    }
    for (let x = 0; x < w; x++) {
      let sum = 0;
      for (let y = -r; y < h; y++) {
        if (y + r < h) sum += tmp[(y + r) * w + x];
        if (y - r - 1 >= 0) sum -= tmp[(y - r - 1) * w + x];
        if (y >= 0) out[y * w + x] = sum / (Math.min(h - 1, y + r) - Math.max(0, y - r) + 1);
      }
    }
    return out;
  }

  /** Vezetett szűrő: a durva maszk szélét a kép valódi éleihez igazítja. */
  function guided(gray, mask, w, h, r, eps) {
    const mul = (a, b) => { const o = new Float32Array(a.length); for (let i = 0; i < o.length; i++) o[i] = a[i] * b[i]; return o; };
    const mI = boxMean(gray, w, h, r);
    const mP = boxMean(mask, w, h, r);
    const mII = boxMean(mul(gray, gray), w, h, r);
    const mIP = boxMean(mul(gray, mask), w, h, r);
    const a = new Float32Array(w * h);
    const b = new Float32Array(w * h);
    for (let i = 0; i < a.length; i++) {
      a[i] = (mIP[i] - mI[i] * mP[i]) / (mII[i] - mI[i] * mI[i] + eps);
      b[i] = mP[i] - a[i] * mI[i];
    }
    const mA = boxMean(a, w, h, r);
    const mB = boxMean(b, w, h, r);
    const out = new Float32Array(w * h);
    for (let i = 0; i < out.length; i++) out[i] = mA[i] * gray[i] + mB[i];
    return out;
  }

  async function removePhoto(source, image, paths) {
    if (!modelPromise) modelPromise = loadModel(paths).catch(err => { modelPromise = null; throw err; });
    const graph = await modelPromise;
    const tf = window.tf;
    const size = graph.size;
    const small = canvasOf(size, size);
    small.getContext('2d').drawImage(source, 0, 0, size, size);
    const input = tf.tidy(() => {
      const x = tf.browser.fromPixels(small).toFloat();
      return x.div(tf.maximum(x.max(), 1)).sub([0.485, 0.456, 0.406]).div([0.229, 0.224, 0.225]).expandDims(0);
    });
    const output = runModel(graph, input);
    const raw = await output.data();
    output.dispose();
    let min = 1;
    let max = 0;
    for (let i = 0; i < raw.length; i++) { if (raw[i] < min) min = raw[i]; if (raw[i] > max) max = raw[i]; }
    if (max < 0.35) throw userError('Nem találtam egyértelmű főszereplőt a képen. Próbálj olyat, amelyen jobban elválik a háttértől.');

    const { width: w, height: h } = image;
    const scale = Math.min(1, 900 / Math.max(w, h));
    const gw = Math.max(1, Math.round(w * scale));
    const gh = Math.max(1, Math.round(h * scale));
    const maskCanvas = canvasOf(size, size);
    const maskImage = maskCanvas.getContext('2d').createImageData(size, size);
    for (let i = 0; i < raw.length; i++) {
      maskImage.data[i * 4] = Math.round((raw[i] - min) / Math.max(1e-6, max - min) * 255);
      maskImage.data[i * 4 + 3] = 255;
    }
    maskCanvas.getContext('2d').putImageData(maskImage, 0, 0);
    const read = src => {
      const canvas = canvasOf(gw, gh);
      const ctx = canvas.getContext('2d');
      ctx.imageSmoothingQuality = 'high';
      ctx.drawImage(src, 0, 0, gw, gh);
      return ctx.getImageData(0, 0, gw, gh).data;
    };
    const colour = read(source);
    const rough = read(maskCanvas);
    const gray = new Float32Array(gw * gh);
    const mask = new Float32Array(gw * gh);
    for (let i = 0; i < gray.length; i++) {
      gray[i] = (colour[i * 4] * 0.299 + colour[i * 4 + 1] * 0.587 + colour[i * 4 + 2] * 0.114) / 255;
      mask[i] = rough[i * 4] / 255;
    }
    const fine = guided(gray, mask, gw, gh, Math.max(3, Math.round(Math.max(gw, gh) / 130)), 0.0004);
    const fineCanvas = canvasOf(gw, gh);
    const fineImage = fineCanvas.getContext('2d').createImageData(gw, gh);
    for (let i = 0; i < fine.length; i++) {
      const t = Math.min(1, Math.max(0, (fine[i] - 0.2) / 0.55));
      fineImage.data[i * 4 + 3] = Math.round(t * t * (3 - 2 * t) * 255);
    }
    fineCanvas.getContext('2d').putImageData(fineImage, 0, 0);
    return fineCanvas;
  }

  /** @param {HTMLImageElement|HTMLCanvasElement} source @returns {Promise<string>} átlátszó PNG data URL-ként */
  async function run(source, paths) {
    const sw = source.naturalWidth || source.width;
    const sh = source.naturalHeight || source.height;
    const scale = Math.min(1, MAX_EDGE / Math.max(sw, sh));
    const canvas = canvasOf(Math.max(1, Math.round(sw * scale)), Math.max(1, Math.round(sh * scale)));
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    ctx.drawImage(source, 0, 0, canvas.width, canvas.height);
    const image = ctx.getImageData(0, 0, canvas.width, canvas.height);
    if (hasTransparency(image.data)) throw userError('Ennek a képnek már átlátszó a háttere.');
    const flat = flatBackground(image.data, canvas.width, canvas.height);
    if (flat) {
      const removed = removeFlat(image, flat);
      if (removed > 0.995) throw userError('Ez a kép szinte teljesen egyszínű, nincs mit kivágni belőle.');
      ctx.putImageData(image, 0, 0);
    } else {
      const mask = await removePhoto(canvas, image, paths);
      ctx.globalCompositeOperation = 'destination-in';
      ctx.imageSmoothingQuality = 'high';
      ctx.drawImage(mask, 0, 0, canvas.width, canvas.height);
      ctx.globalCompositeOperation = 'source-over';
    }
    return canvas.toDataURL('image/png');
  }

  window.NBCutout = { run };
})();
