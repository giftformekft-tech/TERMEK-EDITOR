<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Terméktervező → AI képek: kulcs, modellek, láthatóság, keretek, költségnapló, stílusok, témák
 * és feliratok, promptsablonok. Fülönként külön űrlap, hogy egy mentés se érje el a PHP mezőkorlátját.
 */

const NB_AI_ADMIN_PAGE = 'nb-designer-ai';

function nb_ai_admin_tabs(){
  return ['attekintes'=>'Áttekintés', 'beallitasok'=>'Beállítások', 'stilusok'=>'Stílusok', 'temak'=>'Témák és feliratok', 'promptok'=>'Promptok'];
}

function nb_ai_admin_url($tab = 'attekintes', $args = []){
  return add_query_arg(['page'=>NB_AI_ADMIN_PAGE, 'tab'=>$tab] + $args, admin_url('admin.php'));
}

add_action('admin_menu', function(){
  add_submenu_page('nb-designer', 'AI képek', 'AI képek', nb_admin_capability(), NB_AI_ADMIN_PAGE, 'nb_ai_admin_render', 6);
}, 21);

/* --------------------------------------------------------------- Mentés */

function nb_ai_admin_number($value, $min, $max, $decimals = 0){
  return min($max, max($min, round(floatval(str_replace(',', '.', (string)$value)), $decimals)));
}

function nb_ai_admin_choice($value, $allowed, $fallback){
  $value = is_scalar($value) ? (string)$value : '';
  return in_array($value, $allowed, true) ? $value : $fallback;
}

/** Modellazonosító: a listán kívüli, később megjelenő modell is beírható. */
function nb_ai_admin_model($value, $fallback){
  $value = trim((string)$value);
  return preg_match('/^[a-z0-9][a-z0-9.\-]{2,58}$/', $value) ? $value : $fallback;
}

function nb_ai_admin_collect_settings($input, $current){
  $defaults = nb_ai_defaults();
  $out = [
    'image_model'    => nb_ai_admin_model($input['image_model'] ?? '', $defaults['image_model']),
    'text_model'     => nb_ai_admin_model($input['text_model'] ?? '', $defaults['text_model']),
    'quality'        => nb_ai_admin_choice($input['quality'] ?? '', array_keys(nb_ai_qualities()), $defaults['quality']),
    'size'           => nb_ai_admin_choice($input['size'] ?? '', array_keys(nb_ai_sizes()), $defaults['size']),
    'guest_daily'    => nb_ai_admin_number($input['guest_daily'] ?? 0, 0, 500),
    'member_daily'   => nb_ai_admin_number($input['member_daily'] ?? 0, 0, 500),
    'variants_gift'  => nb_ai_admin_number($input['variants_gift'] ?? 2, 1, 4),
    'variants_tool'  => nb_ai_admin_number($input['variants_tool'] ?? 1, 1, 4),
    'monthly_budget' => nb_ai_admin_number($input['monthly_budget'] ?? 0, 0, 100000, 2),
    'keep_hours'     => nb_ai_admin_number($input['keep_hours'] ?? 24, 1, 168),
    'max_parallel'   => nb_ai_admin_number($input['max_parallel'] ?? 3, 1, 10),
    'caption_check'  => empty($input['caption_check']) ? 0 : 1,
    'ready_url'      => esc_url_raw(trim((string)($input['ready_url'] ?? ''))),
    'access'         => [],
  ];
  foreach (['price_image_out','price_image_in','price_text_in','price_text_out'] as $key) $out[$key] = nb_ai_admin_number($input[$key] ?? $defaults[$key], 0, 10000, 4);
  foreach (array_keys(nb_ai_tools()) as $tool) $out['access'][$tool] = nb_ai_admin_choice($input['access'][$tool] ?? '', array_keys(nb_ai_access_levels()), 'admin');
  $key = trim((string)($input['api_key'] ?? ''));
  if (!empty($input['api_key_remove'])) $out['api_key'] = '';
  elseif ($key !== '') $out['api_key'] = preg_match('/^[\x21-\x7e]{20,400}$/', $key) ? $key : (string)($current['api_key'] ?? '');
  return $out;
}

