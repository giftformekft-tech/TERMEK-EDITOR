<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * A katalógus termékeihez hozzáadja a WooCommerce árat (price_value, price_html, price_text)
 * és szinkronizálja a típus–szín beállításokat. A frontend és az admin felület is ezt használja.
 */
function nb_enrich_catalog_for_designer($settings){
  if (!empty($settings['catalog']) && is_array($settings['catalog'])){
    foreach($settings['catalog'] as $pid=>&$cfg){
      if (empty($cfg['title'])) $cfg['title'] = get_the_title($pid);
      unset($cfg['price_html'], $cfg['price_text']);
      unset($cfg['price_value']);
      if (function_exists('wc_get_product')) {
        $product_obj = wc_get_product($pid);
        if ($product_obj) {
          $display_price = '';
          if (function_exists('wc_get_price_to_display')) {
            $display_price = wc_get_price_to_display($product_obj);
          }
          if ($display_price !== '' && is_numeric($display_price)) {
            $cfg['price_value'] = (float)$display_price;
          }
          $price_html = $product_obj->get_price_html();
          if ($price_html === '' && $display_price !== '' && function_exists('wc_price')) {
            if ($display_price !== '') {
              $price_html = wc_price($display_price);
            }
          }
          if (is_string($price_html) && $price_html !== '') {
            $cfg['price_html'] = wp_kses_post($price_html);
            if (function_exists('wp_strip_all_tags')) {
              $plain = trim(wp_strip_all_tags($price_html));
              if ($plain !== '') {
                $cfg['price_text'] = $plain;
              }
            }
          }
          if (!isset($cfg['price_text']) || $cfg['price_text'] === '') {
            $raw_price = $product_obj->get_price();
            if ($raw_price !== '') {
              $cfg['price_text'] = (string)$raw_price;
            }
          }
        }
      }
      nb_sync_product_color_configuration($cfg, $settings);
    }
    unset($cfg);
  }
  return $settings;
}

/**
 * A tervező árkijelzéséhez termékenként a nyomat díja (típus|szín szerint, az üres kulcs az
 * alapérték), a méretfelárak és a kétoldalas felár, a bolt áfa-megjelenítése szerint.
 * Ugyanabból a számításból jön, mint a kosár ára.
 */
function nb_add_designer_display_fees($settings){
  if (empty($settings['catalog']) || !is_array($settings['catalog'])) return $settings;
  foreach ($settings['catalog'] as $pid => &$cfg){
    $product = function_exists('wc_get_product') ? wc_get_product($pid) : null;
    $shown = function($fee) use ($product){
      $fee = floatval($fee);
      return $fee > 0 && $product && function_exists('wc_get_price_to_display') ? floatval(wc_get_price_to_display($product, ['price'=>$fee])) : $fee;
    };
    $parts = function($key, $size = '', $double = false) use ($settings, $pid){
      [$type, $color] = array_pad(explode('|', (string)$key, 2), 2, '');
      $area = nb_design_physical_area($settings, ['product_id'=>$pid, 'type'=>$type, 'color'=>$color], 'front');
      return nb_print_fee_parts($settings, $pid, $type, $color, $size, $double, $area['width_mm'] * $area['height_mm'] / 100);
    };
    $print = [];
    foreach (array_merge([''], array_keys((array)($cfg['map'] ?? []))) as $key){
      $fee = $parts($key);
      $print[$key] = $shown($fee['print'] + $fee['base']);
    }
    $sizes = [];
    foreach ((array)($cfg['sizes'] ?? []) as $size){
      $fee = $parts('', $size)['size'];
      if ($fee > 0) $sizes[$size] = $shown($fee);
    }
    $cfg['display_fees'] = ['print'=>$print, 'sizes'=>(object)$sizes, 'double'=>$shown($parts('', '', true)['double'])];
  }
  unset($cfg);
  return $settings;
}

/**
 * A legnagyobb mentési kérés, amelyet a tárhely még kiszolgál; a script ehhez méri a nyomdai fájlt.
 * A mentés a kérés méretének kb. 3,5-szeresét foglalja a WordPress saját memóriáján felül.
 * 0, ha nincs korlát.
 */
function nb_designer_max_request_bytes($post_max_size, $memory_limit){
  $post_max = intval(wp_convert_hr_to_bytes($post_max_size));
  $memory = intval(wp_convert_hr_to_bytes($memory_limit));
  $caps = [];
  if ($post_max > 0) $caps[] = $post_max;
  if ($memory > 0) $caps[] = max(8 * MB_IN_BYTES, intval(($memory - 64 * MB_IN_BYTES) / 3.5));
  return $caps ? min($caps) : 0;
}

