<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Képkérések: létrehozás, háttérben futtatás, állapot és képkiadás (nb/v1/ai/…).
 *
 * Egy kép akár két percig készül, ezért a kérés csak felveszi a feladatot. A munkát a böngésző
 * egy külön kérése indítja el (ai/run), és akkor is végigfut, ha a vevő közben elmegy az oldalról;
 * ha ez a kérés el sem indul, a WP-Cron veszi át. Az eredményt az oldal az ai/job végponton kérdezi le.
 */

function nb_ai_clean($text, $max, $multiline = false){
  $text = is_scalar($text) ? (string)$text : '';
  $text = $multiline ? sanitize_textarea_field($text) : sanitize_text_field($text);
  return trim(mb_substr($text, 0, $max));
}

/** Az idézőjelbe tett szöveg, ha a vevő így adta meg a feliratot. */
function nb_ai_quoted_caption($text){
  return preg_match('/[»„“"]([^«»„“”"]{1,60})[«»”“"]/u', (string)$text, $match) ? trim($match[1]) : '';
}

/** A feltöltött fotó (data URL) ellenőrzése és ideiglenes mentése. */
function nb_ai_store_photo($value){
  if (!is_string($value) || !preg_match('#^data:image/(png|jpeg|webp);base64,#', substr($value, 0, 40), $match)) {
    return new WP_Error('nb_ai_photo', 'Tölts fel egy fotót (JPG, PNG vagy WEBP).', ['status'=>400]);
  }
  if (strlen($value) > 12 * MB_IN_BYTES) return new WP_Error('nb_ai_photo', 'A fotó túl nagy. Válassz kisebbet.', ['status'=>413]);
  $data = base64_decode(substr($value, strlen($match[0])), true);
  $info = $data ? @getimagesizefromstring($data) : false;
  $types = [IMAGETYPE_PNG=>'png', IMAGETYPE_JPEG=>'jpg', IMAGETYPE_WEBP=>'webp'];
  if (!$info || !isset($types[$info[2]]) || max($info[0], $info[1]) > 4096) return new WP_Error('nb_ai_photo', 'Ezt a fotót nem sikerült megnyitni. Próbálj másikat.', ['status'=>400]);
  if (min($info[0], $info[1]) < 200) return new WP_Error('nb_ai_photo', 'Ez a fotó túl kicsi. Válassz nagyobbat.', ['status'=>400]);
  return nb_ai_store_file($data, $types[$info[2]]);
}