function nb_ai_admin_collect_styles($rows){
  $out = [];
  $used = [];
  foreach ((array)$rows as $row) {
    $name = nb_ai_clean($row['name'] ?? '', 40);
    $prompt = nb_ai_clean($row['prompt'] ?? '', 1500, true);
    if ($name === '' || $prompt === '' || !empty($row['delete'])) continue;
    $id = sanitize_key($row['id'] ?? '') ?: substr(sanitize_key(sanitize_title($name)), 0, 32);
    $base = $id !== '' ? $id : 'stilus';
    for ($id = $base, $n = 2; isset($used[$id]); $n++) $id = $base.'-'.$n;
    $used[$id] = true;
    $kind = nb_ai_admin_choice($row['kind'] ?? '', nb_ai_style_kinds(), 'gift');
    $out[] = ['id'=>$id, 'name'=>$name, 'kind'=>$kind, 'prompt'=>$prompt, 'caption'=>$kind === 'gift' && !empty($row['caption']) ? 1 : 0, 'image'=>esc_url_raw(trim((string)($row['image'] ?? ''))), 'active'=>empty($row['active']) ? 0 : 1];
  }
  return $out;
}

/** Soronként egy felirat; a pólón 60 karakternél hosszabb szöveg nem lenne olvasható. */
function nb_ai_admin_captions($text){
  return implode("\n", array_filter(array_map(function($line){ return nb_ai_clean($line, 60); }, nb_ai_lines($text)), 'strlen'));
}

function nb_ai_admin_collect_topics($rows){
  $out = [];
  $names = [];
  foreach ((array)$rows as $row) {
    $name = nb_ai_clean($row['name'] ?? '', 40);
    if ($name === '' || isset($names[mb_strtolower($name)])) continue;
    $names[mb_strtolower($name)] = true;
    $out[] = ['name'=>$name, 'group'=>($row['group'] ?? '') === 'Munka' ? 'Munka' : 'Hobbi', 'verified'=>nb_ai_admin_captions($row['verified'] ?? ''), 'ideas'=>nb_ai_admin_captions($row['ideas'] ?? ''), 'active'=>empty($row['active']) ? 0 : 1];
  }
  return $out;
}

function nb_ai_admin_collect_prompts($input){
  $out = [];
  foreach (nb_ai_default_prompts() as $key => $default) {
    $text = nb_ai_clean($input[$key] ?? '', 4000, true);
    $out[$key] = $text !== '' ? $text : $default;
  }
  return $out;
}

add_action('admin_post_nb_ai_save', function(){
  if (!current_user_can(nb_admin_capability())) wp_die(esc_html__('Nincs jogosultságod.', 'nb-designer'));
  check_admin_referer('nb_ai_save');
  $tab = sanitize_key($_POST['tab'] ?? '');
  $input = wp_unslash($_POST['nb_ai'] ?? []);
  $input = is_array($input) ? $input : [];
  // Az utolsó mező hiánya azt jelenti, hogy a szerver levágta az űrlapot (max_input_vars).
  if (empty($_POST['nb_ai_complete'])) {
    wp_safe_redirect(nb_ai_admin_url($tab, ['nb_ai_error'=>'truncated']));
    exit;
  }
  $stored = get_option(NB_AI_OPTION, []);
  $stored = is_array($stored) ? $stored : [];
  $reset = !empty($_POST['nb_ai_reset']);
  if ($tab === 'beallitasok') $stored = array_merge($stored, nb_ai_admin_collect_settings($input, $stored));
  elseif ($tab === 'stilusok') {
    $stored['styles'] = $reset ? nb_ai_default_styles() : nb_ai_admin_collect_styles($input['styles'] ?? []);
    $stored['styles_rev'] = NB_AI_STYLES_REV;
  }
  elseif ($tab === 'temak') {
    $stored['topics'] = $reset ? nb_ai_default_topics() : nb_ai_admin_collect_topics($input['topics'] ?? []);
    $stored['recipients'] = $reset ? nb_ai_default_recipients() : nb_ai_clean($input['recipients'] ?? '', 4000, true);
    $stored['occasions'] = $reset ? nb_ai_default_occasions() : nb_ai_clean($input['occasions'] ?? '', 4000, true);
  } elseif ($tab === 'promptok') {
    $stored['prompts'] = $reset ? nb_ai_default_prompts() : nb_ai_admin_collect_prompts($input['prompts'] ?? []);
    $stored['blocked_words'] = $reset ? nb_ai_default_blocked_words() : nb_ai_clean($input['blocked_words'] ?? '', 8000, true);
  }
  // A tervező és az ajándéktervező oldala is tartalmazza a stílusokat és témákat.
  if (update_option(NB_AI_OPTION, $stored, false)) nb_designer_purge_page_caches();
  wp_safe_redirect(nb_ai_admin_url($tab, ['updated'=>1]));
  exit;
});