/** A tervező egy fájljának verziója: a fájl módosítási ideje is benne van, így frissítés után a böngésző és a gyorsítótár sem ad régit. */
function nb_designer_asset_version($relative){
  $version = defined('NB_DESIGNER_VERSION') ? NB_DESIGNER_VERSION : '1.7.11';
  $file = NB_DESIGNER_PATH.$relative;
  return file_exists($file) ? $version.'.'.filemtime($file) : $version;
}

/** Igaz, ha az aktuális oldal tartalmában ott a [nb_designer] shortcode. */
function nb_designer_is_page(){
  if (!is_singular()) return false;
  $post = get_post();
  return $post && has_shortcode((string)$post->post_content, 'nb_designer');
}

/**
 * A tervező stíluslapja, scriptjei és adatai. A <head>-ben töltődik, ha az oldal tartalmában
 * felismerjük a shortcode-ot; ha nem (oldalépítő, sablon, widget, mobil gyorsítótár), maga a
 * shortcode hívja meg megjelenítéskor. Többszöri hívás nem tölt be semmit kétszer.
 */
function nb_designer_enqueue_assets(){
  static $done = false;
  if ($done) return;
  $done = true;
  $css_version = nb_designer_asset_version('assets/css/designer.css');
  wp_enqueue_style('nb-designer', NB_DESIGNER_URL.'assets/css/designer.css', [], $css_version);
  wp_enqueue_script('fabric', 'https://cdn.jsdelivr.net/npm/fabric@5.3.0/dist/fabric.min.js', [], null, true);
  wp_enqueue_script('nb-qrcode', 'https://cdn.jsdelivr.net/npm/qrcode-generator@2.0.4/dist/qrcode.js', [], null, true);
  wp_enqueue_script('nb-qrcode-utf8', 'https://cdn.jsdelivr.net/npm/qrcode-generator@2.0.4/dist/qrcode_UTF8.js', ['nb-qrcode'], null, true);
  wp_enqueue_script('nb-designer', NB_DESIGNER_URL.'assets/js/designer-app.js', ['fabric','jquery','nb-qrcode-utf8'], nb_designer_asset_version('assets/js/designer-app.js'), true);
  $stored = nb_get_settings([]);
  $settings = is_array($stored) ? $stored : [];
  $cleaned = nb_clean_settings_unicode($settings);
  // Clean settings but do not save on frontend load
  $settings = nb_sync_mockup_references($cleaned);
  $appearance_css = nb_designer_appearance_inline_css($settings['appearance'] ?? []);
  wp_add_inline_style('nb-designer', $appearance_css);
  $settings = nb_add_designer_display_fees(nb_enrich_catalog_for_designer($settings));
  $initial_design_image_url = '';
  $nb_product_id = isset($_GET['nb_product']) ? absint($_GET['nb_product']) : 0;
  $nb_type = isset($_GET['nb_type']) ? sanitize_text_field(wp_unslash($_GET['nb_type'])) : '';
  if ($nb_product_id) {
    $attachment_id = (int) get_post_meta($nb_product_id, '_mg_last_design_attachment', true);
    if ($attachment_id) {
      $attachment_url = wp_get_attachment_url($attachment_id);
      if ($attachment_url) {
        $initial_design_image_url = $attachment_url;
      }
    }
    if ($initial_design_image_url === '') {
      $design_path = get_post_meta($nb_product_id, '_mg_last_design_path', true);
      if ($design_path) {
        $upload_dir = wp_upload_dir();
        $normalized_path = wp_normalize_path($design_path);
        $normalized_base = wp_normalize_path($upload_dir['basedir']);
        if (strpos($normalized_path, $normalized_base) === 0) {
          $relative_path = ltrim(substr($normalized_path, strlen($normalized_base)), '/');
          $initial_design_image_url = $upload_dir['baseurl'].'/'.$relative_path;
        }
      }
    }
  }
  $nb_design_id = 0;
  if (isset($_GET['nb_design_id'])) {
    $raw_design_id = absint($_GET['nb_design_id']);
    if ($raw_design_id) {
      $design_post = get_post($raw_design_id);
      if ($design_post && $design_post->post_type === 'nb_design') {
        $nb_design_id = $raw_design_id;
      }
    }
  }
  wp_localize_script('nb-designer','NB_DESIGNER',[
    'rest'  => esc_url_raw( rest_url('nb/v1/') ),
    'nonce' => wp_create_nonce('wp_rest'),
    'nonce_url' => esc_url_raw(admin_url('admin-ajax.php?action=nb_designer_nonce')),
    'max_request_bytes' => nb_designer_max_request_bytes((string)ini_get('post_max_size'), (string)ini_get('memory_limit')),
    'settings' => $settings,
    'initial_design_image_url' => $initial_design_image_url,
    'nb_product_id' => $nb_product_id,
    'nb_type' => $nb_type,
    'nb_design_id'  => $nb_design_id,
    // Ha egy gyorsító bővítmény kiszedi a stíluslapot az oldalból, a script ezekből tölti be újra.
    'css_url' => add_query_arg('ver', $css_version, NB_DESIGNER_URL.'assets/css/designer.css'),
    'appearance_css' => $appearance_css,
    'version' => defined('NB_DESIGNER_VERSION') ? NB_DESIGNER_VERSION : '',
  ]);
  if (function_exists('nb_ai_enqueue_designer')) nb_ai_enqueue_designer();
}

