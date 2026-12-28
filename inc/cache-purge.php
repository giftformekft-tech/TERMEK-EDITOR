<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * A bővítmény frissítése után egyszer kiüríti a gyorsító bővítmények oldal-gyorsítótárát.
 * Különben egy korábban eltárolt (pl. külön mobil) oldalmásolat a régi, összevont CSS-re
 * hivatkozhat, és a tervező stílus nélkül jelenik meg – inkognitóban is, mert a szerver adja.
 */
function nb_designer_purge_page_caches(){
  // LiteSpeed Cache
  do_action('litespeed_purge_all');
  // WP Rocket
  if (function_exists('rocket_clean_domain')) rocket_clean_domain();
  if (function_exists('rocket_clean_minify')) rocket_clean_minify();
  // W3 Total Cache
  if (function_exists('w3tc_flush_all')) w3tc_flush_all();
  // WP Super Cache
  if (function_exists('wp_cache_clear_cache')) wp_cache_clear_cache();
  // WP Fastest Cache
  if (function_exists('wpfc_clear_all_cache')) wpfc_clear_all_cache(true);
  // SiteGround Optimizer
  if (function_exists('sg_cachepress_purge_cache')) sg_cachepress_purge_cache();
  // Autoptimize
  if (class_exists('autoptimizeCache') && method_exists('autoptimizeCache', 'clearall')) autoptimizeCache::clearall();
  // Breeze, Cache Enabler, Hummingbird, Nginx Helper
  do_action('breeze_clear_all_cache');
  do_action('cache_enabler_clear_complete_cache');
  do_action('wphb_clear_page_cache');
  do_action('rt_nginx_helper_purge_all');
}

/**
 * A tervező oldala a termékárakat is tartalmazza: ha egy tervezhető termék (vagy variációja)
 * ára megváltozik, a tárolt oldalmásolat már rossz árat mutatna.
 */
add_action('updated_post_meta', function($meta_id, $post_id, $meta_key){
  static $purged = false;
  if ($purged || $meta_key !== '_price') return;
  $settings = nb_get_settings([]);
  $products = array_map('absint', array_keys((array)($settings['catalog'] ?? [])));
  if (!in_array(absint($post_id), $products, true) && !in_array(absint(wp_get_post_parent_id($post_id)), $products, true)) return;
  $purged = true;
  nb_designer_purge_page_caches();
}, 10, 3);

/**
 * Friss biztonsági kód a gyorsítótárból kiszolgált oldalakhoz. Az oldalba írt kód legfeljebb
 * 24 óráig él, a tárolt oldal tovább is; az admin-ajax válaszát a gyorsítók nem tárolják.
 */
function nb_designer_ajax_fresh_nonce(){
  nocache_headers();
  wp_send_json(['nonce'=>wp_create_nonce('wp_rest')]);
}
add_action('wp_ajax_nb_designer_nonce', 'nb_designer_ajax_fresh_nonce');
add_action('wp_ajax_nopriv_nb_designer_nonce', 'nb_designer_ajax_fresh_nonce');

add_action('init', function(){
  if (!defined('NB_DESIGNER_VERSION')) return;
  if (get_option('nb_designer_purged_version') === NB_DESIGNER_VERSION) return;
  update_option('nb_designer_purged_version', NB_DESIGNER_VERSION, false);
  nb_designer_purge_page_caches();
}, 99);
