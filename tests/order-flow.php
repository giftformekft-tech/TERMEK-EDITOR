<?php
/**
 * A mentés → kosár → ár útvonal ellenőrzése WordPress nélkül, a bővítmény valódi kódjával.
 * A WordPress- és WooCommerce-függvények egyszerű helyettesítők, de a lényeges viselkedésük a
 * valódi: a wp_insert_post és az add_post_meta leveszi a visszaperjeleket, az azonos nevű
 * kosárdíjból csak az első számít, és a kosár többször is újraszámol egy kérésen belül.
 *
 *   php tests/order-flow.php
 */
error_reporting(E_ALL);
set_error_handler(function($no, $message, $file, $line){ throw new ErrorException($message, 0, $no, $file, $line); });
define('ABSPATH', __DIR__.'/');
define('MB_IN_BYTES', 1048576); define('MINUTE_IN_SECONDS', 60); define('HOUR_IN_SECONDS', 3600);
define('NB_DESIGNER_PRINT_AREA_WIDTH_MM', 300); define('NB_DESIGNER_PRINT_AREA_HEIGHT_MM', 400);

$T = (object)['options'=>[], 'posts'=>[], 'meta'=>[], 'hooks'=>[], 'routes'=>[], 'transients'=>[], 'user'=>0, 'admin'=>false, 'purges'=>0, 'files'=>[], 'products'=>[]];
$uploads = sys_get_temp_dir().'/nb-order-flow-'.getmypid();
mkdir($uploads);
register_shutdown_function(function() use ($uploads){ array_map('unlink', glob($uploads.'/*')); rmdir($uploads); });

class WP_Error { function __construct(public $code = '', public $message = '', public $data = []){} }
class WP_REST_Request {
  function __construct(private $params){}
  function get_param($key){ return $this->params[$key] ?? null; }
  function get_header($key){ return null; }
}
class WC_Product {
  function __construct(private $id, private $price, private $name = 'Póló'){}
  function get_id(){ return $this->id; } function get_name(){ return $this->name; }
  function get_price($context = 'view'){ return (string)$this->price; } function set_price($price){ $this->price = $price; }
  function is_type($type){ return $type === 'simple'; } function get_status(){ return 'publish'; }
  function is_in_stock(){ return true; } function backorders_allowed(){ return false; } function exists(){ return true; }
}
class FakeCart {
  public $items = [], $fees = [];
  function get_cart(){ return $this->items; }
  function add_to_cart($product_id, $quantity, $variation_id, $variation, $data){
    $key = md5(serialize($data));
    $this->items[$key] = $data + ['quantity'=>$quantity, 'product_id'=>$product_id, 'data'=>new WC_Product($product_id, $GLOBALS['T']->products[$product_id])];
    $this->calculate_totals();
    return $key;
  }
  function add_fee($name, $amount, $taxable = false){ if (!isset($this->fees[$name])) $this->fees[$name] = $amount; }
  function display_prices_including_tax(){ return true; }
  function calculate_totals(){ $this->fees = []; run_hook('woocommerce_before_calculate_totals', $this); run_hook('woocommerce_cart_calculate_fees', $this); }
  function total(){
    $this->calculate_totals();
    return array_sum(array_map(fn($i) => $i['quantity'] * $i['data']->get_price(), $this->items)) + array_sum($this->fees);
  }
}
class FakeWC { public $cart, $session; function __construct(){ $this->cart = new FakeCart(); $this->session = new stdClass(); } }
$wc = new FakeWC();
function WC(){ return $GLOBALS['wc']; }

