<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Az AI-funkciók alapja: beállítások, jogosultság, keretek, költség és a feladatok táblája.
 *
 * A beállítások szándékosan külön option-ben vannak, nem az nb_settings-ben: azt a tervező oldala
 * a HTML-be írja, az export és az előzmények is tartalmazzák, az OpenAI-kulcs oda nem kerülhet.
 */

const NB_AI_OPTION = 'nb_ai_settings';
const NB_AI_DB_VERSION = '1';

function nb_ai_defaults(){
  $access = [];
  foreach (array_keys(nb_ai_tools()) as $tool) $access[$tool] = 'admin';
  return [
    'api_key'         => '',
    'image_model'     => 'gpt-image-2.6-flare',
    'text_model'      => 'gpt-6.1-terra',
    'quality'         => 'medium',
    'size'            => '1152x1536',
    'access'          => $access,
    'guest_daily'     => 4,
    'member_daily'    => 10,
    'variants_gift'   => 2,
    'variants_tool'   => 1,
    'monthly_budget'  => 50,
    'caption_check'   => 1,
    'keep_hours'      => 24,
    'max_parallel'    => 3,
    // Hová vigyen a „Kész mintákat nézek”, ha elfogyott a napi keret (például az Ajándékkereső).
    'ready_url'       => '',
    // Dollár egymillió tokenenként; a költségnapló ezekkel számol.
    'price_image_out' => 30,
    'price_image_in'  => 8,
    'price_text_in'   => 1,
    'price_text_out'  => 5,
    'styles'          => nb_ai_default_styles(),
    'topics'          => nb_ai_default_topics(),
    'recipients'      => nb_ai_default_recipients(),
    'occasions'       => nb_ai_default_occasions(),
    'prompts'         => nb_ai_default_prompts(),
    'blocked_words'   => nb_ai_default_blocked_words(),
  ];
}

function nb_ai_image_models(){
  return [
    'gpt-image-2.6-flare'    => 'GPT Image 2.6 Flare (gyorsabb)',
    'gpt-image-2.6-sunburst' => 'GPT Image 2.6 Sunburst (részletesebb)',
    'gpt-image-2.5-flare'    => 'GPT Image 2.5 Flare',
    'gpt-image-2.5-sunburst' => 'GPT Image 2.5 Sunburst',
  ];
}

function nb_ai_qualities(){
  return ['low'=>'Alacsony (próbához)', 'medium'=>'Közepes', 'high'=>'Magas', 'xhigh'=>'Nagyon magas'];
}

/** 16-tal osztható oldalak, 655 360 és 8 294 400 képpont között (OpenAI képgenerálási korlát). */
function nb_ai_sizes(){
  return [
    '1024x1024' => '1024 × 1024 (négyzet, legolcsóbb)',
    '1152x1536' => '1152 × 1536 (3:4, ajánlott)',
    '1536x1536' => '1536 × 1536 (négyzet, élesebb)',
    '1536x2048' => '1536 × 2048 (3:4, élesebb, drágább)',
    '2160x2880' => '2160 × 2880 (3:4, legélesebb, legdrágább)',
  ];
}

function nb_ai_settings(){
  $defaults = nb_ai_defaults();
  $stored = get_option(NB_AI_OPTION, []);
  $settings = array_merge($defaults, is_array($stored) ? $stored : []);
  // Frissítéskor az új gyári stílusok a saját lista végére kerülnek; a Stílusok fül mentése után már nem.
  if (is_array($stored) && isset($stored['styles'])) {
    $new = array_diff(nb_ai_styles_added_since(intval($stored['styles_rev'] ?? 1)), array_column((array)$stored['styles'], 'id'));
    foreach ($new ? $defaults['styles'] : [] as $style) if (in_array($style['id'], $new, true)) $settings['styles'][] = $style;
  }
  $settings['access'] = array_merge($defaults['access'], is_array($settings['access']) ? $settings['access'] : []);
  $settings['prompts'] = array_merge($defaults['prompts'], is_array($settings['prompts']) ? $settings['prompts'] : []);
  return $settings;
}

