<?php
/**
 * Csak eldobható teszt-WordPressbe: wp-content/mu-plugins/ alá másolva az OpenAI helyett helyi utánzat válaszol,
 * és semmilyen kérés nem megy ki a hálózatra. Az állapotát a wp-content/nb-ai-test/ mappában tartja.
 * A tests/ai/setup.php csak akkor hajlandó futni, ha ez a fájl aktív.
 */
if (!defined('ABSPATH')) exit;
define('NB_AI_TEST_STATE', WP_CONTENT_DIR.'/nb-ai-test/');
wp_mkdir_p(NB_AI_TEST_STATE);
// WooCommerce nélkül is legyen, aki eléri az adminoldalt.
add_filter('nb_designer_admin_capability', function(){ return 'manage_options'; });
function nb_ai_test_log($row){ file_put_contents(NB_AI_TEST_STATE.'openai.log', json_encode($row, JSON_UNESCAPED_UNICODE)."\n", FILE_APPEND|LOCK_EX); }
function nb_ai_test_valasz($code, $body){ return ['headers'=>[], 'body'=>json_encode($body, JSON_UNESCAPED_UNICODE), 'response'=>['code'=>$code, 'message'=>''], 'cookies'=>[], 'filename'=>null]; }
function nb_ai_test_png($size, $caption, $tone){
  [$w, $h] = array_map('intval', explode('x', $size));
  $im = imagecreatetruecolor($w, $h); imagealphablending($im, false); imagesavealpha($im, true);
  imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127)); imagealphablending($im, true);
  $c = [[248,203,82],[240,137,59],[217,72,47],[140,47,85],[47,128,134]]; $r = random_int(0, 4);
  for ($i = 0; $i < 4; $i++) { $k = $c[($r + $i) % 5]; imagefilledellipse($im, intval($w / 2), intval($h * .38), intval($w * (.84 - .2 * $i)), intval($w * (.84 - .2 * $i)), imagecolorallocate($im, ...$k)); }
  if ($caption !== '' && is_file(getenv('NB_AI_TEST_FONT') ?: '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf')) { $f = getenv('NB_AI_TEST_FONT') ?: '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf'; $z = 90; do { $z -= 4; $b = imagettfbbox($z, 0, $f, $caption); } while ($b[2] - $b[0] > $w * .92); $q = $tone === 'light' ? 30 : 250; imagettftext($im, $z, 0, intval(($w - $b[2] + $b[0]) / 2), intval($h * .88), imagecolorallocate($im, $q, $q, $q), $f, $caption); }
  ob_start(); imagepng($im, null, 3); return ob_get_clean();
}
add_filter('pre_http_request', function($pre, $args, $url){
  if (strpos($url, 'https://api.openai.com/') !== 0) return new WP_Error('http', 'cURL error 6: nincs hálózat a tesztben');
  $path = substr($url, strlen('https://api.openai.com/v1/'));
  $mode = @json_decode((string)@file_get_contents(NB_AI_TEST_STATE.'mod.json'), true) ?: [];
  if (($args['headers']['Authorization'] ?? '') !== 'Bearer sk-teszt-0123456789abcdefghij') return nb_ai_test_valasz(401, ['error'=>['code'=>'invalid_api_key', 'message'=>'x']]);
  if (strpos($path, 'models/') === 0) { nb_ai_test_log(['path'=>$path]); return in_array(substr($path, 7), ['gpt-image-2.6-flare','gpt-6.1-terra'], true) ? nb_ai_test_valasz(200, ['id'=>substr($path, 7)]) : nb_ai_test_valasz(404, ['error'=>['code'=>'model_not_found']]); }
  if ($path === 'images/generations' || $path === 'images/edits') {
    $files = 0;
    if ($path === 'images/edits') {
      preg_match('/boundary=(\S+)/', $args['headers']['Content-Type'], $m); $p = [];
      foreach (explode('--'.$m[1], $args['body']) as $part) { if (!preg_match('/name="([^"]+)"(; filename="([^"]+)")?/', $part, $q)) continue; $value = substr($part, strpos($part, "\r\n\r\n") + 4, -2); if (isset($q[3])) { $files++; $info = @getimagesizefromstring($value); if (!$info) return nb_ai_test_valasz(400, ['error'=>['code'=>'invalid_image']]); } else $p[$q[1]] = $value; }
      if (!$files) return nb_ai_test_valasz(400, ['error'=>['code'=>'missing_image']]);
    } else $p = json_decode($args['body'], true);
    nb_ai_test_log(['path'=>$path, 'photos'=>$files] + $p);
    foreach (['model','prompt','n','size','quality','background','output_format'] as $k) if (!isset($p[$k])) return nb_ai_test_valasz(400, ['error'=>['code'=>'missing_'.$k]]);
    usleep(intval(($mode['varj'] ?? 1.2) * 1000000));
    if (strpos($p['prompt'], 'TILTOTT') !== false) return nb_ai_test_valasz(400, ['error'=>['code'=>'moderation_blocked', 'message'=>'x']]);
    if (strpos($p['prompt'], 'HIBA') !== false) return nb_ai_test_valasz(500, ['error'=>['code'=>'server_error', 'message'=>'x']]);
    $caption = preg_match('/kezetekkel együtt: „(.*?)”/u', $p['prompt'], $m) ? $m[1] : ''; $tone = preg_match('/^Világos|világos \(fehér\)/mu', $p['prompt']) ? 'light' : 'dark';
    $data = []; for ($i = 0; $i < intval($p['n']); $i++) $data[] = ['b64_json'=>base64_encode(nb_ai_test_png($p['size'], $caption, $tone))];
    return nb_ai_test_valasz(200, ['created'=>time(), 'data'=>$data, 'usage'=>['input_tokens'=>220 + 900 * $files, 'output_tokens'=>1400 * intval($p['n']), 'total_tokens'=>0]]);
  }
  if ($path === 'responses') {
    $p = json_decode($args['body'], true); $part = $p['input'][0]['content'][0];
    if ($part['type'] === 'input_image') {
      // A visszaolvasást a mod.json vezérli: ennyi alkalommal hibás.
      $bad = intval($mode['hibas_felirat'] ?? 0); if ($bad > 0) { $mode['hibas_felirat'] = $bad - 1; file_put_contents(NB_AI_TEST_STATE.'mod.json', json_encode($mode)); }
      global $wpdb; $row = $wpdb->get_var("SELECT request FROM {$wpdb->prefix}nb_ai_jobs WHERE status='running' ORDER BY updated_at DESC LIMIT 1");
      $answer = ['text'=>$bad > 0 ? 'Kapsára vrok' : mb_strtoupper(json_decode($row, true)['caption'] ?? '', 'UTF-8')];
    } else {
      $t = $part['text']; $pick = function($list, $map) use ($t){ foreach ($map as $re => $v) if (preg_match($re, $t) && in_array($v, $list, true)) return $v; return ''; }; $e = $p['text']['format']['schema']['properties'];
      $answer = ['recipient'=>$pick($e['recipient']['enum'], ['/apuk|apám/iu'=>'Apának', '/kollég/iu'=>'Kollégának']), 'topic'=>$pick($e['topic']['enum'], ['/horgász/iu'=>'Horgászat', '/tűzolt/iu'=>'Tűzoltó']), 'topic_text'=>preg_match('/méhész/iu', $t) ? 'méhészkedés' : '', 'occasion'=>$pick($e['occasion']['enum'], ['/születésnap/iu'=>'Születésnapra', '/nyugdíj/iu'=>'Nyugdíjazásra']), 'style'=>$pick($e['style']['enum'], ['/retr/iu'=>'Retro sunset']), 'caption'=>preg_match('/„(.+?)”/u', $t, $m) ? $m[1] : 'Kitalált felirat', 'wish'=>preg_match('/ponty/iu', $t) ? 'nagy ponty legyen rajta' : ''];
    }
    nb_ai_test_log(['path'=>$path, 'kind'=>$part['type'], 'model'=>$p['model'], 'store'=>$p['store'], 'answer'=>$answer]);
    return nb_ai_test_valasz(200, ['output'=>[['type'=>'reasoning', 'content'=>[]], ['type'=>'message', 'content'=>[['type'=>'output_text', 'text'=>json_encode($answer, JSON_UNESCAPED_UNICODE)]]]], 'usage'=>['input_tokens'=>900, 'output_tokens'=>60]]);
  }
  return nb_ai_test_valasz(404, ['error'=>['code'=>'not_found']]);
}, 10, 3);
