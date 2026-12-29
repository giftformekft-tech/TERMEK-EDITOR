<?php
if ( ! defined('ABSPATH') ) exit;
$nb_ai_tools = function_exists('nb_ai_designer_tools') ? nb_ai_designer_tools() : [];
$nb_ai_panel = (bool)array_diff($nb_ai_tools, ['gift']);
?>
<div id="nb-designer" class="nb-app">
  <svg class="nb-sprite" xmlns="http://www.w3.org/2000/svg" width="0" height="0" style="position:absolute;width:0;height:0;overflow:hidden" aria-hidden="true" focusable="false">
    <symbol id="nb-i-shirt" viewBox="0 0 24 24"><path d="m8 3-5 3 2 5 3-1v11h8V10l3 1 2-5-5-3c-1 3-7 3-8 0Z"/></symbol>
    <symbol id="nb-i-upload" viewBox="0 0 24 24"><path d="M12 15V4m-5 5 5-5 5 5M4 15v5h16v-5"/></symbol>
    <symbol id="nb-i-text" viewBox="0 0 24 24"><path d="M5 7V4h14v3M12 4v16m-4 0h8"/></symbol>
    <symbol id="nb-i-shapes" viewBox="0 0 24 24"><circle cx="7.5" cy="7.5" r="4"/><rect x="13" y="13" width="8" height="8" rx="1.5"/><path d="M17.5 3 21 9.5h-7Z"/><path d="M4 14.5h6.5V21H4z"/></symbol>
    <symbol id="nb-i-templates" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2.5"/><path d="M3 9h18M9 9v12"/></symbol>
    <symbol id="nb-i-layers" viewBox="0 0 24 24"><path d="m12 3 9 5-9 5-9-5Z"/><path d="m3 12.5 9 5 9-5"/><path d="m3 17 9 5 9-5"/></symbol>
    <symbol id="nb-i-sliders" viewBox="0 0 24 24"><path d="M4 7h9m4 0h3M4 17h3m4 0h9"/><circle cx="15" cy="7" r="2.5"/><circle cx="9" cy="17" r="2.5"/></symbol>
    <symbol id="nb-i-undo" viewBox="0 0 24 24"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H12"/></symbol>
    <symbol id="nb-i-redo" viewBox="0 0 24 24"><path d="m15 14 5-5-5-5"/><path d="M20 9H9.5a5.5 5.5 0 0 0 0 11H12"/></symbol>
    <symbol id="nb-i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
    <symbol id="nb-i-minus" viewBox="0 0 24 24"><path d="M5 12h14"/></symbol>
    <symbol id="nb-i-fit" viewBox="0 0 24 24"><path d="M8 3H3v5m13-5h5v5M3 16v5h5m13-5v5h-5"/></symbol>
    <symbol id="nb-i-eye" viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></symbol>
    <symbol id="nb-i-eye-off" viewBox="0 0 24 24"><path d="m3 3 18 18"/><path d="M10.6 5.1A10 10 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6C3.9 8.3 2 12 2 12s3.6 7 10 7c1.6 0 3-.4 4.3-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></symbol>
    <symbol id="nb-i-help" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.6"/><path d="M12 17h.01"/></symbol>
    <symbol id="nb-i-cart" viewBox="0 0 24 24"><path d="M3 4h2l2.4 11h10.2L20 8H6.2"/><circle cx="9" cy="19.5" r="1.3"/><circle cx="17" cy="19.5" r="1.3"/></symbol>
    <symbol id="nb-i-close" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>
    <symbol id="nb-i-chevron-down" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>
    <symbol id="nb-i-check" viewBox="0 0 24 24"><path d="M5 12.5 10 17 19 7"/></symbol>
    <symbol id="nb-i-alert" viewBox="0 0 24 24"><path d="M12 3.5 2.5 20h19L12 3.5Z"/><path d="M12 10v4.5M12 17.5h.01"/></symbol>
    <symbol id="nb-i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></symbol>
    <symbol id="nb-i-trash" viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></symbol>
    <symbol id="nb-i-copy" viewBox="0 0 24 24"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/></symbol>
    <symbol id="nb-i-arrow-up" viewBox="0 0 24 24"><path d="M12 19V5m-6 6 6-6 6 6"/></symbol>
    <symbol id="nb-i-arrow-down" viewBox="0 0 24 24"><path d="M12 5v14m6-6-6 6-6-6"/></symbol>
    <symbol id="nb-i-target" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M12 2.5v4M12 17.5v4M2.5 12h4M17.5 12h4"/></symbol>
    <symbol id="nb-i-edit" viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/></symbol>
    <symbol id="nb-i-align-left" viewBox="0 0 24 24"><path d="M4 3v18"/><rect x="8" y="6" width="12" height="4" rx="1"/><rect x="8" y="14" width="7" height="4" rx="1"/></symbol>
    <symbol id="nb-i-align-center-h" viewBox="0 0 24 24"><path d="M12 3v18"/><rect x="5" y="6" width="14" height="4" rx="1"/><rect x="8" y="14" width="8" height="4" rx="1"/></symbol>
    <symbol id="nb-i-align-right" viewBox="0 0 24 24"><path d="M20 3v18"/><rect x="4" y="6" width="12" height="4" rx="1"/><rect x="9" y="14" width="7" height="4" rx="1"/></symbol>
    <symbol id="nb-i-align-top" viewBox="0 0 24 24"><path d="M3 4h18"/><rect x="6" y="8" width="4" height="12" rx="1"/><rect x="14" y="8" width="4" height="7" rx="1"/></symbol>
    <symbol id="nb-i-align-center-v" viewBox="0 0 24 24"><path d="M3 12h18"/><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="8" width="4" height="8" rx="1"/></symbol>
    <symbol id="nb-i-align-bottom" viewBox="0 0 24 24"><path d="M3 20h18"/><rect x="6" y="4" width="4" height="12" rx="1"/><rect x="14" y="9" width="4" height="7" rx="1"/></symbol>
    <symbol id="nb-i-distribute-h" viewBox="0 0 24 24"><path d="M4 3v18M20 3v18"/><rect x="9" y="7" width="6" height="10" rx="1"/></symbol>
    <symbol id="nb-i-distribute-v" viewBox="0 0 24 24"><path d="M3 4h18M3 20h18"/><rect x="7" y="9" width="10" height="6" rx="1"/></symbol>
    <symbol id="nb-i-flip-h" viewBox="0 0 24 24"><path d="M12 3v18"/><path d="M8 7 3 12l5 5Z"/><path d="m16 7 5 5-5 5Z"/></symbol>
    <symbol id="nb-i-flip-v" viewBox="0 0 24 24"><path d="M3 12h18"/><path d="m7 8 5-5 5 5Z"/><path d="m7 16 5 5 5-5Z"/></symbol>
    <symbol id="nb-i-text-left" viewBox="0 0 24 24"><path d="M4 6h16M4 10h10M4 14h16M4 18h10"/></symbol>
    <symbol id="nb-i-text-center" viewBox="0 0 24 24"><path d="M4 6h16M7 10h10M4 14h16M7 18h10"/></symbol>
    <symbol id="nb-i-text-right" viewBox="0 0 24 24"><path d="M4 6h16M10 10h10M4 14h16M10 18h10"/></symbol>
    <symbol id="nb-i-bold" viewBox="0 0 24 24"><path d="M7 5h6a3.5 3.5 0 0 1 0 7H7zM7 12h7a3.5 3.5 0 0 1 0 7H7z"/></symbol>
    <symbol id="nb-i-italic" viewBox="0 0 24 24"><path d="M10 5h8M6 19h8M14 5l-4 14"/></symbol>
    <symbol id="nb-i-crop" viewBox="0 0 24 24"><path d="M6 2v14a2 2 0 0 0 2 2h14M2 6h14a2 2 0 0 1 2 2v14"/></symbol>
    <symbol id="nb-i-replace" viewBox="0 0 24 24"><path d="M3.5 12a8.5 8.5 0 0 1 14.7-5.8L20.5 8.5"/><path d="M20.5 3.5v5h-5"/><path d="M20.5 12a8.5 8.5 0 0 1-14.7 5.8L3.5 15.5"/><path d="M3.5 20.5v-5h5"/></symbol>
    <symbol id="nb-i-image" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/></symbol>
    <symbol id="nb-i-qr" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM18 18h3v3h-3zM14 20.5h2M20.5 14v2"/></symbol>
    <symbol id="nb-i-shape-rect" viewBox="0 0 24 24"><rect x="4" y="6" width="16" height="12" rx="1.5"/></symbol>
    <symbol id="nb-i-shape-circle" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/></symbol>
    <symbol id="nb-i-shape-triangle" viewBox="0 0 24 24"><path d="M12 4 21 20H3Z"/></symbol>
    <symbol id="nb-i-shape-line" viewBox="0 0 24 24"><path d="M4 20 20 4"/></symbol>
    <symbol id="nb-i-shape-star" viewBox="0 0 24 24"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9Z"/></symbol>
    <symbol id="nb-i-shape-heart" viewBox="0 0 24 24"><path d="M12 20s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.2a4.3 4.3 0 0 1 7.5 2.6C19.5 15.4 12 20 12 20Z"/></symbol>
    <symbol id="nb-i-sparkle" viewBox="0 0 24 24"><path d="M10 5c.8 5 3 7.2 8 8-5 .8-7.2 3-8 8-.8-5-3-7.2-8-8 5-.8 7.2-3 8-8Z"/><path d="M19 2v5M16.5 4.5h5"/></symbol>
    <symbol id="nb-i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4.5 20c1-4 4-6 7.5-6s6.5 2 7.5 6"/></symbol>
    <symbol id="nb-i-crown" viewBox="0 0 24 24"><path d="M4 17.5 3 7l5 4 4-6.5L16 11l5-4-1 10.5Z"/><path d="M4.5 20.5h15"/></symbol>
    <symbol id="nb-i-smile" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 14c1 1.7 2.4 2.5 4 2.5s3-.8 4-2.5M9 9.5v.01M15 9.5v.01"/></symbol>
    <symbol id="nb-i-star-face" viewBox="0 0 24 24"><path d="M12 21c-4.5 0-8-3-8-7 0-3 .5-7 0-10l5 2.5a9 9 0 0 1 6 0L20 4c-.5 3 0 7 0 10 0 4-3.5 7-8 7Z"/><path d="M9 12.5v.01M15 12.5v.01M9 16c2 1.5 4 1.5 6 0"/></symbol>
    <symbol id="nb-i-cutout" viewBox="0 0 24 24"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M20 4 8.5 16M20 20 8.5 8"/></symbol>
    <symbol id="nb-i-swap" viewBox="0 0 24 24"><path d="M4 7h16l-4-4M20 17H4l4 4"/></symbol>
    <symbol id="nb-i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
  </svg>

  <header class="nb-topbar">
    <button type="button" class="nb-product-chip" id="nb-product-chip" data-nb-tool-open="product" aria-label="Termék, szín és méret módosítása">
      <span class="nb-product-chip-swatch" id="nb-product-chip-swatch" aria-hidden="true"></span>
      <span class="nb-product-chip-text">
        <strong id="nb-product-chip-title">Termék</strong>
        <small id="nb-product-chip-meta">Szín és méret</small>
      </span>
      <svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-chevron-down"/></svg>
    </button>
    <button type="button" class="nb-icon-btn nb-topbar-help" data-nb-help-toggle aria-expanded="false" aria-controls="nb-studio-help" aria-label="Segítség">
      <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-help"/></svg>
    </button>
    <button type="button" class="nb-topbar-cta" id="nb-studio-order" aria-describedby="nb-studio-total">
      <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-cart"/></svg>
      <span class="nb-topbar-cta-text">
        <span class="nb-topbar-cta-label">Kosárba</span>
        <strong id="nb-studio-total" aria-live="polite">Ár betöltése…</strong>
      </span>
    </button>
  </header>

  <div class="nb-workspace">
    <nav class="nb-rail" id="nb-rail" aria-label="Eszközök">
      <button type="button" class="nb-tool-btn" data-nb-tool="product" aria-controls="nb-dock">
        <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-shirt"/></svg>
        <span class="nb-tool-label">Termék</span>
      </button>
      <button type="button" class="nb-tool-btn" data-nb-tool="upload" aria-controls="nb-dock">
        <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-upload"/></svg>
        <span class="nb-tool-label">Feltöltés</span>
      </button>
      <?php if ($nb_ai_panel): ?>
      <button type="button" class="nb-tool-btn" data-nb-tool="ai" aria-controls="nb-dock">
        <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-sparkle"/></svg>
        <span class="nb-tool-label">AI kép</span>
      </button>
      <?php endif; ?>
      <button type="button" class="nb-tool-btn" data-nb-tool="text" aria-controls="nb-dock">
        <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-text"/></svg>
        <span class="nb-tool-label">Szöveg</span>
      </button>
      <button type="button" class="nb-tool-btn" data-nb-tool="elements" aria-controls="nb-dock">
        <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-shapes"/></svg>
        <span class="nb-tool-label">Elemek</span>
      </button>
      <button type="button" class="nb-tool-btn" data-nb-tool="templates" aria-controls="nb-dock">
        <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-templates"/></svg>
        <span class="nb-tool-label">Sablonok</span>
      </button>
    </nav>

    <aside class="nb-dock nb-sheet" id="nb-dock" data-nb-sheet="dock" aria-label="Eszközpanel">
      <div class="nb-sheet-grip" data-nb-sheet-grip aria-hidden="true"><span></span></div>

      <section class="nb-panel" data-nb-panel="product" aria-labelledby="nb-panel-title-product">
        <header class="nb-panel-header">
          <h2 id="nb-panel-title-product">Termék</h2>
          <button type="button" class="nb-icon-btn nb-panel-close" data-nb-sheet-close aria-label="Panel bezárása">
            <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-close"/></svg>
          </button>
        </header>
        <div class="nb-panel-body">
          <div class="nb-field-group" id="nb-type-group">
            <h3 class="nb-group-title">Típus</h3>
            <div class="nb-chip-list" id="nb-modal-type-list"></div>
          </div>
          <div class="nb-field-group" id="nb-product-group">
            <h3 class="nb-group-title">Termék</h3>
            <div class="nb-product-list" id="nb-modal-product-list"></div>
          </div>
          <div class="nb-field-group" id="nb-color-group">
            <div class="nb-group-head">
              <h3 class="nb-group-title">Szín</h3>
              <span class="nb-group-value" id="nb-color-modal-label"></span>
            </div>
            <div class="nb-swatch-grid" id="nb-modal-color-list"></div>
          </div>
          <div class="nb-field-group" id="nb-size-group">
            <div class="nb-group-head">
              <h3 class="nb-group-title">Méret</h3>
              <span class="nb-group-value" id="nb-size-value"></span>
            </div>
            <div id="nb-size-buttons" class="nb-pill-group"></div>
          </div>
          <div class="nb-field-group nb-field-group--sides">
            <label class="nb-switch-row" for="nb-double-sided-toggle">
              <span class="nb-switch-text">
                <strong>Kétoldalas nyomtatás</strong>
                <small id="nb-double-sided-note">Kapcsold be, ha a hátlapra is terveznél.</small>
              </span>
              <input type="checkbox" id="nb-double-sided-toggle" class="nb-switch">
            </label>
            <div class="nb-side-status" id="nb-side-status">
              <span data-nb-side-status="front">Előlap: üres</span>
              <span data-nb-side-status="back">Hátlap: kikapcsolva</span>
            </div>
          </div>
        </div>
      </section>

      <section class="nb-panel" data-nb-panel="upload" aria-labelledby="nb-panel-title-upload" hidden>
        <header class="nb-panel-header">
          <h2 id="nb-panel-title-upload">Saját kép</h2>
          <button type="button" class="nb-icon-btn nb-panel-close" data-nb-sheet-close aria-label="Panel bezárása">
            <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-close"/></svg>
          </button>
        </header>
        <div class="nb-panel-body">
          <label class="nb-dropzone" for="nb-upload">
            <span class="nb-dropzone-icon"><svg class="nb-icon nb-icon--lg" width="28" height="28" aria-hidden="true" focusable="false"><use href="#nb-i-upload"/></svg></span>
            <strong>Kép kiválasztása</strong>
            <span class="nb-dropzone-alt">vagy húzd ide, illetve illeszd be (Ctrl+V)</span>
            <small>PNG, JPG, SVG vagy WEBP · legfeljebb 25 MB</small>
            <input type="file" id="nb-upload" class="nb-visually-hidden" accept="image/png,image/jpeg,image/svg+xml,image/webp">
          </label>
          <ul class="nb-tips">
            <li>Éles nyomathoz legalább 2000 px széles képet tölts fel.</li>
            <li>Átlátszó hátterű PNG esetén a termék színe látszik a minta mögött.</li>
            <li>A képet a vásznon húzással mozgathatod, a sarkoknál méretezheted.</li>
          </ul>
        </div>
      </section>

      <?php if ($nb_ai_panel) include NB_DESIGNER_PATH.'templates/designer-ai-panel.php'; ?>

      <section class="nb-panel" data-nb-panel="text" aria-labelledby="nb-panel-title-text" hidden>
        <header class="nb-panel-header">
          <h2 id="nb-panel-title-text">Szöveg</h2>
          <button type="button" class="nb-icon-btn nb-panel-close" data-nb-sheet-close aria-label="Panel bezárása">
            <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-close"/></svg>
          </button>
        </header>
        <div class="nb-panel-body">
          <label class="nb-field" for="nb-text-input">
            <span class="nb-field-label">Felirat</span>
            <textarea id="nb-text-input" rows="3" maxlength="300" placeholder="Írd be a feliratot…"></textarea>
          </label>
          <button type="button" id="nb-add-text" class="nb-btn nb-btn--primary nb-btn--block">
            <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-plus"/></svg>
            <span>Szöveg hozzáadása</span>
          </button>
          <p class="nb-hint">A betűtípust, a színt, az ívelést és a többi beállítást a hozzáadás után a Formázás panelen találod.</p>
        </div>
      </section>

      <section class="nb-panel" data-nb-panel="elements" aria-labelledby="nb-panel-title-elements" hidden>
        <header class="nb-panel-header">
          <h2 id="nb-panel-title-elements">Elemek</h2>
          <button type="button" class="nb-icon-btn nb-panel-close" data-nb-sheet-close aria-label="Panel bezárása">
            <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-close"/></svg>
          </button>
        </header>
        <div class="nb-panel-body">
          <div class="nb-field-group">
            <h3 class="nb-group-title">Formák</h3>
            <div class="nb-shape-grid">
              <button type="button" class="nb-shape-btn" data-nb-shape="rect"><svg class="nb-icon nb-icon--lg" width="28" height="28" aria-hidden="true" focusable="false"><use href="#nb-i-shape-rect"/></svg><span>Téglalap</span></button>
              <button type="button" class="nb-shape-btn" data-nb-shape="circle"><svg class="nb-icon nb-icon--lg" width="28" height="28" aria-hidden="true" focusable="false"><use href="#nb-i-shape-circle"/></svg><span>Kör</span></button>
              <button type="button" class="nb-shape-btn" data-nb-shape="triangle"><svg class="nb-icon nb-icon--lg" width="28" height="28" aria-hidden="true" focusable="false"><use href="#nb-i-shape-triangle"/></svg><span>Háromszög</span></button>
              <button type="button" class="nb-shape-btn" data-nb-shape="line"><svg class="nb-icon nb-icon--lg" width="28" height="28" aria-hidden="true" focusable="false"><use href="#nb-i-shape-line"/></svg><span>Vonal</span></button>
              <button type="button" class="nb-shape-btn" data-nb-shape="star"><svg class="nb-icon nb-icon--lg" width="28" height="28" aria-hidden="true" focusable="false"><use href="#nb-i-shape-star"/></svg><span>Csillag</span></button>
              <button type="button" class="nb-shape-btn" data-nb-shape="heart"><svg class="nb-icon nb-icon--lg" width="28" height="28" aria-hidden="true" focusable="false"><use href="#nb-i-shape-heart"/></svg><span>Szív</span></button>
            </div>
          </div>
          <div class="nb-field-group nb-qr-tool">
            <h3 class="nb-group-title">QR-kód</h3>
            <label class="nb-field" for="nb-qr-input">
              <span class="nb-field-label">Szöveg vagy link</span>
              <input type="text" id="nb-qr-input" inputmode="url" autocomplete="off" placeholder="https://példa.hu">
            </label>
            <button type="button" class="nb-btn nb-btn--secondary nb-btn--block nb-qr-add" id="nb-qr-add" disabled>
              <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-qr"/></svg>
              <span>QR-kód hozzáadása</span>
            </button>
            <p class="nb-hint nb-hint--warning" id="nb-qr-hint" hidden></p>
          </div>
        </div>
      </section>

      <section class="nb-panel" data-nb-panel="templates" aria-labelledby="nb-panel-title-templates" hidden>
        <header class="nb-panel-header">
          <h2 id="nb-panel-title-templates">Sablonok</h2>
          <button type="button" class="nb-icon-btn nb-panel-close" data-nb-sheet-close aria-label="Panel bezárása">
            <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-close"/></svg>
          </button>
        </header>
        <div class="nb-panel-body">
          <label class="nb-field nb-template-search" for="nb-template-search-input">
            <span class="nb-visually-hidden">Sablon keresése</span>
            <input type="search" id="nb-template-search-input" placeholder="Sablon keresése…" autocomplete="off">
          </label>
          <div class="nb-template-categories" id="nb-template-categories" role="group" aria-label="Sablon kategóriák"></div>
          <div class="nb-template-grid" id="nb-templates-list" aria-live="polite"></div>
        </div>
      </section>
    </aside>

    <main class="nb-stage" id="nb-stage">
      <div class="nb-stage-canvas" id="nb-stage-canvas">
        <div class="nb-canvas-frame" id="nb-canvas-frame">
          <canvas id="nb-canvas" width="480" height="640"></canvas>
        </div>

        <div class="nb-stage-top">
          <div class="nb-stage-group nb-history-controls" id="nb-history-controls">
            <button type="button" class="nb-stage-btn" id="nb-undo-btn" aria-label="Visszavonás" title="Visszavonás (Ctrl+Z)" disabled><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-undo"/></svg></button>
            <button type="button" class="nb-stage-btn" id="nb-redo-btn" aria-label="Ismétlés" title="Ismétlés (Ctrl+Shift+Z)" disabled><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-redo"/></svg></button>
          </div>
          <div class="nb-side-toggle" role="group" aria-label="Oldal választó">
            <button type="button" class="nb-side-button is-active" data-nb-side="front" aria-pressed="true"><span class="nb-side-dot" aria-hidden="true"></span>Előlap</button>
            <button type="button" class="nb-side-button" data-nb-side="back" aria-pressed="false"><span class="nb-side-dot" aria-hidden="true"></span>Hátlap<small class="nb-side-fee" id="nb-side-back-fee" hidden></small></button>
          </div>
          <div class="nb-stage-group nb-stage-tools">
            <div class="nb-zoom-controls" id="nb-zoom-controls">
              <button type="button" class="nb-stage-btn" id="nb-zoom-out" aria-label="Kicsinyítés" title="Kicsinyítés (Ctrl+-)"><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-minus"/></svg></button>
              <span class="nb-zoom-level" id="nb-zoom-level">100%</span>
              <button type="button" class="nb-stage-btn" id="nb-zoom-in" aria-label="Nagyítás" title="Nagyítás (Ctrl++)"><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-plus"/></svg></button>
              <button type="button" class="nb-stage-btn nb-zoom-btn--reset" id="nb-zoom-reset" aria-label="Nagyítás visszaállítása" title="Visszaállítás (Ctrl+0)"><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-fit"/></svg></button>
            </div>
            <button type="button" class="nb-stage-btn" id="nb-preview-toggle" aria-pressed="false" aria-label="Előnézet" title="Előnézet segédvonalak nélkül"><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-eye"/></svg></button>
            <button type="button" class="nb-stage-btn nb-layers-quick" id="nb-layers-quick" data-nb-inspector-open="layers" aria-label="Rétegek">
              <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-layers"/></svg>
              <span class="nb-badge" data-nb-layer-count hidden></span>
            </button>
          </div>
        </div>

        <?php if (in_array('gift', $nb_ai_tools, true)): ?>
        <a class="nb-gift-back" id="nb-ai-gift-back" href="<?php echo esc_url(nb_ai_gift_url()); ?>#mintak" hidden>
          <svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-undo"/></svg>
          <span>Mégis másik mintát kérek</span>
        </a>
        <?php endif; ?>

        <div class="nb-canvas-empty-hint" id="nb-canvas-empty-hint" hidden>
          <p><strong>Kezdd el a tervezést</strong><span class="nb-desktop-only">Húzz ide egy képet, vagy válassz:</span></p>
          <div class="nb-empty-actions">
            <button type="button" class="nb-chip" data-nb-tool-open="upload"><svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-image"/></svg>Kép</button>
            <?php if (in_array('design', $nb_ai_tools, true)): ?><button type="button" class="nb-chip" data-nb-tool-open="ai"><svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-sparkle"/></svg>AI kép</button><?php endif; ?>
            <button type="button" class="nb-chip" data-nb-tool-open="text"><svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-text"/></svg>Szöveg</button>
            <button type="button" class="nb-chip" data-nb-tool-open="templates"><svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-templates"/></svg>Sablon</button>
          </div>
        </div>

        <div class="nb-quickbar" id="nb-quickbar" role="toolbar" aria-label="Kijelölt elem műveletei" hidden>
          <button type="button" class="nb-quick-btn nb-quick-btn--edit" data-nb-quick="edit"><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-sliders"/></svg><span>Formázás</span></button>
          <button type="button" class="nb-quick-btn" data-nb-quick="duplicate"><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-copy"/></svg><span>Másolat</span></button>
          <button type="button" class="nb-quick-btn" data-nb-quick="forward"><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-arrow-up"/></svg><span>Előre</span></button>
          <button type="button" class="nb-quick-btn" data-nb-quick="backward"><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-arrow-down"/></svg><span>Hátra</span></button>
          <button type="button" class="nb-quick-btn" data-nb-quick="center"><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-target"/></svg><span>Középre</span></button>
          <button type="button" class="nb-quick-btn nb-quick-btn--danger" data-nb-quick="delete"><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-trash"/></svg><span>Törlés</span></button>
        </div>

        <div class="nb-drop-overlay" aria-hidden="true">
          <div><svg class="nb-icon nb-icon--lg" width="28" height="28" aria-hidden="true" focusable="false"><use href="#nb-i-upload"/></svg><span>Engedd el a képet a feltöltéshez</span></div>
        </div>

        <div class="nb-studio-help" id="nb-studio-help" hidden>
          <div class="nb-studio-help-head">
            <strong>Így készül a saját terméked</strong>
            <button type="button" class="nb-icon-btn" data-nb-help-toggle aria-label="Segítség bezárása"><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-close"/></svg></button>
          </div>
          <ol>
            <li>Válaszd ki a terméket, a színt és a méretet.</li>
            <li>Tölts fel képet, írj szöveget, vagy indulj egy sablonból.</li>
            <li>A kijelölt elemet húzással mozgathatod, a sarkainál méretezheted, a Formázás panelen pedig tovább alakíthatod.</li>
            <li>A hátlap tervezéséhez válts a Hátlap nézetre.</li>
          </ol>
          <p>A tervedet a böngésző automatikusan megjegyzi, így később is folytathatod. Több mérethez válaszd a „Több méretben rendelek” lehetőséget.</p>
        </div>
      </div>

      <footer class="nb-stage-footer">
        <div class="nb-studio-brand">
          <span class="nb-studio-mark" aria-hidden="true"></span>
          <div class="nb-studio-heading"><h1>Tervezd meg</h1><p>A te ötleted. A te stílusod.</p></div>
        </div>
        <div class="nb-studio-header-tools">
          <span class="nb-status-pill" id="nb-studio-design-status" role="status">Még nincs mentve</span>
          <button type="button" class="nb-btn nb-btn--ghost" id="nb-studio-help-toggle" data-nb-help-toggle aria-expanded="false" aria-controls="nb-studio-help">
            <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-help"/></svg>
            <span>Segítség</span>
          </button>
        </div>
      </footer>
    </main>

    <aside class="nb-side">
      <section class="nb-inspector nb-sheet" id="nb-inspector" data-nb-sheet="inspector" aria-label="Kijelölt elem beállításai">
        <div class="nb-sheet-grip" data-nb-sheet-grip aria-hidden="true"><span></span></div>
        <header class="nb-inspector-header">
          <div class="nb-tabs" role="tablist" aria-label="Beállítások">
            <button type="button" class="nb-tab is-active" role="tab" id="nb-tab-properties" data-nb-inspector-tab="properties" aria-selected="true" aria-controls="nb-properties-panel">
              <svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-sliders"/></svg>Formázás
            </button>
            <button type="button" class="nb-tab" role="tab" id="nb-tab-layers" data-nb-inspector-tab="layers" aria-selected="false" aria-controls="nb-layers-panel" tabindex="-1">
              <svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-layers"/></svg>Rétegek
              <span class="nb-badge" data-nb-layer-count hidden></span>
            </button>
          </div>
          <button type="button" class="nb-icon-btn nb-panel-close" data-nb-sheet-close aria-label="Panel bezárása">
            <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-close"/></svg>
          </button>
        </header>

        <div class="nb-inspector-body">
          <div class="nb-inspector-pane" id="nb-properties-panel" data-nb-inspector-pane="properties" role="tabpanel" aria-labelledby="nb-tab-properties">
            <div class="nb-props-empty" id="nb-properties-empty">
              <svg class="nb-icon nb-icon--lg" width="28" height="28" aria-hidden="true" focusable="false"><use href="#nb-i-edit"/></svg>
              <p>Jelölj ki egy elemet a vásznon, és itt szerkesztheted.</p>
              <div class="nb-empty-actions">
                <button type="button" class="nb-chip" data-nb-tool-open="upload"><svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-image"/></svg>Kép</button>
                <button type="button" class="nb-chip" data-nb-tool-open="text"><svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-text"/></svg>Szöveg</button>
              </div>
            </div>

            <div class="nb-prop-section" data-nb-section="text" hidden>
              <h3 class="nb-section-title">Szöveg</h3>
              <label class="nb-field" for="nb-text-content">
                <span class="nb-field-label">Felirat</span>
                <textarea id="nb-text-content" rows="2" maxlength="300"></textarea>
              </label>
              <label class="nb-field" for="nb-font-family">
                <span class="nb-field-label">Betűtípus</span>
                <select id="nb-font-family"></select>
              </label>
              <div class="nb-field">
                <div class="nb-field-head"><label class="nb-field-label" for="nb-font-size">Betűméret</label><output id="nb-font-size-value" for="nb-font-size">24 px</output></div>
                <input type="range" id="nb-font-size" min="12" max="120" value="24">
              </div>
              <div class="nb-style-row">
                <label class="nb-color-field" title="Betűszín">
                  <input type="color" id="nb-font-color" value="#ff0000">
                  <span>Szín</span>
                </label>
                <div class="nb-segmented" role="group" aria-label="Betűstílus">
                  <button type="button" class="nb-toggle" id="nb-font-bold" aria-pressed="false" aria-label="Félkövér"><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-bold"/></svg></button>
                  <button type="button" class="nb-toggle" id="nb-font-italic" aria-pressed="false" aria-label="Dőlt"><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-italic"/></svg></button>
                </div>
                <div class="nb-segmented" role="group" aria-label="Szövegigazítás">
                  <button type="button" class="nb-toggle" data-nb-align="left" aria-pressed="false" aria-label="Balra zárt"><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-text-left"/></svg></button>
                  <button type="button" class="nb-toggle" data-nb-align="center" aria-pressed="false" aria-label="Középre zárt"><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-text-center"/></svg></button>
                  <button type="button" class="nb-toggle" data-nb-align="right" aria-pressed="false" aria-label="Jobbra zárt"><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-text-right"/></svg></button>
                </div>
              </div>
              <details class="nb-details">
                <summary>Körvonal és árnyék<svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-chevron-down"/></svg></summary>
                <div class="nb-details-body">
                  <div class="nb-field">
                    <div class="nb-field-head"><label class="nb-field-label" for="nb-font-stroke-width">Körvonal vastagsága</label><output id="nb-font-stroke-width-value">0 px</output></div>
                    <div class="nb-range-row">
                      <label class="nb-color-field nb-color-field--compact" title="Körvonal színe"><input type="color" id="nb-font-stroke-color" value="#000000" aria-label="Körvonal színe"></label>
                      <input type="range" id="nb-font-stroke-width" min="0" max="10" step="0.5" value="0">
                    </div>
                  </div>
                  <div class="nb-field">
                    <div class="nb-field-head"><label class="nb-field-label" for="nb-text-shadow-blur">Árnyék</label><output id="nb-text-shadow-blur-value">Nincs</output></div>
                    <div class="nb-range-row">
                      <label class="nb-color-field nb-color-field--compact" title="Árnyék színe"><input type="color" id="nb-text-shadow-color" value="#000000" aria-label="Árnyék színe"></label>
                      <input type="range" id="nb-text-shadow-blur" min="0" max="30" step="1" value="0">
                    </div>
                  </div>
                </div>
              </details>
              <details class="nb-details">
                <summary>Ívelt szöveg<svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-chevron-down"/></svg></summary>
                <div class="nb-details-body">
                  <button type="button" class="nb-toggle nb-toggle--wide nb-curve-toggle" id="nb-text-curve-toggle" aria-pressed="false">Ívelés bekapcsolása</button>
                  <div class="nb-field">
                    <div class="nb-field-head"><label class="nb-field-label" for="nb-text-curve">Ívesség</label><output id="nb-text-curve-value">Egyenes</output></div>
                    <input type="range" id="nb-text-curve" min="-100" max="100" value="0" disabled>
                  </div>
                  <p class="nb-hint nb-hint--warning" id="nb-text-curve-hint" hidden>Túl hosszú szöveghez nem elérhető az ívelés – rövidítsd le a feliratot.</p>
                </div>
              </details>
              <details class="nb-details">
                <summary>Betű- és sorköz<svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-chevron-down"/></svg></summary>
                <div class="nb-details-body">
                  <div class="nb-field">
                    <div class="nb-field-head"><label class="nb-field-label" for="nb-letter-spacing">Betűköz</label><output id="nb-letter-spacing-value">0</output></div>
                    <input type="range" id="nb-letter-spacing" min="-200" max="800" step="10" value="0">
                  </div>
                  <div class="nb-field">
                    <div class="nb-field-head"><label class="nb-field-label" for="nb-line-height">Sorköz</label><output id="nb-line-height-value">1.16</output></div>
                    <input type="range" id="nb-line-height" min="0.8" max="2.5" step="0.05" value="1.16">
                  </div>
                </div>
              </details>
            </div>

            <div class="nb-prop-section" data-nb-section="image" hidden>
              <h3 class="nb-section-title">Kép</h3>
              <p class="nb-hint nb-hint--warning" id="nb-image-lowres-warning" hidden>
                <svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-alert"/></svg>
                Alacsony felbontás – nyomtatásban pixeles lehet. Kicsinyítsd, vagy tölts fel nagyobb képet.
              </p>
              <div class="nb-button-row">
                <button type="button" class="nb-btn nb-btn--secondary" id="nb-replace-image" disabled><svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-replace"/></svg><span>Csere</span></button>
                <button type="button" class="nb-btn nb-btn--secondary" id="nb-crop-image" disabled><svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-crop"/></svg><span>Vágás</span></button>
              </div>
              <?php if (in_array('background', $nb_ai_tools, true)): ?>
              <button type="button" class="nb-btn nb-btn--secondary nb-btn--block" id="nb-ai-cutout-selected"><svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-cutout"/></svg><span>Háttér törlése</span></button>
              <?php endif; ?>
              <input type="file" id="nb-replace-image-input" accept="image/png,image/jpeg,image/svg+xml,image/webp" hidden>
              <div class="nb-crop-toolbar" id="nb-crop-toolbar" hidden>
                <p>Húzd és méretezd a kijelölt területet, majd alkalmazd.</p>
                <div class="nb-button-row">
                  <button type="button" class="nb-btn nb-btn--primary nb-crop-apply" id="nb-crop-apply">Alkalmaz</button>
                  <button type="button" class="nb-btn nb-btn--secondary" id="nb-crop-cancel">Mégse</button>
                </div>
              </div>
              <div class="nb-segmented nb-segmented--wide" role="group" aria-label="Képszűrők">
                <button type="button" class="nb-toggle" id="nb-filter-grayscale" aria-pressed="false" disabled>Fekete-fehér</button>
                <button type="button" class="nb-toggle" id="nb-filter-sepia" aria-pressed="false" disabled>Szépia</button>
              </div>
              <div class="nb-field">
                <div class="nb-field-head"><label class="nb-field-label" for="nb-filter-brightness">Fényerő</label><output id="nb-filter-brightness-value">0</output></div>
                <input type="range" id="nb-filter-brightness" min="-100" max="100" step="5" value="0" disabled>
              </div>
              <div class="nb-field">
                <div class="nb-field-head"><label class="nb-field-label" for="nb-filter-contrast">Kontraszt</label><output id="nb-filter-contrast-value">0</output></div>
                <input type="range" id="nb-filter-contrast" min="-100" max="100" step="5" value="0" disabled>
              </div>
            </div>

            <div class="nb-prop-section" data-nb-section="appearance" hidden>
              <h3 class="nb-section-title">Megjelenés</h3>
              <div class="nb-appearance-fill-group" id="nb-appearance-fill-group" hidden>
                <div class="nb-range-row">
                  <label class="nb-color-field" title="Kitöltés színe">
                    <input type="color" id="nb-shape-fill" value="#111827" disabled>
                    <span>Kitöltés</span>
                  </label>
                  <button type="button" class="nb-btn nb-btn--secondary" id="nb-pattern-upload" disabled>Minta feltöltése</button>
                  <button type="button" class="nb-btn nb-btn--ghost" id="nb-pattern-clear" disabled hidden>Szín vissza</button>
                </div>
                <input type="file" id="nb-pattern-upload-input" accept="image/png,image/jpeg,image/svg+xml,image/webp" hidden>
                <div class="nb-field" id="nb-pattern-scale-wrap" hidden>
                  <div class="nb-field-head"><label class="nb-field-label" for="nb-pattern-scale">Minta mérete</label><output id="nb-pattern-scale-value">100%</output></div>
                  <input type="range" id="nb-pattern-scale" min="20" max="300" step="5" value="100">
                </div>
              </div>
              <div class="nb-field">
                <div class="nb-field-head"><label class="nb-field-label" for="nb-opacity">Átlátszatlanság</label><output id="nb-opacity-value">100%</output></div>
                <input type="range" id="nb-opacity" min="0" max="100" step="1" value="100" disabled>
              </div>
              <div class="nb-segmented nb-segmented--wide" role="group" aria-label="Tükrözés">
                <button type="button" class="nb-toggle" id="nb-flip-h" aria-pressed="false" disabled><svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-flip-h"/></svg>Vízszintes tükrözés</button>
                <button type="button" class="nb-toggle" id="nb-flip-v" aria-pressed="false" disabled><svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-flip-v"/></svg>Függőleges tükrözés</button>
              </div>
            </div>

            <div class="nb-prop-section" data-nb-section="align" hidden>
              <h3 class="nb-section-title">Igazítás</h3>
              <p class="nb-hint">Egy elemet a nyomtatási területhez, több kijelölt elemet egymáshoz igazít.</p>
              <div class="nb-align-toolbar">
                <button type="button" class="nb-icon-tool" data-nb-obj-align="left" aria-label="Balra igazítás" title="Balra" disabled><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-align-left"/></svg></button>
                <button type="button" class="nb-icon-tool" data-nb-obj-align="center-h" aria-label="Vízszintesen középre" title="Vízszintesen középre" disabled><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-align-center-h"/></svg></button>
                <button type="button" class="nb-icon-tool" data-nb-obj-align="right" aria-label="Jobbra igazítás" title="Jobbra" disabled><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-align-right"/></svg></button>
                <button type="button" class="nb-icon-tool" data-nb-obj-align="top" aria-label="Felülre igazítás" title="Felülre" disabled><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-align-top"/></svg></button>
                <button type="button" class="nb-icon-tool" data-nb-obj-align="center-v" aria-label="Függőlegesen középre" title="Függőlegesen középre" disabled><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-align-center-v"/></svg></button>
                <button type="button" class="nb-icon-tool" data-nb-obj-align="bottom" aria-label="Alulra igazítás" title="Alulra" disabled><svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-align-bottom"/></svg></button>
              </div>
              <div class="nb-button-row">
                <button type="button" class="nb-btn nb-btn--secondary" id="nb-distribute-h" title="Legalább 3 kijelölt elemnél" disabled><svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-distribute-h"/></svg><span>Vízszintes elosztás</span></button>
                <button type="button" class="nb-btn nb-btn--secondary" id="nb-distribute-v" title="Legalább 3 kijelölt elemnél" disabled><svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-distribute-v"/></svg><span>Függőleges elosztás</span></button>
              </div>
            </div>
          </div>

          <div class="nb-inspector-pane" id="nb-layers-panel" data-nb-inspector-pane="layers" role="tabpanel" aria-labelledby="nb-tab-layers" hidden>
            <div class="nb-button-row">
              <button type="button" id="nb-group-btn" class="nb-btn nb-btn--secondary" disabled>Csoportosítás</button>
              <button type="button" id="nb-ungroup-btn" class="nb-btn nb-btn--secondary" disabled>Szétválasztás</button>
            </div>
            <div class="nb-layer-list" id="nb-layer-list"></div>
            <button type="button" id="nb-clear-design" class="nb-btn nb-btn--ghost nb-btn--danger nb-btn--block">
              <svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-trash"/></svg>
              <span>Oldal ürítése</span>
            </button>
          </div>
        </div>
      </section>

      <section class="nb-order nb-sheet" id="nb-order" data-nb-sheet="order" aria-labelledby="nb-product-title">
        <div class="nb-sheet-grip" data-nb-sheet-grip aria-hidden="true"><span></span></div>
        <header class="nb-order-header">
          <div>
            <p class="nb-eyebrow">A te összeállításod</p>
            <h2 id="nb-product-title">Termék</h2>
          </div>
          <button type="button" class="nb-icon-btn nb-panel-close" data-nb-sheet-close aria-label="Panel bezárása">
            <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-close"/></svg>
          </button>
        </header>
        <ul class="nb-checklist" id="nb-order-checklist"></ul>
        <div class="nb-price-display nb-price-display--pending" id="nb-price-display">
          <div class="nb-price-line">
            <span>Alapár</span>
            <span id="nb-price-base">—</span>
          </div>
          <div class="nb-price-line" id="nb-price-print-row" hidden>
            <span>Egyedi nyomat</span>
            <span id="nb-price-print">+0 Ft</span>
          </div>
          <div class="nb-price-line" id="nb-price-size-row" hidden>
            <span>Méretfelár</span>
            <span id="nb-price-size">+0 Ft</span>
          </div>
          <div class="nb-price-line nb-price-line--surcharge" id="nb-price-surcharge-row" hidden>
            <span>Kétoldalas felár</span>
            <span id="nb-price-surcharge">+0 Ft</span>
          </div>
          <div class="nb-price-total">
            <span>Darabár</span>
            <span id="nb-price-total">—</span>
          </div>
        </div>
        <div class="nb-order-actions">
          <button type="button" id="nb-add-to-cart" class="nb-btn nb-btn--primary nb-btn--lg nb-btn--block nb-cart-button" aria-describedby="nb-studio-selection-hint">
            <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-cart"/></svg>
            <span>Kosárba</span>
          </button>
          <button type="button" id="nb-bulk-modal-trigger" class="nb-btn nb-btn--secondary nb-btn--block">Több méretben rendelek</button>
          <p class="nb-order-note" id="nb-studio-selection-hint" role="status">Válassz terméket, színt és méretet a rendeléshez.</p>
        </div>
      </section>
    </aside>
  </div>

  <nav class="nb-tabbar" id="nb-tabbar" aria-label="Tervezőeszközök">
    <button type="button" class="nb-tool-btn" data-nb-tool="product" aria-controls="nb-dock">
      <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-shirt"/></svg>
      <span class="nb-tool-label">Termék</span>
    </button>
    <button type="button" class="nb-tool-btn" data-nb-tool="upload" aria-controls="nb-dock">
      <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-upload"/></svg>
      <span class="nb-tool-label">Kép</span>
    </button>
    <?php if ($nb_ai_panel): ?>
    <button type="button" class="nb-tool-btn" data-nb-tool="ai" aria-controls="nb-dock">
      <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-sparkle"/></svg>
      <span class="nb-tool-label">AI kép</span>
    </button>
    <?php endif; ?>
    <button type="button" class="nb-tool-btn" data-nb-tool="text" aria-controls="nb-dock">
      <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-text"/></svg>
      <span class="nb-tool-label">Szöveg</span>
    </button>
    <button type="button" class="nb-tool-btn" data-nb-tool="elements" aria-controls="nb-dock">
      <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-shapes"/></svg>
      <span class="nb-tool-label">Elemek</span>
    </button>
    <button type="button" class="nb-tool-btn" data-nb-tool="templates" aria-controls="nb-dock">
      <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-templates"/></svg>
      <span class="nb-tool-label">Sablonok</span>
    </button>
  </nav>

  <select id="nb-type" class="nb-hidden" hidden aria-hidden="true" tabindex="-1"></select>
  <select id="nb-product" class="nb-hidden" hidden aria-hidden="true" tabindex="-1"></select>
  <select id="nb-color" class="nb-hidden" hidden aria-hidden="true" tabindex="-1"></select>
  <select id="nb-size" class="nb-hidden" hidden aria-hidden="true" tabindex="-1"></select>

  <div class="nb-modal" id="nb-bulk-modal" hidden>
    <div class="nb-modal-backdrop" data-nb-close="bulk-modal"></div>
    <div class="nb-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="nb-bulk-modal-title">
      <div class="nb-modal-header">
        <h2 id="nb-bulk-modal-title">Rendelés több méretben</h2>
        <button type="button" class="nb-icon-btn nb-modal-close" data-nb-close="bulk-modal" aria-label="Bezárás">
          <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-close"/></svg>
        </button>
      </div>
      <div class="nb-modal-body">
        <div class="nb-modal-section">
          <h3>Darabszám méretenként</h3>
          <p class="nb-modal-help">Add meg, hány darabot kérsz az egyes méretekből. A terv minden darabon ugyanaz lesz.</p>
          <div class="nb-bulk-size-list" id="nb-bulk-size-list"></div>
        </div>
        <div class="nb-modal-section nb-modal-section--discounts" id="nb-bulk-discount-section" hidden>
          <h3>Mennyiségi kedvezmények</h3>
          <p class="nb-modal-help">A teljes darabszám alapján automatikusan jóváírjuk a kedvezményt.</p>
          <div class="nb-bulk-discount-table" id="nb-bulk-discount-table"></div>
          <div class="nb-bulk-discount-hint" id="nb-bulk-discount-hint"></div>
        </div>
      </div>
      <div class="nb-modal-footer">
        <button type="button" class="nb-btn nb-btn--secondary" data-nb-close="bulk-modal">Mégse</button>
        <button type="button" class="nb-btn nb-btn--primary" id="nb-bulk-confirm">
          <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-cart"/></svg>
          <span>Kosárba</span>
        </button>
      </div>
    </div>
  </div>

  <div class="nb-dialog" id="nb-dialog" hidden>
    <div class="nb-dialog-backdrop" data-nb-dialog-cancel></div>
    <div class="nb-dialog-box" role="alertdialog" aria-modal="true" aria-labelledby="nb-dialog-title" aria-describedby="nb-dialog-text">
      <h2 id="nb-dialog-title"></h2>
      <p id="nb-dialog-text"></p>
      <div class="nb-dialog-actions">
        <button type="button" class="nb-btn nb-btn--secondary" id="nb-dialog-cancel" data-nb-dialog-cancel>Mégse</button>
        <button type="button" class="nb-btn nb-btn--primary" id="nb-dialog-ok">Rendben</button>
      </div>
    </div>
  </div>

  <div class="nb-toasts" id="nb-toasts" aria-live="polite"></div>
</div>