/** Kapcsolatpróba: csak lekérdezi a két modellt, képet nem készít, ezért nem kerül pénzbe. */
add_action('wp_ajax_nb_ai_test', function(){
  check_ajax_referer('nb_ai_test');
  if (!current_user_can(nb_admin_capability())) wp_send_json_error('Nincs jogosultságod.', 403);
  $settings = nb_ai_settings();
  foreach (['image_model'=>'képmodell', 'text_model'=>'szövegmodell'] as $key => $label) {
    try {
      nb_ai_openai_request('models/'.rawurlencode($settings[$key]), null, [], 20);
    } catch (NB_AI_Error $e) {
      wp_send_json_error('Nem sikerült ('.$label.': '.$settings[$key].'). '.($e->detail ?: $e->getMessage()));
    }
  }
  wp_send_json_success('Rendben: a kulcs működik, és mindkét modell elérhető.');
});

add_action('admin_enqueue_scripts', function(){
  if (sanitize_key($_GET['page'] ?? '') !== NB_AI_ADMIN_PAGE) return;
  wp_enqueue_style('nb-admin', NB_DESIGNER_URL.'admin/css/admin.css', [], nb_designer_asset_version('admin/css/admin.css'));
  wp_enqueue_media();
  wp_enqueue_script('nb-ai-admin', NB_DESIGNER_URL.'admin/js/ai-admin.js', ['jquery','media-editor'], nb_designer_asset_version('admin/js/ai-admin.js'), true);
  wp_localize_script('nb-ai-admin', 'NB_AI_ADMIN', ['ajax'=>admin_url('admin-ajax.php'), 'nonce'=>wp_create_nonce('nb_ai_test')]);
});

/* --------------------------------------------------------------- Oldal */

function nb_ai_admin_dollar($value){
  return '$'.number_format_i18n(floatval($value), floatval($value) > 0 && floatval($value) < 1 ? 3 : 2);
}

function nb_ai_admin_render(){
  if (!current_user_can(nb_admin_capability())) return;
  nb_ai_install();
  $tabs = nb_ai_admin_tabs();
  $tab = sanitize_key($_GET['tab'] ?? '');
  if (!isset($tabs[$tab])) $tab = 'attekintes';
  $settings = nb_ai_settings();
  $key = nb_ai_key_info();
  ?>
  <div class="wrap nb-admin nb-admin-v2 nb-ai-admin">
    <header class="nb-page-header">
      <div><p class="nb-eyebrow"><?php echo esc_html('Nano Banana Terméktervező · v'.NB_DESIGNER_VERSION); ?></p><h1>AI képek</h1></div>
      <div class="nb-header-actions">
        <?php if ($key['key'] === ''): ?><a class="nb-status-pill is-warning" href="<?php echo esc_url(nb_ai_admin_url('beallitasok')); ?>"><span class="dashicons dashicons-warning" aria-hidden="true"></span>Hiányzik az OpenAI-kulcs</a>
        <?php else: ?><span class="nb-status-pill is-ok"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>Van OpenAI-kulcs</span><?php endif; ?>
        <a class="button" href="<?php echo esc_url(nb_ai_designer_url()); ?>" target="_blank" rel="noopener">Tervező</a>
        <a class="button" href="<?php echo esc_url(nb_ai_gift_url()); ?>" target="_blank" rel="noopener">AI ajándéktervező</a>
      </div>
    </header><hr class="wp-header-end">
    <?php if (!empty($_GET['updated'])): ?><div class="notice notice-success is-dismissible"><p>Beállítások elmentve.</p></div><?php endif; ?>
    <?php if (sanitize_key($_GET['nb_ai_error'] ?? '') === 'truncated'): ?><div class="notice notice-error"><p>Nem mentettük el, mert a szerver nem kapta meg az összes mezőt. A tárhelyen emeld meg a PHP <code>max_input_vars</code> értékét (például 5000-re), és próbáld újra.</p></div><?php endif; ?>
    <nav class="nb-subnav" aria-label="AI képek szakaszai">
      <?php foreach ($tabs as $slug => $label): ?><a href="<?php echo esc_url(nb_ai_admin_url($slug)); ?>"<?php echo $slug === $tab ? ' class="is-active" aria-current="page"' : ''; ?>><?php echo esc_html($label); ?></a><?php endforeach; ?>
    </nav>
    <?php if ($tab === 'attekintes'): nb_ai_admin_overview($settings); else: ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="nb-form" id="nb-ai-form" autocomplete="off">
      <input type="hidden" name="action" value="nb_ai_save">
      <input type="hidden" name="tab" value="<?php echo esc_attr($tab); ?>">
      <?php wp_nonce_field('nb_ai_save'); ?>
      <?php
      if ($tab === 'beallitasok') nb_ai_admin_settings_tab($settings, $key);
      elseif ($tab === 'stilusok') nb_ai_admin_styles_tab($settings);
      elseif ($tab === 'temak') nb_ai_admin_topics_tab($settings);
      else nb_ai_admin_prompts_tab($settings);
      ?>
      <?php if ($tab !== 'beallitasok'): ?><label class="nb-inline-toggle"><input type="checkbox" name="nb_ai_reset" value="1" data-nb-ai-reset> Visszaállítás az alapértékekre mentéskor (a saját módosításaid ezen a fülön elvesznek)</label><?php endif; ?>
      <input type="hidden" name="nb_ai_complete" value="1">
      <div class="nb-save-bar"><span class="nb-save-state" aria-live="polite">Nincs mentetlen módosítás</span><button class="button button-primary">Beállítások mentése</button></div>
    </form>
    <?php endif; ?>
  </div>
  <?php
}