/** A kérés ellenőrzése és feldolgozása. Visszatérés: a feladat adatai vagy WP_Error. */
function nb_ai_prepare_request($params, $settings){
  $tool = sanitize_key($params['tool'] ?? '');
  $tools = nb_ai_tools();
  $recolor = $tool === 'recolor';
  if (!$recolor && (!isset($tools[$tool]) || $tool === 'background')) return new WP_Error('nb_ai_tool', 'Ismeretlen eszköz.', ['status'=>400]);
  // Az átszínezés egy itt készült képet igazít másik pólóhoz: annak jár, aki képet is készíthet.
  $allowed = $recolor
    ? array_filter(['design','portrait','cartoon','caricature','gift'], function($key) use ($settings){ return nb_ai_can($key, $settings); })
    : nb_ai_can($tool, $settings);
  if (!$allowed) return new WP_Error('nb_ai_access', 'Ez a funkció most nem érhető el.', ['status'=>403]);

  $gift = ($params['context'] ?? '') === 'gift';
  $data = [
    'text'      => nb_ai_clean($params['text'] ?? '', 500, true),
    'recipient' => nb_ai_clean($params['recipient'] ?? '', 60),
    'topic'     => nb_ai_clean($params['topic'] ?? '', 60),
    'occasion'  => nb_ai_clean($params['occasion'] ?? '', 60),
    'caption'   => nb_ai_clean($params['caption'] ?? '', 60),
    'wish'      => nb_ai_clean($params['wish'] ?? '', 200),
    'tone'      => ($params['tone'] ?? '') === 'light' ? 'light' : 'dark',
    'context'   => $gift ? 'gift' : 'designer',
  ];
  $word = nb_ai_blocked_word(implode(' ', [$data['text'], $data['topic'], $data['caption'], $data['wish']]), $settings);
  if ($word !== '') {
    return new WP_Error('nb_ai_blocked', 'Védett figurát, márkát vagy klubot nem készíthetünk („'.$word.'”). Írd le inkább saját szavaiddal, milyen hangulatú képet szeretnél.', ['status'=>422]);
  }

  $styles = $tool === 'gift' ? nb_ai_styles('gift', $settings) : ($tool === 'portrait' ? nb_ai_styles('portrait', $settings) : []);
  if ($styles) {
    $style = $styles[sanitize_key($params['style'] ?? '')] ?? null;
    if (!$style) return new WP_Error('nb_ai_style', 'Válassz stílust.', ['status'=>400]);
    if (!empty($style['caption']) && $data['caption'] === '') return new WP_Error('nb_ai_caption', 'Ehhez a stílushoz kell felirat. Válassz egyet, vagy írj sajátot.', ['status'=>400]);
    $data['style'] = $style['name'];
    $data['style_prompt'] = $style['prompt'];
  }
  if ($tool === 'gift' && ($data['recipient'] === '' || $data['topic'] === '')) return new WP_Error('nb_ai_missing', 'Add meg, kinek lesz, és mi a hobbija vagy a munkája.', ['status'=>400]);
  if ($tool === 'design') {
    if (mb_strlen($data['text']) < 3) return new WP_Error('nb_ai_missing', 'Írd le pár szóval, mit szeretnél a pólóra.', ['status'=>400]);
    $data['caption'] = nb_ai_quoted_caption($data['text']);
  }
  $needs_photo = $recolor || !empty($tools[$tool]['photo']);
  if ($needs_photo && !$recolor && empty($params['consent'])) return new WP_Error('nb_ai_consent', 'A fotóhoz pipáld be a hozzájárulást.', ['status'=>400]);

  return [
    'tool'   => $tool,
    'data'   => $data,
    'images' => $recolor ? 1 : max(1, min(4, intval($settings[$gift ? 'variants_gift' : 'variants_tool']))),
    'photo'  => $needs_photo,
  ];
}

function nb_ai_quota_error($quota){
  $member = is_user_logged_in();
  return new WP_Error('nb_ai_quota', $quota['left'] > 0
    ? 'Ma már csak '.$quota['left'].' képed maradt, ehhez több kell.'
    : 'Mára elfogytak az ingyenes képeid.'.($member ? ' Holnap újra készíthetsz.' : ' Bejelentkezve ma még készíthetsz.'),
    ['status'=>429, 'member'=>$member, 'left'=>$quota['left']]);
}

function nb_ai_paused_error(){
  return new WP_Error('nb_ai_paused', nb_ai_is_admin()
    ? 'Elfogyott a havi AI-költségkeret. Az AI képek adminoldalon emelheted meg.'
    : 'Az AI-képtervezés most szünetel. Nézz vissza később, addig a tervező többi része működik.', ['status'=>503]);
}

/** Új feladat felvétele. A keretet a beszúrás után is ellenőrizzük, hogy két egyszerre indított kérés se léphesse túl. */
function nb_ai_create_job($params){
  global $wpdb;
  $settings = nb_ai_settings();
  $request = nb_ai_prepare_request($params, $settings);
  if (is_wp_error($request)) return $request;

  $estimate = nb_ai_image_estimate($settings) * $request['images'];
  if (nb_ai_budget_left($settings) < $estimate) return nb_ai_paused_error();
  $quota = nb_ai_quota($settings);
  if ($quota['left'] !== null && $quota['left'] < $request['images']) return nb_ai_quota_error($quota);

  $data = $request['data'];
  $visitor = nb_ai_visitor();
  try {
    if ($request['photo']) {
      $photo = nb_ai_store_photo($params['photo'] ?? '');
      if (is_wp_error($photo)) return $photo;
      $data['photo'] = $photo;
    }
    $data['prompt'] = nb_ai_build_prompt($request['tool'], $data, $settings);
    unset($data['style_prompt']);
    $key = bin2hex(random_bytes(20));
    $now = nb_ai_now();
    $ok = $wpdb->insert(nb_ai_table(), [
      'job_key'=>$key, 'owner'=>$visitor['owner'], 'ip_hash'=>$visitor['ip'], 'tool'=>$request['tool'], 'status'=>'queued',
      'images'=>$request['images'], 'cost'=>$estimate, 'model'=>nb_ai_model_tag($settings),
      'request'=>wp_json_encode($data, JSON_UNESCAPED_UNICODE), 'result'=>'', 'created_at'=>$now, 'updated_at'=>$now,
    ]);
    if (!$ok) throw new NB_AI_Error('A kérést most nem sikerült elindítani. Próbáld újra.');
  } catch (NB_AI_Error $e) {
    nb_ai_delete_files([$data['photo'] ?? '']);
    return new WP_Error('nb_ai_failed', $e->getMessage(), ['status'=>500]);
  }
  $id = intval($wpdb->insert_id);
  if ($quota['left'] !== null && nb_ai_used_today('owner', $visitor['owner']) > $quota['limit']) {
    nb_ai_delete_files([$data['photo'] ?? '']);
    $wpdb->delete(nb_ai_table(), ['id'=>$id]);
    return nb_ai_quota_error(['left'=>0]);
  }
  // Tartalék, ha a böngésző indító kérése nem ér célba.
  wp_schedule_single_event(time() + 45, 'nb_ai_run_job', [$id]);
  return ['job'=>$key, 'images'=>$request['images'], 'left'=>nb_ai_quota($settings)['left']];
}

