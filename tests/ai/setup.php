<?php
/**
 * Segédparancsok a tests/ai/*.cjs tesztekhez. ÜRÍTI az AI-naplót és átírja a beállításokat,
 * ezért csak parancssorból fut, és csak ott, ahol az openai-mock.php aktív.
 *
 *   NB_WP_DIR=/eldobhato/wordpress NB_WP_URL=http://127.0.0.1:8099 php setup.php shop|reset|sql|hook|state …
 */
if (PHP_SAPI !== 'cli') exit;
$url = parse_url(getenv('NB_WP_URL') ?: 'http://127.0.0.1:8099');
$_SERVER['HTTP_HOST'] = $url['host'].(isset($url['port']) ? ':'.$url['port'] : '');
require rtrim((string)getenv('NB_WP_DIR'), '/').'/wp-load.php';
if (!defined('NB_AI_TEST_STATE')) { fwrite(STDERR, "Nincs bekapcsolva az openai-mock.php, ezért itt nem futtatható.\n"); exit(2); }
global $wpdb;
$command = $argv[1] ?? '';

if ($command === 'shop') {
  // Egy tervezhető póló két színben, a tervező oldala és két felhasználó (jelszó = név).
  if (!get_page_by_path('tervezd-meg')) wp_insert_post(['post_title'=>'Tervezd meg', 'post_name'=>'tervezd-meg', 'post_type'=>'page', 'post_status'=>'publish', 'post_content'=>'[nb_designer]']);
  foreach (['admin'=>'administrator', 'vevo'=>'subscriber'] as $name => $role) if (!username_exists($name)) wp_insert_user(['user_login'=>$name, 'user_pass'=>$name, 'user_email'=>$name.'@example.test', 'role'=>$role]);
  $shirt = function($file, $color){
    file_put_contents(NB_AI_TEST_STATE.$file.'.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="480" height="640" viewBox="0 0 480 640"><rect width="480" height="640" fill="#f7f6f2"/><path d="M165 75 60 120 20 235 105 265 135 205 125 550Q240 575 355 550L345 205 375 265 460 235 420 120 315 75Q240 120 165 75Z" fill="'.$color.'" stroke="#888" stroke-width="2"/></svg>');
    return ['image_url'=>content_url('nb-ai-test/'.$file.'.svg'), 'label'=>$file, 'canvas_w'=>480, 'canvas_h'=>640, 'area'=>['x'=>145, 'y'=>170, 'w'=>190, 'h'=>253, 'width_mm'=>300, 'height_mm'=>400, 'dpi'=>300]];
  };
  $colors = ['Fehér', 'Fekete'];
  nb_update_settings(['products'=>[1], 'types'=>['Póló'], 'type_products'=>['póló'=>1], 'color_palette'=>$colors, 'type_colors'=>['póló'=>$colors], 'double_sided_fee'=>1500, 'mockups'=>[$shirt('feher', '#fdfdfd'), $shirt('fekete', '#1c1c1f')],
    'catalog'=>[1=>['title'=>'Prémium póló', 'price_value'=>6990, 'price_text'=>'6 990 Ft', 'types'=>['Póló'], 'colors'=>$colors, 'sizes'=>['S','M','L','XL'], 'colors_by_type'=>['póló'=>$colors], 'map'=>['póló|fehér'=>['mockup_index'=>0, 'mockup_back_index'=>0], 'póló|fekete'=>['mockup_index'=>1, 'mockup_back_index'=>1]]]]]);
  // Egyszínű hátterű kép a feltöltéshez.
  $im = imagecreatetruecolor(1500, 1500); imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255)); imagefilledellipse($im, 750, 750, 1000, 1000, imagecolorallocate($im, 200, 30, 40)); imagejpeg($im, NB_AI_TEST_STATE.'foto.jpg', 88);
} elseif ($command === 'reset') {
  update_option('nb_ai_settings', array_merge(['api_key'=>'sk-teszt-0123456789abcdefghij'], json_decode($argv[2] ?? '{}', true) ?: []), false);
  $wpdb->query('TRUNCATE '.nb_ai_table());
  foreach (glob(nb_ai_dir().'*.*') as $file) if (basename($file) !== 'index.html') unlink($file);
  $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient%'");
  file_put_contents(NB_AI_TEST_STATE.'openai.log', '');
  file_put_contents(NB_AI_TEST_STATE.'mod.json', $argv[3] ?? '{}');
  wp_cache_flush();
} elseif ($command === 'sql') {
  $query = str_replace('{jobs}', nb_ai_table(), $argv[2] ?? '');
  echo stripos($query, 'select') === 0 ? $wpdb->get_var($query) : $wpdb->query($query);
} elseif ($command === 'hook') {
  if (($argv[2] ?? '') === 'run-last') do_action('nb_ai_run_job', intval($wpdb->get_var('SELECT MAX(id) FROM '.nb_ai_table())));
  else do_action('nb_ai_cleanup');
} elseif ($command === 'state') {
  $last = intval($wpdb->get_var('SELECT MAX(id) FROM '.nb_ai_table()));
  echo wp_json_encode(['raw'=>get_option('nb_ai_settings'), 's'=>nb_ai_settings(), 'topics'=>nb_ai_topics(), 'dir'=>nb_ai_dir(), 'scheduled'=>(bool)wp_next_scheduled('nb_ai_run_job', [$last])]);
}