function add_action($hook, $callback, $priority = 10, $args = 1){ $GLOBALS['T']->hooks[$hook][$priority][] = $callback; }
function add_filter($hook, $callback, $priority = 10, $args = 1){ add_action($hook, $callback, $priority, $args); }
function remove_filter(){} function do_action($hook){ if ($hook === 'litespeed_purge_all') $GLOBALS['T']->purges++; }
function run_hook($hook, ...$args){ $list = $GLOBALS['T']->hooks[$hook] ?? []; ksort($list); foreach ($list as $callbacks) foreach ($callbacks as $callback) $callback(...$args); }
function apply_filters($hook, $value){ return $value; }
function register_rest_route($ns, $route, $args){ $GLOBALS['T']->routes[$route] = $args; }
function rest($route, $params){ $GLOBALS['T']->transients = []; return ($GLOBALS['T']->routes[$route]['callback'])(new WP_REST_Request($params)); }
function is_wp_error($thing){ return $thing instanceof WP_Error; }
function get_option($key, $default = false){ return $GLOBALS['T']->options[$key] ?? $default; }
function update_option($key, $value, $autoload = null){ $changed = get_option($key, null) !== $value; $GLOBALS['T']->options[$key] = $value; return $changed; }
function get_transient($key){ return $GLOBALS['T']->transients[$key] ?? false; }
function set_transient($key, $value, $ttl){ $GLOBALS['T']->transients[$key] = $value; }
function __($text){ return $text; } function is_admin(){ return false; } function wp_json_encode($data){ return json_encode($data); }
function sanitize_text_field($text){ return trim(preg_replace('/[\r\n\t ]+/', ' ', strip_tags((string)$text))); }
function wp_strip_all_tags($text){ return strip_tags((string)$text); } function wc_clean($text){ return sanitize_text_field($text); }
function sanitize_key($key){ return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string)$key)); }
function esc_url_raw($url){ return $url; } function sanitize_hex_color($color){ return $color; } function absint($n){ return abs(intval($n)); }
function wp_slash($value){ return is_array($value) ? array_map('wp_slash', $value) : (is_string($value) ? addslashes($value) : $value); }
function wp_unslash($value){ return is_array($value) ? array_map('wp_unslash', $value) : (is_string($value) ? stripslashes($value) : $value); }
function get_current_user_id(){ return $GLOBALS['T']->user; } function current_user_can(){ return $GLOBALS['T']->admin; }
function wp_insert_post($post){
  static $id = 100; $id++;
  $GLOBALS['T']->posts[$id] = (object)['ID'=>$id, 'post_type'=>$post['post_type'], 'post_status'=>$post['post_status'], 'post_author'=>(string)($post['post_author'] ?? 0)];
  foreach ($post['meta_input'] as $key => $value) add_post_meta($id, $key, $value);
  return $id;
}
function add_post_meta($id, $key, $value){ $GLOBALS['T']->meta[$id][$key][] = wp_unslash($value); }
function get_post_meta($id, $key, $single = false){ $all = $GLOBALS['T']->meta[$id][$key] ?? []; return $single ? ($all[0] ?? '') : $all; }
function update_post_meta($id, $key, $value){ $GLOBALS['T']->meta[$id][$key] = [$value]; }
function get_post($id){ return $GLOBALS['T']->posts[$id] ?? null; } function get_post_type($id){ return get_post($id)->post_type ?? false; }
function wp_get_post_parent_id(){ return 0; }
function get_posts($args){
  $found = [];
  foreach ($GLOBALS['T']->posts as $id => $post){
    if ($post->post_type !== $args['post_type'] || in_array($id, $args['post__not_in'] ?? [], true)) continue;
    if (isset($args['author__in']) && !in_array(intval($post->post_author), $args['author__in'], true)) continue;
    $query = $args['meta_query'][0];
    $values = get_post_meta($id, $query['key']);
    if (($query['compare'] ?? '=') === 'NOT EXISTS' ? !$values : in_array($query['value'] ?? '', $values, true)) $found[] = $id;
  }
  return $found;
}
function wp_delete_post($id){ unset($GLOBALS['T']->posts[$id], $GLOBALS['T']->meta[$id]); return true; }
function wp_upload_bits($name, $deprecated, $bits){ $file = $GLOBALS['uploads'].'/'.$name; file_put_contents($file, $bits); return ['error'=>false, 'file'=>$file, 'url'=>'https://shop.test/uploads/'.$name]; }
function wp_upload_dir(){ return ['basedir'=>$GLOBALS['uploads'], 'baseurl'=>'https://shop.test/uploads']; }
function wp_delete_file($path){ unlink($path); } function set_url_scheme($url, $scheme){ return preg_replace('/^https?/', $scheme, $url); }
function trailingslashit($path){ return rtrim($path, '/').'/'; } function wp_normalize_path($path){ return $path; } function wp_basename($path){ return basename($path); }
function wp_convert_hr_to_bytes($value){ return intval($value) * (['K'=>1024, 'M'=>1048576, 'G'=>1073741824][strtoupper(substr($value, -1))] ?? 1); }
function wp_next_scheduled(){ return true; }
function wc_get_product($id){ return isset($GLOBALS['T']->products[$id]) ? new WC_Product($id, $GLOBALS['T']->products[$id]) : false; }
function wc_get_price_excluding_tax($product, $args = []){ return ($args['price'] ?? $product->get_price()) * ($args['qty'] ?? 1); }
function wc_get_price_including_tax($product, $args = []){ return wc_get_price_excluding_tax($product, $args); }
function wc_get_price_to_display($product, $args = []){ return wc_get_price_excluding_tax($product, $args); }
function wc_format_decimal($n){ return (string)round(floatval($n), 2); } function wc_price($n){ return '<b>'.number_format($n, 0, ',', ' ').'&nbsp;Ft</b>'; }
function wc_get_cart_url(){ return 'https://shop.test/kosar'; } function wc_clear_notices(){}
function nb_find_order_id_for_design(){ return 0; }