/**
 * Az OpenAI-kulcs és a forrása. Sorrend: wp-config.php (NB_OPENAI_API_KEY), az AI képek oldalon
 * megadott kulcs, végül a Forme Mockup bővítményben már beállított kulcs.
 */
function nb_ai_key_info(){
  if (defined('NB_OPENAI_API_KEY') && NB_OPENAI_API_KEY) return ['key'=>(string)NB_OPENAI_API_KEY, 'source'=>'config'];
  $own = (string)(get_option(NB_AI_OPTION, [])['api_key'] ?? '');
  if ($own !== '') return ['key'=>$own, 'source'=>'own'];
  $shared = get_option('mg_ai_seo_settings', []);
  $shared = is_array($shared) ? trim((string)($shared['api_key'] ?? '')) : '';
  if ($shared !== '') return ['key'=>$shared, 'source'=>'formemockup'];
  return ['key'=>'', 'source'=>''];
}

function nb_ai_is_admin(){
  return current_user_can(nb_admin_capability());
}

/** Használhatja-e az aktuális látogató az eszközt. */
function nb_ai_can($tool, $settings = null){
  $settings = $settings ?: nb_ai_settings();
  $level = $settings['access'][$tool] ?? 'off';
  if ($level === 'off') return false;
  if ($tool !== 'background' && nb_ai_key_info()['key'] === '') return false;
  if (nb_ai_is_admin()) return true;
  if ($level === 'members') return is_user_logged_in();
  return $level === 'everyone';
}

function nb_ai_styles($kind, $settings = null){
  $settings = $settings ?: nb_ai_settings();
  $out = [];
  foreach ((array)$settings['styles'] as $style) {
    if (($style['kind'] ?? '') === $kind && !empty($style['active']) && ($style['id'] ?? '') !== '') $out[$style['id']] = $style;
  }
  return $out;
}

/** A bővítményhez adott mintakép címe, ha van ilyen. */
function nb_ai_sample_image($name){
  $file = 'assets/img/ai/'.sanitize_file_name($name).'.webp';
  return file_exists(NB_DESIGNER_PATH.$file) ? NB_DESIGNER_URL.$file : '';
}

/** A stílus mintaképe: az adminban megadott kép, vagy a bővítményhez adott. $light: világos pólóra való változat, ha van. */
function nb_ai_style_image($style, $light = false){
  if (!empty($style['image'])) return $light ? '' : $style['image'];
  return nb_ai_sample_image($style['id'].($light ? '-vilagos' : ''));
}

function nb_ai_lines($text){
  return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)$text)), 'strlen'));
}

/** [['name'=>'Anyának','call'=>'Anya'], …] */
function nb_ai_recipients($settings = null){
  $settings = $settings ?: nb_ai_settings();
  return array_map(function($line){
    $parts = array_map('trim', explode('|', $line, 2));
    return ['name'=>$parts[0], 'call'=>$parts[1] ?? ''];
  }, nb_ai_lines($settings['recipients']));
}

function nb_ai_topics($settings = null){
  $settings = $settings ?: nb_ai_settings();
  $out = [];
  foreach ((array)$settings['topics'] as $topic) {
    if (empty($topic['active']) || trim((string)($topic['name'] ?? '')) === '') continue;
    $out[] = [
      'name'     => $topic['name'],
      'group'    => ($topic['group'] ?? '') === 'Munka' ? 'Munka' : 'Hobbi',
      // Az igazolt feliratok jönnek előre.
      'captions' => array_values(array_unique(array_merge(nb_ai_lines($topic['verified'] ?? ''), nb_ai_lines($topic['ideas'] ?? '')))),
    ];
  }
  return $out;
}

/** A tiltott szó, ha a szövegben van ilyen, különben üres. Szó elején illeszkedik, hogy a toldalékolt alak is megakadjon. */
function nb_ai_blocked_word($text, $settings = null){
  $settings = $settings ?: nb_ai_settings();
  $words = array_map(function($word){ return preg_quote($word, '/'); }, nb_ai_lines($settings['blocked_words']));
  if (!$words) return '';
  return preg_match('/(?<![\p{L}\p{N}])('.implode('|', $words).')/iu', (string)$text, $match) ? $match[1] : '';
}

