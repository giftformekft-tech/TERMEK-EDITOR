<?php
if ( ! defined('ABSPATH') ) exit;

/** Az AI ajándéktervező oldala ([nb_ai_gift]) és az AI-funkciók böngészőoldali adatai. */

const NB_AI_GIFT_SLUG = 'ai-ajandektervezo';

function nb_ai_gift_ensure_page(){
  if (get_option('nb_ai_gift_page_version') === '1') return;
  if (!get_page_by_path(NB_AI_GIFT_SLUG)) {
    $page_id = wp_insert_post([
      'post_title'   => 'AI ajándéktervező',
      'post_name'    => NB_AI_GIFT_SLUG,
      'post_status'  => 'publish',
      'post_type'    => 'page',
      'post_content' => '[nb_ai_gift]',
    ]);
    if (is_wp_error($page_id) || !$page_id) return;
  }
  update_option('nb_ai_gift_page_version', '1');
}
add_action('init', 'nb_ai_gift_ensure_page', 22);

function nb_ai_gift_url(){
  $page = get_page_by_path(NB_AI_GIFT_SLUG);
  return $page && $page->post_status === 'publish' ? get_permalink($page) : home_url('/'.NB_AI_GIFT_SLUG.'/');
}

function nb_ai_designer_url(){
  $page = get_page_by_path('tervezd-meg');
  return $page ? get_permalink($page) : home_url('/tervezd-meg/');
}

function nb_ai_is_gift_page(){
  if (!is_singular()) return false;
  $post = get_post();
  return $post && has_shortcode((string)$post->post_content, 'nb_ai_gift');
}

/** Az aktuális látogató által használható tervezőeszközök. */
function nb_ai_designer_tools(){
  static $tools = null;
  if ($tools !== null) return $tools;
  $settings = nb_ai_settings();
  $tools = [];
  foreach (array_keys(nb_ai_tools()) as $tool) {
    // Üres stíluslistával (az adminban mindet kikapcsolták) a fotós eszköznek nincs értelme.
    $kind = nb_ai_style_kinds()[$tool] ?? '';
    if ($tool !== 'gift' && $kind !== '' && !nb_ai_styles($kind, $settings)) continue;
    if (nb_ai_can($tool, $settings)) $tools[] = $tool;
  }
  return $tools;
}

/** Csak nyilvános adat: a kulcs, a promptok és a keretek nem kerülnek az oldalba. */
function nb_ai_client_config(){
  $settings = nb_ai_settings();
  $styles = function($kind) use ($settings){
    return array_values(array_map(function($style){
      return ['id'=>$style['id'], 'name'=>$style['name'], 'image'=>nb_ai_style_image($style), 'light'=>nb_ai_style_image($style, true), 'caption'=>!empty($style['caption'])];
    }, nb_ai_styles($kind, $settings)));
  };
  $login = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : wp_login_url(nb_ai_gift_url());
  return [
    'rest'         => esc_url_raw(rest_url('nb/v1/')),
    'nonce'        => wp_create_nonce('wp_rest'),
    'nonce_url'    => esc_url_raw(admin_url('admin-ajax.php?action=nb_designer_nonce')),
    'tools'        => nb_ai_designer_tools(),
    'styles'       => array_map($styles, nb_ai_style_kinds()),
    'tool_images'  => ['portrait'=>nb_ai_sample_image('popart'), 'role'=>nb_ai_sample_image('szerep-kiraly'), 'cartoon'=>nb_ai_sample_image('eszkoz-rajzfilm'), 'caricature'=>nb_ai_sample_image('eszkoz-karikatura')],
    'gift_url'     => nb_ai_gift_url(),
    'designer_url' => nb_ai_designer_url(),
    'login_url'    => esc_url_raw($login),
    'ready_url'    => esc_url_raw((string)$settings['ready_url']),
    'keep_hours'   => max(1, intval($settings['keep_hours'])),
    'cutout'       => [
      'script' => add_query_arg('ver', nb_designer_asset_version('assets/js/ai-cutout.js'), NB_DESIGNER_URL.'assets/js/ai-cutout.js'),
      'tf'     => NB_DESIGNER_URL.'assets/vendor/tfjs/tf.min.js',
      'model'  => NB_DESIGNER_URL.'assets/models/u2netp/',
    ],
  ];
}

function nb_ai_enqueue_client(){
  if (wp_script_is('nb-ai-client', 'registered')) return;
  wp_register_script('nb-ai-client', NB_DESIGNER_URL.'assets/js/ai-client.js', [], nb_designer_asset_version('assets/js/ai-client.js'), true);
  wp_localize_script('nb-ai-client', 'NB_AI', nb_ai_client_config());
}

/** A sima tervező oldalán hívja az inc/enqueue.php. */
function nb_ai_enqueue_designer(){
  if (!nb_ai_designer_tools()) return;
  nb_ai_enqueue_client();
  wp_enqueue_script('nb-designer-ai', NB_DESIGNER_URL.'assets/js/designer-ai.js', ['nb-ai-client','nb-designer'], nb_designer_asset_version('assets/js/designer-ai.js'), true);
}

function nb_ai_enqueue_gift(){
  static $done = false;
  if ($done || !nb_ai_can('gift')) return;
  $done = true;
  nb_ai_enqueue_client();
  $settings = nb_ai_settings();
  wp_enqueue_style('nb-ai-gift', NB_DESIGNER_URL.'assets/css/ai-gift.css', [], nb_designer_asset_version('assets/css/ai-gift.css'));
  wp_enqueue_script('nb-ai-gift', NB_DESIGNER_URL.'assets/js/ai-gift.js', ['nb-ai-client'], nb_designer_asset_version('assets/js/ai-gift.js'), true);
  wp_localize_script('nb-ai-gift', 'NB_AI_GIFT', [
    'recipients' => nb_ai_recipients($settings),
    'topics'     => nb_ai_topics($settings),
    'occasions'  => nb_ai_lines($settings['occasions']),
    'variants'   => max(1, min(4, intval($settings['variants_gift']))),
  ]);
}
add_action('wp_enqueue_scripts', function(){
  if (nb_ai_is_gift_page()) nb_ai_enqueue_gift();
});

add_shortcode('nb_ai_gift', function(){
  $allowed = nb_ai_can('gift');
  if ($allowed) nb_ai_enqueue_gift();
  ob_start();
  if ($allowed && !wp_style_is('nb-ai-gift', 'done')) {
    echo '<link rel="stylesheet" href="'.esc_url(add_query_arg('ver', nb_designer_asset_version('assets/css/ai-gift.css'), NB_DESIGNER_URL.'assets/css/ai-gift.css')).'" media="all">';
  }
  include NB_DESIGNER_PATH.'templates/ai-gift-page.php';
  return ob_get_clean();
});

add_filter('body_class', function($classes){
  if (nb_ai_is_gift_page()) $classes[] = 'nb-ai-gift-page';
  return $classes;
});

/** Amíg nem mindenkinek szól, a keresők ne vegyék fel az oldalt. */
add_filter('wp_robots', function($robots){
  if (nb_ai_is_gift_page() && (nb_ai_settings()['access']['gift'] ?? '') !== 'everyone') $robots['noindex'] = true;
  return $robots;
});