$inc = (getenv('NB_INC') ?: dirname(__DIR__).'/inc').'/';
foreach (['helpers', 'design-guard', 'rest', 'enqueue', 'cache-purge', 'cart-fees', 'design-cleanup'] as $file) require $inc.$file.'.php';
run_hook('rest_api_init');

/* Bolt: 4 990 Ft-os póló, 30×40 cm nyomat, alapdíj 3 Ft/cm² (3 600 Ft); a póló|fehér saját ára 500 vagy 1 Ft/cm² + 200 = 1 400 Ft. */
$T->products = [1 => 4990];
$shop = [
  'fee_per_cm2'=>3, 'min_fee'=>990, 'double_sided_fee'=>1500, 'products'=>[1], 'types'=>['Póló'],
  'bulk_discounts'=>[['min_qty'=>10, 'max_qty'=>0, 'percent'=>10]],
  'mockups'=>[['id'=>'mck_a', 'image_url'=>'x', 'area'=>['x'=>1, 'y'=>1, 'w'=>190, 'h'=>290, 'width_mm'=>300, 'height_mm'=>400, 'dpi'=>300]]],
  'catalog'=>[1=>['title'=>'Póló', 'types'=>['Póló'], 'sizes'=>['S', 'XL'], 'size_surcharge'=>['XL'=>300],
    'map'=>['póló|fehér'=>['mockup_id'=>'mck_a', 'fee_per_cm2'=>1, 'min_fee'=>500, 'base_fee'=>200], 'póló|fekete'=>['mockup_id'=>'mck_a']]]],
];
nb_update_settings($shop);

function picture($type = 'png', $w = 12, $h = 12){
  $im = imagecreatetruecolor($w, $h);
  for ($i = 0; $i < 40; $i++) imagesetpixel($im, random_int(0, $w - 1), random_int(0, $h - 1), random_int(0, 0xffffff));
  ob_start(); $type === 'png' ? imagepng($im) : imagejpeg($im, null, 95);
  return ob_get_clean();
}
function data_url($bytes, $type = 'png'){ return 'data:image/'.$type.';base64,'.base64_encode($bytes); }
function design($color = 'fehér', $size = 'S', $layers = [], $extra = []){
  return rest('/save', $extra + ['png_base64'=>data_url(picture()), 'print_png_base64'=>data_url(picture()), 'layers'=>$layers,
    'meta'=>['product_id'=>1, 'price_ctx'=>['type'=>'Póló', 'color'=>$color, 'size'=>$size, 'size_label'=>'S'], 'attributes_json'=>['size_label'=>'S']]]);
}
function text_layers($text){ return ['front'=>['objects'=>[['type'=>'textbox', 'text'=>$text]]]]; }
function order($saved, $params = []){ return rest('/add-to-cart', $params + ['design_id'=>$saved['design_id'], 'design_key'=>$saved['design_key'] ?? '']); }
function fresh_cart(){ WC()->cart = new FakeCart(); }
function line(){ return array_values(WC()->cart->items)[0]; }

