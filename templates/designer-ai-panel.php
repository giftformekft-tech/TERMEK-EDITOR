<?php
if ( ! defined('ABSPATH') ) exit;
/** A tervező „AI kép” panelje. Csak azok az eszközök jelennek meg, amelyeket a látogató használhat. */
$nb_ai_photo_tools = array_values(array_intersect(['portrait','role','cartoon','caricature','background'], $nb_ai_tools));
$nb_ai_icons = ['portrait'=>'user', 'role'=>'crown', 'cartoon'=>'star-face', 'caricature'=>'smile', 'background'=>'cutout'];
$nb_ai_settings = nb_ai_settings();
$nb_ai_labels = nb_ai_tools();
?>
      <section class="nb-panel" data-nb-panel="ai" aria-labelledby="nb-panel-title-ai" hidden>
        <header class="nb-panel-header">
          <h2 id="nb-panel-title-ai">AI kép</h2>
          <button type="button" class="nb-icon-btn nb-panel-close" data-nb-sheet-close aria-label="Panel bezárása">
            <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-close"/></svg>
          </button>
        </header>
        <div class="nb-panel-body" id="nb-ai-panel">
          <div class="nb-ai-busy" id="nb-ai-busy" role="status" hidden>
            <strong id="nb-ai-stage">Rajzoljuk a mintát…</strong>
            <div class="nb-ai-bar"><i id="nb-ai-bar"></i></div>
            <p class="nb-hint" id="nb-ai-busy-hint">Egy kép 1–2 perc alatt készül el. Közben nyugodtan tervezz tovább.</p>
          </div>
          <p class="nb-hint nb-hint--warning" id="nb-ai-error" role="alert" hidden></p>

          <div class="nb-ai-view" id="nb-ai-home">
            <?php if (in_array('design', $nb_ai_tools, true)): ?>
            <div class="nb-field-group">
              <label class="nb-field" for="nb-ai-text">
                <span class="nb-field-label">Mit rajzoljunk?</span>
                <textarea id="nb-ai-text" rows="4" maxlength="500" placeholder="Pl. gitározó mackó naplementében"></textarea>
              </label>
              <button type="button" class="nb-btn nb-btn--primary nb-btn--block" id="nb-ai-make">
                <svg class="nb-icon" width="20" height="20" aria-hidden="true" focusable="false"><use href="#nb-i-sparkle"/></svg>
                <span>Elkészítem</span>
              </button>
              <p class="nb-hint">Ha szöveget is szeretnél rá, írd idézőjelbe: „Hív a hegy”.</p>
            </div>
            <?php endif; ?>
            <?php if ($nb_ai_photo_tools): ?>
            <div class="nb-field-group">
              <h3 class="nb-group-title">Fényképből</h3>
              <div class="nb-shape-grid nb-ai-tools">
                <?php foreach ($nb_ai_photo_tools as $nb_ai_tool): ?>
                <button type="button" class="nb-shape-btn" data-nb-ai-tool="<?php echo esc_attr($nb_ai_tool); ?>"><svg class="nb-icon nb-icon--lg" width="28" height="28" aria-hidden="true" focusable="false"><use href="#nb-i-<?php echo esc_attr($nb_ai_icons[$nb_ai_tool]); ?>"/></svg><span><?php echo esc_html($nb_ai_labels[$nb_ai_tool]['label']); ?></span></button>
                <?php endforeach; ?>
              </div>
            </div>
            <?php endif; ?>
            <?php if (in_array('gift', $nb_ai_tools, true)): ?>
            <p class="nb-hint">Ajándék lesz, és nincs ötleted? <a href="<?php echo esc_url(nb_ai_gift_url()); ?>">Segít az AI ajándéktervező</a>.</p>
            <?php endif; ?>
          </div>

          <?php if ($nb_ai_photo_tools): ?>
          <div class="nb-ai-view" id="nb-ai-photo" hidden>
            <button type="button" class="nb-btn nb-btn--ghost nb-ai-back" id="nb-ai-back"><svg class="nb-icon nb-icon--sm" width="16" height="16" aria-hidden="true" focusable="false"><use href="#nb-i-undo"/></svg><span>Vissza</span></button>
            <h3 class="nb-section-title" id="nb-ai-photo-title"></h3>
            <div class="nb-ai-source" id="nb-ai-source" hidden>
              <img id="nb-ai-source-img" alt="A kiválasztott fotó">
              <button type="button" class="nb-btn nb-btn--secondary" id="nb-ai-source-change">Másik fotó</button>
            </div>
            <label class="nb-dropzone nb-ai-dropzone" id="nb-ai-dropzone" for="nb-ai-file">
              <strong>Fotó kiválasztása</strong>
              <small>Szemből készült, éles képpel lesz a legjobb.</small>
              <input type="file" id="nb-ai-file" class="nb-visually-hidden" accept="image/jpeg,image/png,image/webp">
            </label>
            <button type="button" class="nb-btn nb-btn--secondary nb-btn--block" id="nb-ai-use-selected" hidden>A terven lévő képet használom</button>
            <div class="nb-field-group" id="nb-ai-style-group" hidden>
              <h3 class="nb-group-title" id="nb-ai-style-title">Stílus</h3>
              <div class="nb-ai-styles" id="nb-ai-styles" role="group" aria-labelledby="nb-ai-style-title"></div>
            </div>
            <div id="nb-ai-gift-fields" class="nb-ai-pair" hidden>
              <label class="nb-field" for="nb-ai-recipient"><span class="nb-field-label">Kinek?</span>
                <select id="nb-ai-recipient"><option value="">Mindegy</option><?php foreach (nb_ai_recipients($nb_ai_settings) as $nb_ai_item): ?><option><?php echo esc_html($nb_ai_item['name']); ?></option><?php endforeach; ?></select></label>
              <label class="nb-field" for="nb-ai-occasion"><span class="nb-field-label">Alkalom</span>
                <select id="nb-ai-occasion"><option value="">Csak úgy</option><?php foreach (nb_ai_lines($nb_ai_settings['occasions']) as $nb_ai_item): ?><option><?php echo esc_html($nb_ai_item); ?></option><?php endforeach; ?></select></label>
            </div>
            <div id="nb-ai-extra-fields">
              <label class="nb-field" for="nb-ai-wish"><span class="nb-field-label">Mi legyen még a képen? (nem kötelező)</span>
                <input type="text" id="nb-ai-wish" maxlength="200" autocomplete="off" placeholder="Pl. horgászbot a kezében"></label>
              <label class="nb-field" for="nb-ai-caption"><span class="nb-field-label">Felirat (nem kötelező)</span>
                <input type="text" id="nb-ai-caption" maxlength="60" autocomplete="off" placeholder="Pontosan ezt írjuk rá"></label>
              <label class="nb-check nb-ai-consent" for="nb-ai-consent">
                <input type="checkbox" id="nb-ai-consent">
                <span>Hozzájárulok, hogy a fotót a kép elkészítéséhez az OpenAI feldolgozza. Ha gyerek van rajta, a szülője is beleegyezett. A fotót utána töröljük.<?php if (get_privacy_policy_url()): ?> <a href="<?php echo esc_url(get_privacy_policy_url()); ?>" target="_blank" rel="noopener">Adatkezelés</a><?php endif; ?></span>
              </label>
            </div>
            <button type="button" class="nb-btn nb-btn--primary nb-btn--block" id="nb-ai-photo-make"><span>Elkészítem</span></button>
          </div>
          <?php endif; ?>

          <p class="nb-hint" id="nb-ai-left" hidden></p>
          <div class="nb-field-group" id="nb-ai-recent" hidden>
            <h3 class="nb-group-title">Most készült képeid</h3>
            <div class="nb-ai-recent-list" id="nb-ai-recent-list"></div>
            <p class="nb-hint">Koppints rá, ha újra fel szeretnéd tenni. Az oldal bezárásakor törlődnek, a terveden lévő megmarad.</p>
          </div>
        </div>
      </section>