function nb_ai_admin_overview($settings){
  global $wpdb;
  $table = nb_ai_table();
  $month = nb_ai_month_cost();
  $budget = floatval($settings['monthly_budget']);
  $today = intval($wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(images),0) FROM $table WHERE created_at >= %s AND status <> 'failed'", nb_ai_period_start())));
  $since = gmdate('Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS);
  $rows = $wpdb->get_results($wpdb->prepare("SELECT tool, COUNT(*) AS jobs, SUM(CASE WHEN status <> 'failed' THEN images ELSE 0 END) AS images, SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed, SUM(cost) AS cost FROM $table WHERE created_at >= %s GROUP BY tool ORDER BY cost DESC", $since), ARRAY_A) ?: [];
  $errors = $wpdb->get_results("SELECT tool, note, created_at FROM $table WHERE status = 'failed' ORDER BY id DESC LIMIT 10", ARRAY_A) ?: [];
  $labels = array_map(function($tool){ return $tool['label']; }, nb_ai_tools()) + ['recolor'=>'Átszínezés másik pólóhoz', 'understand'=>'Leírás értelmezése'];
  $files = glob(nb_ai_dir().'*.{png,jpg,webp}', GLOB_BRACE) ?: [];
  $size = array_sum(array_map(function($path){ return intval(@filesize($path)); }, $files));
  $last = intval(get_option('nb_ai_last_cleanup', 0));
  $levels = nb_ai_access_levels();
  ?>
  <div class="nb-ai-stats">
    <section class="nb-panel"><h2>Költség ebben a hónapban</h2><p class="nb-ai-big"><?php echo esc_html(nb_ai_admin_dollar($month)); ?> <small>a <?php echo esc_html(nb_ai_admin_dollar($budget)); ?> keretből</small></p>
      <progress max="100" value="<?php echo esc_attr($budget > 0 ? min(100, round($month / $budget * 100)) : 100); ?>">Keret</progress>
      <?php if ($month >= $budget): ?><p><strong>A keret elfogyott, a képkészítés szünetel.</strong></p><?php endif; ?></section>
    <section class="nb-panel"><h2>Ma készült képek</h2><p class="nb-ai-big"><?php echo esc_html(number_format_i18n($today)); ?></p><p class="description">Egy kép várható ára most kb. <?php echo esc_html(nb_ai_admin_dollar(nb_ai_image_estimate($settings))); ?>.</p></section>
    <section class="nb-panel"><h2>Ideiglenes képek</h2><p class="nb-ai-big"><?php echo esc_html(number_format_i18n(count($files))); ?> <small>fájl, <?php echo esc_html(size_format($size, 1) ?: '0 MB'); ?></small></p><p class="description"><?php echo esc_html($settings['keep_hours'].' óra után maguktól törlődnek. '.($last ? 'Utolsó takarítás: '.wp_date('Y. m. d. H:i', $last).'.' : 'Takarítás még nem futott.')); ?></p></section>
  </div>
  <section class="nb-panel">
    <div class="nb-panel-heading"><div><h2>Ki mit láthat</h2><p>A Beállítások fülön kapcsolhatod be a vásárlóknak.</p></div><a class="button" href="<?php echo esc_url(nb_ai_admin_url('beallitasok')); ?>">Módosítás</a></div>
    <ul class="nb-ai-access"><?php foreach (nb_ai_tools() as $slug => $tool): $level = $settings['access'][$slug]; ?><li><span><?php echo esc_html($tool['label']); ?></span><span class="nb-tag <?php echo $level === 'everyone' || $level === 'members' ? 'is-ok' : 'is-warning'; ?>"><?php echo esc_html($levels[$level] ?? $level); ?></span></li><?php endforeach; ?></ul>
  </section>
  <section class="nb-panel">
    <div class="nb-panel-heading"><div><h2>Az elmúlt 30 nap</h2><p>A költséget a szolgáltató válaszában kapott tokenszámokból és a beállított árakból számoljuk.</p></div></div>
    <div class="nb-table-wrap"><table class="nb-table"><thead><tr><th>Funkció</th><th>Kérés</th><th>Kész kép</th><th>Sikertelen</th><th>Költség</th></tr></thead><tbody>
    <?php foreach ($rows as $row): ?><tr><td><strong><?php echo esc_html($labels[$row['tool']] ?? $row['tool']); ?></strong></td><td><?php echo esc_html(number_format_i18n($row['jobs'])); ?></td><td><?php echo esc_html(number_format_i18n($row['images'])); ?></td><td><?php echo esc_html(number_format_i18n($row['failed'])); ?></td><td><?php echo esc_html(nb_ai_admin_dollar($row['cost'])); ?></td></tr><?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5">Még nem készült kép.</td></tr><?php endif; ?>
    </tbody></table></div>
    <p class="description">A háttértörlés a vásárló böngészőjében fut, nem kerül pénzbe, ezért itt nem szerepel.</p>
  </section>
  <?php if ($errors): ?>
  <section class="nb-panel">
    <div class="nb-panel-heading"><div><h2>Legutóbbi hibák</h2></div></div>
    <div class="nb-table-wrap"><table class="nb-table"><thead><tr><th>Mikor</th><th>Funkció</th><th>Ok</th></tr></thead><tbody>
    <?php foreach ($errors as $row): ?><tr><td><?php echo esc_html(get_date_from_gmt($row['created_at'], 'Y. m. d. H:i')); ?></td><td><?php echo esc_html($labels[$row['tool']] ?? $row['tool']); ?></td><td><?php echo esc_html($row['note'] ?: 'Ismeretlen'); ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </section>
  <?php endif;
}

function nb_ai_admin_select($name, $options, $current, $label){
  $html = '<label class="nb-field"><span>'.esc_html($label).'</span><select name="nb_ai'.esc_attr($name).'">';
  foreach ($options as $value => $text) $html .= '<option value="'.esc_attr($value).'"'.selected((string)$value, (string)$current, false).'>'.esc_html($text).'</option>';
  return $html.'</select></label>';
}

function nb_ai_admin_input($name, $value, $label, $hint = '', $attributes = 'type="number" min="0" step="1"'){
  return '<label class="nb-field"><span>'.esc_html($label).'</span><input '.$attributes.' name="nb_ai['.esc_attr($name).']" value="'.esc_attr($value).'">'.($hint !== '' ? '<small class="description">'.esc_html($hint).'</small>' : '').'</label>';
}

function nb_ai_admin_settings_tab($settings, $key){
  $own = (string)(get_option(NB_AI_OPTION, [])['api_key'] ?? '') !== '';
  $sources = [
    'config'      => 'A wp-config.php fájlban megadott kulcsot használjuk.',
    'own'         => 'Az itt megadott kulcsot használjuk.',
    'formemockup' => 'A Forme Mockup bővítményben már beállított kulcsot használjuk. Csak akkor írj be ide másikat, ha a képtervezést külön kulccsal szeretnéd mérni.',
    ''            => 'Nincs kulcs, ezért az AI-funkciók (a háttértörlés kivételével) nem látszanak. Az OpenAI oldalán, az API keys menüben hozhatsz létre egyet.',
  ];
  $models = nb_ai_image_models();
  if (!isset($models[$settings['image_model']])) $models[$settings['image_model']] = $settings['image_model'];
  ?>
  <section class="nb-panel">
    <div class="nb-panel-heading"><div><h2>OpenAI-kapcsolat</h2><p><?php echo esc_html($sources[$key['source']]); ?></p></div><button type="button" class="button" data-nb-ai-test<?php disabled($key['key'], ''); ?>>Kapcsolat ellenőrzése</button></div>
    <p class="nb-ai-test" role="status" data-nb-ai-test-result hidden></p>
    <div class="nb-ai-grid">
      <label class="nb-field"><span>API-kulcs</span><input type="password" name="nb_ai[api_key]" value="" autocomplete="new-password" placeholder="<?php echo esc_attr($own ? 'Mentve. Csak csere esetén írd be.' : 'sk-…'); ?>"><small class="description">Mentés után nem jelenik meg újra.</small></label>
      <?php if ($own): ?><label class="nb-inline-toggle"><input type="checkbox" name="nb_ai[api_key_remove]" value="1"> Az itt mentett kulcs törlése</label><?php endif; ?>
    </div>
  </section>
  <section class="nb-panel">
    <div class="nb-panel-heading"><div><h2>Ki láthatja?</h2><p>Hagyd „Csak én (admin)” állásban, amíg próbálod, utána kapcsold be a vásárlóknak.</p></div></div>
    <div class="nb-ai-grid"><?php foreach (nb_ai_tools() as $slug => $tool) echo nb_ai_admin_select('[access]['.$slug.']', nb_ai_access_levels(), $settings['access'][$slug], $tool['label']); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
  </section>
  <section class="nb-panel">
    <div class="nb-panel-heading"><div><h2>Keretek</h2><p>Az adminra nincs napi korlát, de az ő képei is beleszámítanak a havi költségbe.</p></div></div>
    <div class="nb-ai-grid">
      <?php
      // phpcs:disable WordPress.Security.EscapeOutput
      echo nb_ai_admin_input('monthly_budget', $settings['monthly_budget'], 'Havi költségkeret (USD)', 'Ha elfogy, a képkészítés a hónap végéig szünetel.', 'type="number" min="0" step="0.01"');
      echo nb_ai_admin_input('guest_daily', $settings['guest_daily'], 'Vendég képei naponta');
      echo nb_ai_admin_input('member_daily', $settings['member_daily'], 'Bejelentkezett vásárló képei naponta');
      echo nb_ai_admin_input('variants_gift', $settings['variants_gift'], 'Változat az ajándéktervezőben', 'Ennyi képből választhat a vevő egy kérésre.', 'type="number" min="1" max="4" step="1"');
      echo nb_ai_admin_input('variants_tool', $settings['variants_tool'], 'Változat a sima tervezőben', '', 'type="number" min="1" max="4" step="1"');
      echo nb_ai_admin_input('keep_hours', $settings['keep_hours'], 'Fel nem használt képek törlése (óra)', 'A pólóra tett kép a tervvel együtt megmarad.', 'type="number" min="1" max="168" step="1"');
      echo nb_ai_admin_input('max_parallel', $settings['max_parallel'], 'Egyszerre készülő kérések', 'A többi sorban vár. Osztott tárhelyen 2–3 a biztonságos.', 'type="number" min="1" max="10" step="1"');
      echo nb_ai_admin_input('ready_url', $settings['ready_url'], '„Kész mintákat nézek” gomb címe', 'Az elfogyott keretnél jelenik meg. Üresen hagyva nincs gomb.', 'type="url" placeholder="https://"');
      ?>
    </div>
  </section>
  <section class="nb-panel">
    <div class="nb-panel-heading"><div><h2>Minőség és modell</h2><p>Egy kép várható ára a mostani beállítással kb. <?php echo esc_html(nb_ai_admin_dollar(nb_ai_image_estimate($settings))); ?>.</p></div></div>
    <div class="nb-ai-grid">
      <?php
      echo nb_ai_admin_select('[quality]', nb_ai_qualities(), $settings['quality'], 'Minőség');
      echo nb_ai_admin_select('[size]', nb_ai_sizes(), $settings['size'], 'Képméret (képpont)');
      echo nb_ai_admin_select('[image_model]', $models, $settings['image_model'], 'Képmodell');
      echo nb_ai_admin_input('text_model', $settings['text_model'], 'Szövegmodell', 'A leírást értelmezi, és a kész képen visszaolvassa a feliratot.', 'type="text"');
      ?>
    </div>
    <label class="nb-inline-toggle"><input type="checkbox" name="nb_ai[caption_check]" value="1" <?php checked(!empty($settings['caption_check'])); ?>> A felirat visszaolvasása, és ha hibás, egyszeri automatikus javítás</label>
    <details class="nb-ai-details"><summary>Árak a költségszámításhoz (USD / 1 millió token)</summary>
      <div class="nb-ai-grid">
        <?php
        foreach (['price_image_out'=>'Kép, kimenet', 'price_image_in'=>'Kép, bemenet', 'price_text_in'=>'Szöveg, bemenet', 'price_text_out'=>'Szöveg, kimenet'] as $name => $label) echo nb_ai_admin_input($name, $settings[$name], $label, '', 'type="number" min="0" step="0.0001"');
        // phpcs:enable WordPress.Security.EscapeOutput
        ?>
      </div>
    </details>
  </section>
  <?php
}

function nb_ai_admin_style_row($index, $style){
  $name = 'nb_ai[styles]['.$index.']';
  $image = $style['id'] !== '' ? nb_ai_style_image($style) : '';
  ?>
  <details class="nb-ai-item"<?php echo $style['id'] === '' ? ' data-nb-ai-new' : ''; ?>>
    <summary><?php if ($image !== ''): ?><img src="<?php echo esc_url($image); ?>" alt="" width="44" height="44" loading="lazy"><?php endif; ?><strong><?php echo esc_html($style['name'] !== '' ? $style['name'] : ($style['kind'] === 'role' ? '＋ Új figura' : '＋ Új stílus')); ?></strong><?php if ($style['id'] !== '' && empty($style['active'])): ?><span class="nb-tag is-warning">Kikapcsolva</span><?php endif; ?></summary>
    <div class="nb-ai-item__body">
      <input type="hidden" name="<?php echo esc_attr($name); ?>[id]" value="<?php echo esc_attr($style['id']); ?>">
      <input type="hidden" name="<?php echo esc_attr($name); ?>[kind]" value="<?php echo esc_attr($style['kind']); ?>">
      <label class="nb-field"><span>Név</span><input type="text" maxlength="40" name="<?php echo esc_attr($name); ?>[name]" value="<?php echo esc_attr($style['name']); ?>"></label>
      <label class="nb-field"><span>Leírás a képkészítőnek</span><textarea rows="4" name="<?php echo esc_attr($name); ?>[prompt]"><?php echo esc_textarea($style['prompt']); ?></textarea></label>
      <div class="nb-ai-image" data-nb-ai-image>
        <input type="hidden" name="<?php echo esc_attr($name); ?>[image]" value="<?php echo esc_attr($style['image']); ?>">
        <button type="button" class="button" data-nb-ai-pick>Mintakép cseréje</button>
        <button type="button" class="button-link" data-nb-ai-clear<?php echo $style['image'] === '' ? ' hidden' : ''; ?>>Vissza az eredeti képre</button>
      </div>
      <label class="nb-inline-toggle"><input type="checkbox" name="<?php echo esc_attr($name); ?>[active]" value="1" <?php checked(!empty($style['active'])); ?>> Választható</label>
      <?php if ($style['kind'] === 'gift'): ?><label class="nb-inline-toggle"><input type="checkbox" name="<?php echo esc_attr($name); ?>[caption]" value="1" <?php checked(!empty($style['caption'])); ?>> Csak felirattal készülhet</label><?php endif; ?>
      <?php if ($style['id'] !== ''): ?><label class="nb-inline-toggle nb-ai-delete"><input type="checkbox" name="<?php echo esc_attr($name); ?>[delete]" value="1"> Törlés (mentéskor lép életbe)</label><?php endif; ?>
    </div>
  </details>
  <?php
}

function nb_ai_admin_styles_tab($settings){
  $index = 0;
  foreach (['gift'=>['Az ajándéktervező stílusai', 'Az űrlapon az első hat látszik azonnal, a többi a „Több stílus” gombra.'], 'portrait'=>['Portréstílusok', 'A fényképből készülő portré stílusai a tervezőben és az ajándéktervezőben.'], 'role'=>['Vicces szerepek', 'Figurák, akiknek a bőrébe a fotón látható ember vagy állat bújik. A leírásba a ruhát, a kellékeket és a hangulatot írd.']] as $kind => [$title, $note]) {
    echo '<section class="nb-panel"><div class="nb-panel-heading"><div><h2>'.esc_html($title).'</h2><p>'.esc_html($note).' A mintaképek rajzolt példák, saját kész képre cserélheted őket.</p></div></div><div class="nb-ai-list">';
    foreach ($settings['styles'] as $style) if ($style['kind'] === $kind) nb_ai_admin_style_row($index++, $style);
    for ($i = 0; $i < 2; $i++) nb_ai_admin_style_row($index++, ['id'=>'', 'name'=>'', 'kind'=>$kind, 'prompt'=>'', 'caption'=>0, 'image'=>'', 'active'=>1]);
    echo '</div></section>';
  }
}

function nb_ai_admin_topic_row($index, $topic){
  $name = 'nb_ai[topics]['.$index.']';
  $verified = count(nb_ai_lines($topic['verified']));
  $ideas = count(nb_ai_lines($topic['ideas']));
  ?>
  <details class="nb-ai-item">
    <summary><strong><?php echo esc_html($topic['name'] !== '' ? $topic['name'] : '＋ Új téma'); ?></strong><?php if ($topic['name'] !== ''): ?><?php if ($verified): ?><span class="nb-tag is-ok"><?php echo esc_html($verified); ?> igazolt</span><?php endif; ?><span class="nb-tag"><?php echo esc_html($ideas); ?> ötlet</span><?php if (empty($topic['active'])): ?><span class="nb-tag is-warning">Kikapcsolva</span><?php endif; endif; ?></summary>
    <div class="nb-ai-item__body">
      <input type="hidden" name="<?php echo esc_attr($name); ?>[group]" value="<?php echo esc_attr($topic['group']); ?>">
      <label class="nb-field"><span>Név</span><input type="text" maxlength="40" name="<?php echo esc_attr($name); ?>[name]" value="<?php echo esc_attr($topic['name']); ?>"><small class="description">Töröld ki, ha a témát törölni szeretnéd.</small></label>
      <label class="nb-field"><span>Igazolt feliratok</span><textarea rows="4" name="<?php echo esc_attr($name); ?>[verified]" placeholder="Amelyekről tudod, hogy keresettek"><?php echo esc_textarea($topic['verified']); ?></textarea></label>
      <label class="nb-field"><span>Ötletek</span><textarea rows="5" name="<?php echo esc_attr($name); ?>[ideas]"><?php echo esc_textarea($topic['ideas']); ?></textarea></label>
      <label class="nb-inline-toggle"><input type="checkbox" name="<?php echo esc_attr($name); ?>[active]" value="1" <?php checked(!empty($topic['active'])); ?>> Választható</label>
    </div>
  </details>
  <?php
}

function nb_ai_admin_topics_tab($settings){
  ?>
  <section class="nb-panel"><div class="nb-panel-heading"><div><h2>Felirattár</h2><p>Soronként egy felirat. A vevőnek előbb az igazoltakat ajánljuk, utána az ötleteket, és nem látja, melyik melyik. A <code>{ki}</code> helyére a megajándékozott kerül: „{ki} horgászni ment” → „Apa horgászni ment”.</p></div></div>
  <p class="description">Az előre felvett feliratok saját ötletek, nincs mögöttük piackutatás. Amelyik beválik, tedd át az igazoltak közé.</p></section>
  <?php
  $index = 0;
  foreach (['Hobbi'=>'Hobbik', 'Munka'=>'Munkák'] as $group => $title) {
    echo '<section class="nb-panel"><div class="nb-panel-heading"><div><h2>'.esc_html($title).'</h2></div></div><div class="nb-ai-list">';
    foreach ($settings['topics'] as $topic) if ($topic['group'] === $group) nb_ai_admin_topic_row($index++, $topic);
    for ($i = 0; $i < 3; $i++) nb_ai_admin_topic_row($index++, ['name'=>'', 'group'=>$group, 'verified'=>'', 'ideas'=>'', 'active'=>1]);
    echo '</div></section>';
  }
  ?>
  <section class="nb-panel"><div class="nb-panel-heading"><div><h2>Kinek és milyen alkalomra</h2></div></div>
    <div class="nb-ai-grid">
      <label class="nb-field"><span>Kinek lesz?</span><textarea rows="12" name="nb_ai[recipients]"><?php echo esc_textarea($settings['recipients']); ?></textarea><small class="description">Soronként: Kinek | Megszólítás. Például: Apának | Apa. Megszólítás nélkül a {ki}-t tartalmazó feliratokat nem ajánljuk.</small></label>
      <label class="nb-field"><span>Alkalmak</span><textarea rows="12" name="nb_ai[occasions]"><?php echo esc_textarea($settings['occasions']); ?></textarea><small class="description">Soronként egy.</small></label>
    </div>
  </section>
  <?php
}

function nb_ai_admin_prompts_tab($settings){
  $labels = ['gift'=>'AI ajándéktervező', 'design'=>'Képtervezés leírásból', 'portrait'=>'AI-portré fotóból', 'role'=>'Vicces szerepek (a {stilus} helyére a figura leírása kerül)', 'cartoon'=>'Rajzfilmfigura', 'caricature'=>'Karikatúra', 'recolor'=>'Átszínezés másik pólóhoz', 'kozos'=>'Közös rész, minden kép végére odakerül'];
  ?>
  <section class="nb-panel"><div class="nb-panel-heading"><div><h2>Promptsablonok</h2><p>Ezt kapja meg a képkészítő. Használható jelek: <code>{stilus}</code> <code>{tema}</code> <code>{kinek}</code> <code>{alkalom}</code> <code>{keres}</code> <code>{leiras}</code> <code>{felirat}</code> <code>{polo}</code> <code>{polo_rovid}</code>. Az a sor, amelyikben minden jel üres marad, kimarad.</p></div></div>
    <?php foreach (nb_ai_default_prompts() as $key => $unused): ?>
    <label class="nb-field nb-ai-prompt"><span><?php echo esc_html($labels[$key] ?? $key); ?></span><textarea rows="7" name="nb_ai[prompts][<?php echo esc_attr($key); ?>]"><?php echo esc_textarea($settings['prompts'][$key]); ?></textarea></label>
    <?php endforeach; ?>
  </section>
  <section class="nb-panel"><div class="nb-panel-heading"><div><h2>Tiltott szavak</h2><p>Védett figurák, márkák, klubok. Soronként egy. A szó elején illeszkedik, így a toldalékos alakok is megakadnak.</p></div></div>
    <label class="nb-field"><span>Tiltott szavak</span><textarea rows="10" name="nb_ai[blocked_words]"><?php echo esc_textarea($settings['blocked_words']); ?></textarea></label>
  </section>
  <?php
}