/* ------------------------------------------------------------------ Tábla */

function nb_ai_table(){
  global $wpdb;
  return $wpdb->prefix.'nb_ai_jobs';
}

/**
 * Egy sor egy kérés. A kép fájljai és a kérés szövege a megőrzési idő után törlődnek, a sorból
 * ekkor csak a költségnaplóhoz szükséges számok maradnak.
 */
function nb_ai_install(){
  if (get_option('nb_ai_db_version') === NB_AI_DB_VERSION) return;
  global $wpdb;
  require_once ABSPATH.'wp-admin/includes/upgrade.php';
  dbDelta("CREATE TABLE ".nb_ai_table()." (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  job_key varchar(40) NOT NULL,
  owner varchar(32) NOT NULL DEFAULT '',
  ip_hash varchar(32) NOT NULL DEFAULT '',
  tool varchar(20) NOT NULL,
  status varchar(12) NOT NULL DEFAULT 'queued',
  images smallint(5) unsigned NOT NULL DEFAULT 0,
  cost decimal(10,5) NOT NULL DEFAULT 0,
  model varchar(60) NOT NULL DEFAULT '',
  request longtext NULL,
  result longtext NULL,
  note varchar(255) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY job_key (job_key),
  KEY owner_created (owner,created_at),
  KEY ip_created (ip_hash,created_at),
  KEY created_status (created_at,status)
) ".$wpdb->get_charset_collate().";");
  update_option('nb_ai_db_version', NB_AI_DB_VERSION, true);
}
add_action('init', 'nb_ai_install', 20);

function nb_ai_now(){
  return gmdate('Y-m-d H:i:s');
}