/** Lefoglalja és végigviszi a feladatot. Többször is hívható, egy feladat csak egyszer fut. */
function nb_ai_run_job($id){
  global $wpdb;
  $id = intval($id);
  $table = nb_ai_table();
  $settings = nb_ai_settings();
  nb_ai_fail_stalled();
  // Kevés PHP-folyamat fut egyszerre a tárhelyen: a sok kép egymás után készül, a webshop közben is kiszolgál.
  // A számlálás és a lefoglalás egy zár alatt fut, hogy az egyszerre indított kérések se léphessék túl a határt.
  $lock = $table.'_run';
  $locked = $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 5)', $lock)) === '1';
  $running = intval($wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status = 'running'"));
  $free = $locked && $running < max(1, intval($settings['max_parallel']));
  $claimed = $free && $wpdb->query($wpdb->prepare("UPDATE $table SET status = 'running', updated_at = %s WHERE id = %d AND status = 'queued'", nb_ai_now(), $id));
  if ($locked) $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
  if (!$free) {
    $wpdb->query($wpdb->prepare("UPDATE $table SET updated_at = %s WHERE id = %d AND status = 'queued'", nb_ai_now(), $id));
    if (wp_doing_cron()) wp_schedule_single_event(time() + 60, 'nb_ai_run_job', [$id]);
    return;
  }
  if (!$claimed) return;
  wp_clear_scheduled_hook('nb_ai_run_job', [$id]);
  ignore_user_abort(true);
  if (function_exists('set_time_limit')) @set_time_limit(700);

  $job = nb_ai_job_row($wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id), ARRAY_A));
  $request = $job['request'];
  $safety_id = $job['owner'];
  $result = ['stage'=>'draw', 'images'=>[]];
  $cost = 0;
  try {
    $photo = nb_ai_file_path($request['photo'] ?? '');
    $made = nb_ai_openai_images($request['prompt'], $job['images'], $photo !== '' ? [$photo] : [], $settings, $safety_id);
    $cost = $made['cost'];
    foreach ($made['images'] as $png) $result['images'][] = nb_ai_store_image($png);
    $caption = $request['caption'] ?? '';
    if ($caption !== '' && !empty($settings['caption_check']) && $job['tool'] !== 'recolor') {
      $result['stage'] = 'check';
      nb_ai_update_job($id, ['result'=>$result, 'cost'=>$cost]);
      foreach ($made['images'] as $index => $png) {
        $check = nb_ai_check_caption($png, $caption, $request['tone'], $settings, $safety_id);
        $cost += $check['cost'];
        if ($check['ok'] === false && nb_ai_budget_left($settings) > 0) {
          // Hibás felirat: egyszer automatikusan újrakészül, ez a vevő keretét nem terheli.
          $result['stage'] = 'fix';
          nb_ai_update_job($id, ['result'=>$result, 'cost'=>$cost]);
          try {
            $again = nb_ai_openai_images($request['prompt'], 1, $photo !== '' ? [$photo] : [], $settings, $safety_id);
            $cost += $again['cost'];
            $check = nb_ai_check_caption($again['images'][0], $caption, $request['tone'], $settings, $safety_id);
            $cost += $check['cost'];
            $old = $result['images'][$index];
            $result['images'][$index] = nb_ai_store_image($again['images'][0]);
            nb_ai_delete_files([$old['file'], $old['preview']]);
          } catch (NB_AI_Error $e) { /* marad az első változat, figyelmeztetéssel */ }
        }
        $result['images'][$index]['caption_ok'] = $check['ok'] !== false;
        nb_ai_update_job($id, ['result'=>$result, 'cost'=>$cost]);
      }
    }
    unset($result['stage']);
    nb_ai_delete_files([$request['photo'] ?? '']);
    unset($request['photo']);
    nb_ai_update_job($id, ['status'=>'done', 'request'=>$request, 'result'=>$result, 'cost'=>$cost]);
  } catch (Throwable $e) {
    nb_ai_delete_files(array_merge([$request['photo'] ?? ''], nb_ai_job_files(['request'=>[], 'result'=>$result])));
    unset($request['photo']);
    $known = $e instanceof NB_AI_Error;
    // Ha az OpenAI már dolgozhatott a kérésen, a becsült ár a költségkeretben marad.
    $charged = $cost > 0 ? $cost : ($known && $e->charged ? floatval($job['cost']) : 0);
    nb_ai_update_job($id, [
      'status'=>'failed', 'request'=>$request, 'cost'=>$charged,
      'result'=>['error'=>$known ? $e->getMessage() : 'A kép készítése most nem sikerült. Próbáld újra később.'],
      'note'=>$known ? $e->detail : get_class($e).': '.$e->getMessage(),
    ]);
  }
}
add_action('nb_ai_run_job', 'nb_ai_run_job');