$failed = 0;
function check($name, $actual, $expected){
  global $failed;
  $ok = $actual === $expected || (is_numeric($actual) && is_numeric($expected) && abs($actual - $expected) < 0.001);
  if (!$ok) $failed++;
  echo ($ok ? 'OK    ' : 'HIBA  ').$name.($ok ? '' : '  várt: '.json_encode($expected, JSON_UNESCAPED_UNICODE).'  kapott: '.json_encode($actual, JSON_UNESCAPED_UNICODE))."\n";
}
function guard($name, $test){ // Az eredeti kódon futtatva se álljon meg az első hibánál.
  try { $test(); } catch (Throwable $e) { global $failed; $failed++; echo "HIBA  $name  ".$e->getMessage()."\n"; }
}

guard('nyomat ára', function(){
  $saved = design('fehér'); order($saved);
  check('ékezetes típus és szín saját ára', WC()->cart->total(), 4990 + 1400);
  WC()->cart->calculate_totals(); WC()->cart->calculate_totals();
  check('újraszámoláskor nem adódik hozzá kétszer', WC()->cart->total(), 4990 + 1400);
  $key = array_key_first(WC()->cart->items);
  WC()->cart->items[$key]['quantity'] = 9;
  check('9 db: a nyomat minden darabra jár', WC()->cart->total(), 9 * (4990 + 1400));
  WC()->cart->items[$key]['quantity'] = 10;
  check('10 db: a kosárban emelt darabszám is kap kedvezményt', WC()->cart->total(), 10 * (4990 + 1400) * 0.9);
  $calc = nb_price_breakdown(['product_id'=>1, 'type'=>'póló', 'color'=>'fehér', 'size'=>'S', 'quantity'=>10, 'product_price'=>4990]);
  check('az admin kalkulátor ugyanennyit mutat', $calc['total'], WC()->cart->total());
  $rows = []; foreach ($GLOBALS['T']->hooks['woocommerce_get_item_data'][10] as $filter) $rows = $filter($rows, line());
  check('a kosársor kiírja a nyomat díját', str_replace("\u{a0}", ' ', $rows[0]['value']), '1 400 Ft / db, az ár része');
});
guard('kétoldalas', function(){
  fresh_cart(); order(design('fekete', 'S', [], ['png_back_base64'=>data_url(picture()), 'print_png_back_base64'=>data_url(picture())]), ['quantity'=>2]);
  check('kétoldalas felár darabonként', WC()->cart->total(), 2 * (4990 + 3600 + 1500));
});
guard('két terv kedvezménye', function(){
  fresh_cart(); $a = design('fehér'); $b = design('fekete');
  order($a, ['bulk_sizes'=>[['value'=>'S', 'quantity'=>6], ['value'=>'XL', 'quantity'=>4]]]); order($b, ['quantity'=>10]);
  check('két terv azonos kedvezménye együtt levonódik', WC()->cart->total(), (6 * 6390 + 4 * 6690 + 10 * 8590) * 0.9);
});
guard('árkijelzés', function() use ($shop){
  $fees = nb_add_designer_display_fees(nb_sync_mockup_references($shop))['catalog'][1]['display_fees'];
  check('a tervezőben látott díj a kosáréval egyezik', [$fees['print']['póló|fehér'], $fees['print']['póló|fekete'], $fees['print'][''], (array)$fees['sizes'], $fees['double']], [1400.0, 3600.0, 3600.0, ['XL'=>300.0], 1500.0]);
});
guard('méret', function(){
  check('ismeretlen méret mentése', design('fehér', 'XXXL')->code ?? 'mentve', 'bad_size');
  $saved = design('fehér', 'S');
  fresh_cart(); check('ismeretlen méret a kosárban', order($saved, ['bulk_sizes'=>[['value'=>'S', 'quantity'=>1], ['value'=>'XXXL', 'quantity'=>1]]])->code ?? 'kosárban', 'bad_size');
  check('hibás méretnél semmi nem kerül a kosárba', count(WC()->cart->items), 0);
  order($saved, ['bulk_sizes'=>[['value'=>'S', 'label'=>'XL', 'quantity'=>1]]]);
  check('a méret felirata nem térhet el az értékétől', line()['nb_size_label_override'], 'S');
  fresh_cart(); order(design('fehér', 'xl'));
  check('méretfelár más írásmóddal is', WC()->cart->total(), 4990 + 1400 + 300);
});
guard('visszatöltés', function(){
  foreach (["Kovács\nIstván", 'A "legjobb" csapat', 'C:\\mappa 🎉'] as $text){
    $saved = design('fehér', 'S', text_layers($text));
    $back = rest('/load-design', ['id'=>$saved['design_id'], 'key'=>$saved['design_key'] ?? '']);
    check('visszatöltött felirat: '.json_encode($text, JSON_UNESCAPED_UNICODE), json_decode(json_encode($back), true)['layers']['front']['objects'][0]['text'] ?? null, $text);
  }
  // A korábbi verzió mentései: a JSON visszaperjelei már hiányoznak az adatbázisból.
  $old = wp_insert_post(['post_type'=>'nb_design', 'post_status'=>'publish', 'post_author'=>0, 'meta_input'=>['product_id'=>1, 'width_mm'=>300, 'height_mm'=>400,
    'price_ctx'=>json_encode(['product_id'=>1, 'type'=>'póló', 'color'=>'fehér', 'size'=>'S']),
    'layers_json'=>json_encode(['front'=>['objects'=>[['type'=>'textbox', 'text'=>'Kovács kudaccal 🎉'], ['type'=>'image', 'src'=>'data:image/svg+xml;base64,u00e1']]]])]]);
  check('régi, sérült terv ára', nb_calc_fee_for_design($old), 1400);
  $objects = nb_design_json_meta($old, 'layers_json')['front']['objects'];
  check('régi, sérült terv felirata', $objects[0]['text'], 'Kovács kudaccal 🎉');
  check('a javítás a képekhez nem nyúl', $objects[1]['src'], 'data:image/svg+xml;base64,u00e1');
});
guard('hozzáférés', function() use ($T){
  $guest = design(); $id = $guest['design_id'];
  $status = fn($params) => is_wp_error($r = rest('/load-design', $params)) ? $r->data['status'] : 200;
  check('vendég terve kulcs nélkül', $status(['id'=>$id]), 404);
  check('vendég terve rossz kulccsal', $status(['id'=>$id, 'key'=>str_repeat('0', 32)]), 404);
  check('vendég terve a saját kulcsával', $status(['id'=>$id, 'key'=>$guest['design_key'] ?? '']), 200);
  fresh_cart(); check('idegen terv nem tehető kosárba', rest('/add-to-cart', ['design_id'=>$id])->code ?? 'kosárban', 'design_not_found');
  $T->user = 7; $mine = design()['design_id'];
  check('saját terv bejelentkezve', $status(['id'=>$mine]), 200);
  $T->user = 8; check('más felhasználó terve', $status(['id'=>$mine]), 404);
  $T->admin = true; check('admin bármelyiket megnyithatja', $status(['id'=>$mine]), 200);
  $T->user = 0; $T->admin = false;
  $template = wp_insert_post(['post_type'=>'nb_template', 'post_status'=>'publish', 'meta_input'=>['layers_json'=>'[{"type":"rect"}]']]);
  check('sablon nyilvános', $status(['id'=>$template]), 200);
  $draft = wp_insert_post(['post_type'=>'nb_template', 'post_status'=>'draft', 'meta_input'=>['layers_json'=>'[{"type":"rect"}]']]);
  check('nem közzétett sablon', $status(['id'=>$draft]), 404);
});
guard('nagy képek', function() use ($uploads, $T){
  $photo = picture('jpeg').random_bytes(8 * MB_IN_BYTES); // Érvényes JPEG, a végén kitöltéssel: valós fájlméret gyorsan.
  $object = ['type'=>'image', 'src'=>data_url($photo, 'jpeg')];
  $saved = design('fehér', 'S', ['front'=>['objects'=>[$object, $object]], 'back'=>['objects'=>[['type'=>'group', 'objects'=>[$object]]]]]);
  check('8 MB-os fotó menthető', is_wp_error($saved) ? $saved->message : 'mentve', 'mentve');
  $files = glob($uploads.'/nb_image_*');
  check('a többször használt kép egyszer kerül fájlba', count($files), 1);
  check('a fájl tartalma változatlan', md5_file($files[0]), md5($photo));
  check('az adatbázisba nem kerül kép', strlen(get_post_meta($saved['design_id'], 'layers_json', true)) < 2000, true);
  $layers = rest('/load-design', ['id'=>$saved['design_id'], 'key'=>$saved['design_key']])['layers'];
  check('visszatöltéskor a fájl címét kapja', $layers['back']['objects'][0]['objects'][0]['src'], 'https://shop.test/uploads/'.basename($files[0]));
  check('kitalálhatatlan fájlnév', preg_match('/^nb_print_\d+-[a-f0-9]{20}\.png$/', basename($saved['print_url'])), 1);
  $before = count(glob($uploads.'/*'));
  check('hibás kép', design('fehér', 'S', ['front'=>['objects'=>[$object, ['src'=>data_url('<?php echo 1;', 'png')]]]])->code ?? 'mentve', 'bad_image');
  check('hiba után nem marad félkész fájl', count(glob($uploads.'/*')), $before);
  // Takarítás: a közös kép az utolsó tervig megmarad, utána minden fájl eltűnik.
  foreach (array_keys($T->posts) as $id) if ($id !== $saved['design_id']) wp_delete_post($id);
  array_map(fn($f) => basename($f) === basename($files[0]) || in_array('https://shop.test/uploads/'.basename($f), [$saved['preview_url'], $saved['print_url']], true) || unlink($f), glob($uploads.'/*'));
  $T->user = 7; design('fehér', 'S', $layers); $T->user = 0;
  nb_cleanup_orphan_designs();
  check('a közös kép megmarad, a törölt terv fájljai nem', [count(glob($uploads.'/nb_image_*')), file_exists($uploads.'/'.basename($saved['print_url']))], [1, false]);
});
guard('kérésméret', function(){
  check('a feltöltési korlát számít', nb_designer_max_request_bytes('16M', '512M'), 16 * MB_IN_BYTES);
  check('kevés PHP-memóriánál kisebb a kérés', nb_designer_max_request_bytes('64M', '134217728'), intval(64 * MB_IN_BYTES / 3.5));
  check('korlát nélkül', nb_designer_max_request_bytes('0', '-1'), 0);
});
guard('gyorsítótár', function() use ($shop, $T){
  $T->purges = 0; nb_update_settings($shop); check('változatlan beállítás nem ürít gyorsítótárat', $T->purges, 0);
  nb_update_settings(['fee_per_cm2'=>4] + $shop); check('árváltozás üríti a gyorsítótárat', $T->purges, 1);
  run_hook('updated_post_meta', 1, 999, '_price'); check('nem tervezhető termék ára nem üríti', $T->purges, 1);
  run_hook('updated_post_meta', 1, 1, '_price'); check('tervezhető termék ára üríti', $T->purges, 2);
});
echo $failed ? "\n$failed ellenőrzés nem felelt meg.\n" : "\nMinden ellenőrzés rendben.\n";
exit($failed ? 1 : 0);