/** A mai nap, illetve a hónap kezdete a bolt időzónájában, UTC-ben. */
function nb_ai_period_start($period = 'day'){
  $start = new DateTime('now', wp_timezone());
  if ($period === 'month') $start->modify('first day of this month');
  $start->setTime(0, 0);
  return $start->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

function nb_ai_get_job($job_key){
  global $wpdb;
  if (!is_string($job_key) || !preg_match('/^[a-f0-9]{40}$/', $job_key)) return null;
  return nb_ai_job_row($wpdb->get_row($wpdb->prepare('SELECT * FROM '.nb_ai_table().' WHERE job_key = %s', $job_key), ARRAY_A));
}

function nb_ai_job_row($row){
  if (!$row) return null;
  $row['request'] = json_decode((string)$row['request'], true) ?: [];
  $row['result'] = json_decode((string)$row['result'], true) ?: [];
  return $row;
}

function nb_ai_update_job($id, $data){
  global $wpdb;
  foreach (['request','result'] as $field) {
    if (isset($data[$field]) && is_array($data[$field])) $data[$field] = wp_json_encode($data[$field], JSON_UNESCAPED_UNICODE);
  }
  if (isset($data['note'])) $data['note'] = mb_substr((string)$data['note'], 0, 250);
  $data['updated_at'] = nb_ai_now();
  $wpdb->update(nb_ai_table(), $data, ['id'=>intval($id)]);
}

/* ---------------------------------------------------- Látogató és keretek */

const NB_AI_GUEST_COOKIE = 'nb_ai_guest';

function nb_ai_hash($value){
  return substr(hash_hmac('sha256', $value, wp_salt('nonce')), 0, 32);
}

/**
 * Ki kéri a képet. Bejelentkezettnél a felhasználó, vendégnél egy süti: mobilhálózaton sok vevő
 * jön ugyanarról az IP-címről, ezért az IP csak egy tágabb, közös plafon a süti törlése ellen.
 */
function nb_ai_visitor(){
  static $guest = null;
  $ip = nb_ai_hash('ip'.($_SERVER['REMOTE_ADDR'] ?? ''));
  if (is_user_logged_in()) return ['owner'=>nb_ai_hash('u'.get_current_user_id()), 'ip'=>$ip, 'member'=>true];
  if ($guest === null) {
    $guest = isset($_COOKIE[NB_AI_GUEST_COOKIE]) ? (string)$_COOKIE[NB_AI_GUEST_COOKIE] : '';
    if (!preg_match('/^[a-f0-9]{32}$/', $guest)) {
      $guest = bin2hex(random_bytes(16));
      if (!headers_sent()) setcookie(NB_AI_GUEST_COOKIE, $guest, ['expires'=>time() + 30 * DAY_IN_SECONDS, 'path'=>COOKIEPATH ?: '/', 'secure'=>is_ssl(), 'httponly'=>true, 'samesite'=>'Lax']);
    }
  }
  return ['owner'=>nb_ai_hash('g'.$guest), 'ip'=>$ip, 'member'=>false];
}

function nb_ai_used_today($column, $value, $tool = ''){
  global $wpdb;
  $column = $column === 'ip_hash' ? 'ip_hash' : 'owner';
  $since = nb_ai_period_start('day');
  if ($tool !== '') return intval($wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM '.nb_ai_table()." WHERE $column = %s AND created_at >= %s AND tool = %s", $value, $since, $tool)));
  return intval($wpdb->get_var($wpdb->prepare('SELECT COALESCE(SUM(images),0) FROM '.nb_ai_table()." WHERE $column = %s AND created_at >= %s AND status <> 'failed'", $value, $since)));
}

/** A mai keret: ['limit'=>…, 'left'=>…]; adminnál mindkettő null (nincs napi korlátja). */
function nb_ai_quota($settings = null){
  $settings = $settings ?: nb_ai_settings();
  if (nb_ai_is_admin()) return ['limit'=>null, 'left'=>null];
  $visitor = nb_ai_visitor();
  $limit = max(0, intval($settings[$visitor['member'] ? 'member_daily' : 'guest_daily']));
  $left = $limit - nb_ai_used_today('owner', $visitor['owner']);
  if (!$visitor['member']) $left = min($left, $limit * 5 - nb_ai_used_today('ip_hash', $visitor['ip']));
  return ['limit'=>$limit, 'left'=>max(0, $left)];
}

/* ---------------------------------------------------------------- Költség */

function nb_ai_month_cost(){
  global $wpdb;
  return floatval($wpdb->get_var($wpdb->prepare('SELECT COALESCE(SUM(cost),0) FROM '.nb_ai_table().' WHERE created_at >= %s', nb_ai_period_start('month'))));
}

/** Egy kép várható ára dollárban. Az utolsó képek tényleges árából, amíg nincs ilyen, minőség és méret szerint becsülve. */
function nb_ai_image_estimate($settings){
  global $wpdb;
  $row = $wpdb->get_row($wpdb->prepare('SELECT AVG(cost/images) AS price, COUNT(*) AS jobs FROM (SELECT cost, images FROM '.nb_ai_table()." WHERE status = 'done' AND images > 0 AND cost > 0 AND model = %s ORDER BY id DESC LIMIT 20) AS recent", nb_ai_model_tag($settings)), ARRAY_A);
  if ($row && intval($row['jobs']) >= 3) return floatval($row['price']);
  [$w, $h] = array_map('intval', explode('x', $settings['size']) + [1024, 1024]);
  $base = ['low'=>0.011, 'medium'=>0.042, 'high'=>0.167, 'xhigh'=>0.25][$settings['quality']] ?? 0.042;
  return round($base * max(1, $w * $h / 1048576), 5);
}

/** A naplóban a modell a minőséggel és mérettel együtt azonosítja az árat. */
function nb_ai_model_tag($settings){
  return $settings['image_model'].' '.$settings['quality'].' '.$settings['size'];
}

function nb_ai_budget_left($settings){
  return floatval($settings['monthly_budget']) - nb_ai_month_cost();
}

/* ------------------------------------------------------------ Promptsablon */

function nb_ai_caption_line($caption){
  $caption = trim((string)$caption);
  return $caption === ''
    ? 'Szöveg, betű vagy szám ne legyen a képen.'
    : 'Felirat pontosan így, betűről betűre, a magyar ékezetekkel együtt: „'.$caption.'”. Ezen kívül más szöveg ne legyen a képen.';
}

function nb_ai_tone_text($tone, $short = false){
  if ($short) return $tone === 'light' ? 'világos (fehér)' : 'sötét (fekete)';
  return $tone === 'light'
    ? 'Világos (például fehér) pólóra készül: a betűk és a fontos vonalak sötétek vagy telt színűek legyenek, fehér betű ne legyen kontúr nélkül.'
    : 'Sötét (például fekete) pólóra készül: a betűk és a fontos vonalak világosak vagy élénk színűek legyenek, fekete betű ne legyen világos kontúr nélkül.';
}

/** A sablon kitöltése. Az a sor, amelyikben volt jel, de mind üres maradt, kimarad. */
function nb_ai_fill_prompt($template, $values){
  $lines = [];
  foreach (preg_split('/\r\n|\r|\n/', (string)$template) as $line) {
    $found = 0; $filled = 0;
    $line = preg_replace_callback('/\{([a-z_]+)\}/', function($match) use ($values, &$found, &$filled){
      if (!array_key_exists($match[1], $values)) return $match[0];
      $found++;
      $value = trim((string)$values[$match[1]]);
      if ($value !== '') $filled++;
      return $value;
    }, $line);
    if ($found && !$filled) continue;
    if (trim($line) !== '') $lines[] = $line;
  }
  return implode("\n", $lines);
}

function nb_ai_build_prompt($tool, $data, $settings){
  $style = $data['style_prompt'] ?? '';
  $values = [
    'stilus'     => $style,
    'tema'       => $data['topic'] ?? '',
    'kinek'      => $data['recipient'] ?? '',
    'alkalom'    => $data['occasion'] ?? '',
    'keres'      => rtrim(trim((string)($data['wish'] ?? '')), '.'),
    'leiras'     => $data['text'] ?? '',
    // A szabad leírásnál a vevő mondja meg, legyen-e szöveg; csak az idézőjelbe tett feliratot rögzítjük.
    'felirat'    => $tool === 'recolor' || ($tool === 'design' && ($data['caption'] ?? '') === '') ? '' : nb_ai_caption_line($data['caption'] ?? ''),
    'polo'       => nb_ai_tone_text($data['tone'] ?? 'dark'),
    'polo_rovid' => nb_ai_tone_text($data['tone'] ?? 'dark', true),
  ];
  return nb_ai_fill_prompt($settings['prompts'][$tool] ?? '', $values)."\n".nb_ai_fill_prompt($settings['prompts']['kozos'], $values);
}

/* --------------------------------------------------------- Ideiglenes fájlok */

function nb_ai_dir(){
  $upload = wp_upload_dir();
  $dir = trailingslashit($upload['basedir']).'nb-ai/';
  if (!is_dir($dir)) {
    wp_mkdir_p($dir);
    // A képeket csak a REST-végpont adja ki, a feladat kulcsával.
    @file_put_contents($dir.'.htaccess', "Order deny,allow\nDeny from all\n");
    @file_put_contents($dir.'index.html', '');
  }
  return $dir;
}

function nb_ai_store_file($data, $ext){
  $name = bin2hex(random_bytes(16)).'.'.$ext;
  if (@file_put_contents(nb_ai_dir().$name, $data, LOCK_EX) !== strlen($data)) {
    @unlink(nb_ai_dir().$name);
    throw new NB_AI_Error('A kép mentése nem sikerült. Próbáld újra később.', 'Nem írható a feltöltések nb-ai mappája, vagy betelt a tárhely.');
  }
  return $name;
}

function nb_ai_file_path($name){
  return is_string($name) && preg_match('/^[a-f0-9]{32}\.(png|jpg|webp)$/', $name) ? nb_ai_dir().$name : '';
}

function nb_ai_delete_files($names){
  foreach ((array)$names as $name) {
    $path = nb_ai_file_path($name);
    if ($path !== '' && is_file($path)) @unlink($path);
  }
}

function nb_ai_job_files($job){
  $files = [$job['request']['photo'] ?? ''];
  foreach ((array)($job['result']['images'] ?? []) as $image) {
    $files[] = $image['file'] ?? '';
    $files[] = $image['preview'] ?? '';
  }
  return array_filter($files);
}

/** Egy feladat képeinek és szövegeinek végleges törlése; a naplósor a költséggel megmarad. */
function nb_ai_forget_job($job){
  nb_ai_delete_files(nb_ai_job_files($job));
  nb_ai_update_job($job['id'], ['request'=>'', 'result'=>'']);
}

/* ------------------------------------------------------------- Takarítás */

/** Ennyi idő után tekintünk elakadtnak egy futó feladatot (egyetlen OpenAI-kérés legfeljebb 240 mp). */
const NB_AI_STALLED_AFTER = 330;

function nb_ai_fail_stalled(){
  global $wpdb;
  $before = gmdate('Y-m-d H:i:s', time() - NB_AI_STALLED_AFTER);
  $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM '.nb_ai_table()." WHERE status IN ('running','queued') AND updated_at < %s LIMIT 50", $before), ARRAY_A);
  foreach ($rows ?: [] as $row) {
    $job = nb_ai_job_row($row);
    nb_ai_delete_files([$job['request']['photo'] ?? '']);
    // Ha a kép már kész volt, és csak a felirat ellenőrzése szakadt meg, a vevő megkapja.
    $has_image = !empty($job['result']['images']);
    nb_ai_update_job($job['id'], $has_image ? ['status'=>'done'] : ['status'=>'failed', 'note'=>'Elakadt: a szerver leállította a folyamatot.', 'result'=>['error'=>'A kép készítése megszakadt. Próbáld újra.']]);
  }
}

function nb_ai_cleanup(){
  global $wpdb;
  $settings = nb_ai_settings();
  $table = nb_ai_table();
  nb_ai_fail_stalled();
  $expired = gmdate('Y-m-d H:i:s', time() - max(1, intval($settings['keep_hours'])) * HOUR_IN_SECONDS);
  $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE created_at < %s AND status IN ('done','failed') AND (request <> '' OR result <> '') ORDER BY id LIMIT 200", $expired), ARRAY_A);
  foreach ($rows ?: [] as $row) nb_ai_forget_job(nb_ai_job_row($row));
  // A napi keret után már nem kell tudni, kié volt a kérés; a költségnapló 13 hónapig marad.
  $wpdb->query($wpdb->prepare("UPDATE $table SET owner = '', ip_hash = '' WHERE created_at < %s AND owner <> ''", gmdate('Y-m-d H:i:s', time() - 2 * DAY_IN_SECONDS)));
  $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE created_at < %s AND status IN ('done','failed')", gmdate('Y-m-d H:i:s', time() - 400 * DAY_IN_SECONDS)));
  // Gazdátlan fájlok, például egy megszakadt mentés után.
  $limit = time() - (max(1, intval($settings['keep_hours'])) + 24) * HOUR_IN_SECONDS;
  foreach (glob(nb_ai_dir().'*.{png,jpg,webp}', GLOB_BRACE) ?: [] as $path) {
    if (@filemtime($path) < $limit) @unlink($path);
  }
  update_option('nb_ai_last_cleanup', time(), false);
}
add_action('nb_ai_cleanup', 'nb_ai_cleanup');
add_action('init', function(){
  if (!wp_next_scheduled('nb_ai_cleanup')) wp_schedule_event(time() + 600, 'hourly', 'nb_ai_cleanup');
}, 30);

/** Kivétel, amelynek a szövegét a vevő látja; a részletek (admin) a naplóba kerülnek. */
class NB_AI_Error extends RuntimeException {
  public $detail;
  public $charged;
  public function __construct($message, $detail = '', $charged = false){
    parent::__construct($message);
    $this->detail = $detail;
    $this->charged = $charged;
  }
}