function nb_ai_store_image($png){
  $file = nb_ai_store_file($png, 'png');
  $preview = nb_ai_preview($png);
  return ['file'=>$file, 'preview'=>$preview !== '' ? nb_ai_store_file($preview, 'webp') : '', 'caption_ok'=>true];
}

/** A feladat állapota a böngészőnek. */
function nb_ai_job_response($job){
  $out = ['status'=>$job['status'], 'stage'=>$job['result']['stage'] ?? '', 'images'=>[], 'error'=>$job['result']['error'] ?? ''];
  if ($job['status'] === 'done') {
    foreach ((array)($job['result']['images'] ?? []) as $index => $image) {
      $url = add_query_arg(['job'=>$job['job_key'], 'i'=>$index], rest_url('nb/v1/ai/image'));
      $out['images'][] = ['url'=>$url, 'preview'=>$image['preview'] ? add_query_arg('s', 'k', $url) : $url, 'caption_ok'=>!empty($image['caption_ok'])];
    }
    if (!$out['images']) return ['status'=>'gone', 'stage'=>'', 'images'=>[], 'error'=>'Ezek a képek már törlődtek.'];
  }
  return $out;
}

/* ------------------------------------------------------------------- REST */

add_action('rest_api_init', function(){
  $nonce = function($req){
    if (wp_verify_nonce((string)$req->get_header('X-WP-Nonce'), 'wp_rest')) return true;
    return new WP_Error('rest_forbidden', 'Lejárt a munkamenet. Frissítsd az oldalt, és próbáld újra.', ['status'=>403]);
  };
  // Minden POST, hogy a gyorsítótár (LiteSpeed REST cache) se adhasson régi állapotot.
  $route = function($path, $callback) use ($nonce){
    register_rest_route('nb/v1', '/ai/'.$path, ['methods'=>'POST', 'permission_callback'=>$nonce, 'callback'=>function($req) use ($callback){
      nocache_headers();
      return $callback($req);
    }]);
  };
  $find = function($req){
    return nb_ai_get_job($req->get_param('job')) ?: new WP_Error('nb_ai_gone', 'Ezek a képek már törlődtek.', ['status'=>404]);
  };

  $route('status', function(){
    $quota = nb_ai_quota();
    return ['left'=>$quota['left'], 'limit'=>$quota['limit'], 'member'=>is_user_logged_in()];
  });

  $route('create', function($req){
    $rate = nb_check_rate_limit('ai', 30, 10 * MINUTE_IN_SECONDS);
    if (is_wp_error($rate)) return new WP_Error('nb_ai_rate', 'Túl sok kérés rövid idő alatt. Próbáld újra pár perc múlva.', ['status'=>429]);
    return nb_ai_create_job((array)$req->get_params());
  });

  $route('run', function($req) use ($find){
    $job = $find($req);
    if (is_wp_error($job)) return $job;
    if ($job['status'] === 'queued') nb_ai_run_job($job['id']);
    $job = nb_ai_get_job($job['job_key']);
    return nb_ai_job_response($job);
  });

  $route('job', function($req) use ($find){
    $job = $find($req);
    if (is_wp_error($job)) return $job;
    if ($job['status'] === 'running' && strtotime($job['updated_at'].' UTC') < time() - NB_AI_STALLED_AFTER) {
      nb_ai_fail_stalled();
      $job = nb_ai_get_job($job['job_key']);
    }
    return nb_ai_job_response($job);
  });

  // A már felhasznált vagy nem kellő képek azonnali törlése.
  $route('release', function($req) use ($find){
    $job = $find($req);
    if (!is_wp_error($job) && in_array($job['status'], ['done','failed'], true)) nb_ai_forget_job($job);
    return ['ok'=>true];
  });

  $route('understand', function($req){
    global $wpdb;
    $settings = nb_ai_settings();
    if (!nb_ai_can('gift', $settings)) return new WP_Error('nb_ai_access', 'Ez a funkció most nem érhető el.', ['status'=>403]);
    $text = nb_ai_clean($req->get_param('text'), 500, true);
    if (mb_strlen($text) < 10) return new WP_Error('nb_ai_missing', 'Írd le pár szóval, kinek lesz, és mit szeret.', ['status'=>400]);
    $word = nb_ai_blocked_word($text, $settings);
    if ($word !== '') return new WP_Error('nb_ai_blocked', 'Védett figurát, márkát vagy klubot nem készíthetünk („'.$word.'”). Írd le inkább saját szavaiddal, milyen hangulatú képet szeretnél.', ['status'=>422]);
    $visitor = nb_ai_visitor();
    if (!nb_ai_is_admin() && (nb_ai_used_today('owner', $visitor['owner'], 'understand') >= 20 || nb_ai_used_today('ip_hash', $visitor['ip'], 'understand') >= 60)) {
      return new WP_Error('nb_ai_quota_text', 'Ma már sokszor értelmeztük a leírásodat. Válassz a listákból, úgy is elkészül a minta.', ['status'=>429]);
    }
    if (nb_ai_budget_left($settings) <= 0) return nb_ai_paused_error();
    $row = ['job_key'=>bin2hex(random_bytes(20)), 'owner'=>$visitor['owner'], 'ip_hash'=>$visitor['ip'], 'tool'=>'understand', 'images'=>0, 'model'=>$settings['text_model'], 'request'=>'', 'result'=>'', 'created_at'=>nb_ai_now(), 'updated_at'=>nb_ai_now()];
    try {
      $result = nb_ai_understand($text, $settings, $visitor['owner']);
      $wpdb->insert(nb_ai_table(), $row + ['status'=>'done', 'cost'=>$result['cost']]);
      return $result['fields'];
    } catch (NB_AI_Error $e) {
      $wpdb->insert(nb_ai_table(), $row + ['status'=>'failed', 'note'=>mb_substr($e->detail, 0, 250)]);
      return new WP_Error('nb_ai_failed', 'Ezt most nem sikerült értelmezni. Próbáld újra, vagy válassz a listákból.', ['status'=>502]);
    }
  });

  register_rest_route('nb/v1', '/ai/image', [
    'methods'=>'GET', 'permission_callback'=>'__return_true',
    'callback'=>function($req){
      $job = nb_ai_get_job($req->get_param('job'));
      $image = $job['result']['images'][intval($req->get_param('i'))] ?? null;
      $small = $image && $req->get_param('s') === 'k' && $image['preview'] !== '';
      $path = $image ? nb_ai_file_path($image[$small ? 'preview' : 'file']) : '';
      if ($path === '' || !is_file($path)) return new WP_Error('nb_ai_gone', 'Ez a kép már törlődött.', ['status'=>404]);
      do_action('litespeed_control_set_nocache', 'nb ai image');
      while (ob_get_level()) ob_end_clean();
      nocache_headers();
      header('Content-Type: image/'.($small ? 'webp' : 'png'));
      header('Content-Length: '.filesize($path));
      header('X-Robots-Tag: noindex');
      readfile($path);
      exit;
    },
  ]);
});