add_action('wp_enqueue_scripts', function(){
  if (nb_designer_is_page()) nb_designer_enqueue_assets();
});

add_action('admin_enqueue_scripts', function($hook){
  $adminPages = ['nb-designer','nb-designer-products','nb-designer-types','nb-designer-mockups','nb-designer-pricing','nb-designer-appearance','nb-designer-templates','nb-designer-designs','nb-designer-tools','nb-template-uploader'];
  $currentPage = isset($_GET['page']) ? sanitize_key($_GET['page']) : '';
  if ( in_array($currentPage, $adminPages, true) ) {
    // A médiatár csak a mockup könyvtárban kell (kép kiválasztása).
    if ($currentPage === 'nb-designer-mockups') wp_enqueue_media();
    $version = defined('NB_DESIGNER_VERSION') ? NB_DESIGNER_VERSION : '1.7.11';
    $assetVersion = function($relative) use ($version){
      $file = NB_DESIGNER_PATH.$relative;
      return file_exists($file) ? $version.'.'.filemtime($file) : $version;
    };
    wp_enqueue_style('nb-admin', NB_DESIGNER_URL.'admin/css/admin.css', [], $assetVersion('admin/css/admin.css'));
    // A fabric.js csak a mockup szerkesztőhöz kell; a többi oldal enélkül gyorsabban betölt.
    $adminDeps = ['jquery','wp-i18n'];
    if ($currentPage === 'nb-designer-mockups'){
      wp_enqueue_script('fabric', 'https://cdn.jsdelivr.net/npm/fabric@5.3.0/dist/fabric.min.js', [], null, true);
      $adminDeps[] = 'fabric';
    }
    wp_enqueue_script('nb-admin', NB_DESIGNER_URL.'admin/js/admin.js', $adminDeps, $assetVersion('admin/js/admin.js'), true);
    if ($currentPage === 'nb-designer-appearance'){
      wp_enqueue_style('nb-admin-appearance', NB_DESIGNER_URL.'admin/css/appearance.css', ['nb-admin'], $assetVersion('admin/css/appearance.css'));
      wp_enqueue_script('nb-admin-appearance', NB_DESIGNER_URL.'admin/js/appearance.js', ['jquery','nb-admin'], $assetVersion('admin/js/appearance.js'), true);
    }
    wp_set_script_translations('nb-admin', 'nb-designer', NB_DESIGNER_PATH.'languages');
    $stored = nb_get_settings([]);
    $adminSettings = is_array($stored) ? $stored : [];
    $adminSettings['appearance'] = nb_sanitize_designer_appearance($adminSettings['appearance'] ?? []);
    $cleanedAdmin = nb_clean_settings_unicode($adminSettings);
    if (wp_json_encode($cleanedAdmin) !== wp_json_encode($adminSettings)){
      $adminSettings = nb_sync_mockup_references($cleanedAdmin);
      nb_update_settings($adminSettings);
    } else {
      $adminSettings = nb_sync_mockup_references($cleanedAdmin);
    }
    $adminSettings = nb_enrich_catalog_for_designer($adminSettings);
    wp_localize_script('nb-admin','NB_ADMIN',[
      'nonce' => wp_create_nonce('nb_admin'),
      'restNonce' => wp_create_nonce('wp_rest'),
      'rest' => esc_url_raw(rest_url('nb/v1/admin/')),
      'historyUrl' => esc_url_raw(admin_url('admin.php?page=nb-designer-tools')),
      'ajax'  => admin_url('admin-ajax.php'),
      'settings' => $adminSettings,
      'appearanceDefaults' => nb_designer_appearance_defaults(),
    ]);
  }
});
