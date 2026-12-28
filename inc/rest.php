<?php
if ( ! defined('ABSPATH') ) exit;

if ( ! function_exists('nb_rest_prepare_cart_environment') ) {
  function nb_rest_prepare_cart_environment(){
    if ( ! function_exists('WC') || ! WC() ) {
      return new WP_Error('wc','WooCommerce szükséges', ['status'=>500]);
    }
    if ( null === WC()->cart && function_exists('wc_load_cart') ) {
      wc_load_cart();
    }
    if ( null === WC()->session && method_exists(WC(), 'initialize_session') ) {
      WC()->initialize_session();
    }
    if ( null === WC()->cart ) {
      return new WP_Error('wc_cart','WooCommerce kosár nem elérhető', ['status'=>500]);
    }
    if ( method_exists(WC()->cart, 'get_cart') ) {
      WC()->cart->get_cart();
    }
    if ( function_exists('wc_clear_notices') ) {
      wc_clear_notices();
    }
    if ( WC()->session && method_exists(WC()->session, 'set_customer_session_cookie') ) {
      WC()->session->set_customer_session_cookie(true);
    }
    return true;
  }
}

if ( ! function_exists('nb_rest_cart_single_add') ) {
  function nb_rest_cart_single_add($design_id, $args = []){
    $design_id = intval($design_id);
    if (! $design_id) {
      return new WP_Error('bad','Hiányzó design_id', ['status'=>400]);
    }

    $quantity = isset($args['quantity']) ? intval($args['quantity']) : 1;
    if ($quantity < 1) {
      $quantity = 1;
    }

    $extra_cart_item_data = [];
    if (!empty($args['cart_item_data']) && is_array($args['cart_item_data'])){
      $extra_cart_item_data = $args['cart_item_data'];
    }

    $size_value = '';
    $size_label = '';
    if (!empty($args['size'])){
      $size_input = $args['size'];
      if (is_array($size_input)){
        if (isset($size_input['value'])){
          $size_value = (string)$size_input['value'];
        } elseif (isset($size_input['size'])){
          $size_value = (string)$size_input['size'];
        }
        if (isset($size_input['label'])){
          $size_label = (string)$size_input['label'];
        } elseif (isset($size_input['display'])){
          $size_label = (string)$size_input['display'];
        }
      } else {
        $size_value = (string)$size_input;
      }
    }

    $size_value = trim($size_value);
    if ($size_value !== '' && function_exists('wc_clean')) {
      $size_value = wc_clean($size_value);
    }
    $size_label = trim(wp_strip_all_tags($size_label));
    if ($size_label === '' && $size_value !== '') {
      $size_label = $size_value;
    }

    $product_id = intval(get_post_meta($design_id,'product_id',true));
    if (! $product_id) {
      return new WP_Error('product','Hiányzó termék', ['status'=>400]);
    }

    $product = wc_get_product($product_id);
    if (! $product) {
      return new WP_Error('product','A termék nem található', ['status'=>400]);
    }

    $raw_attrs = nb_design_json_meta($design_id, 'attributes_json');
    if ($size_value !== ''){
      $raw_attrs['pa_size'] = $size_value;
      $raw_attrs['size'] = $size_value;
      $raw_attrs['attribute_pa_size'] = $size_value;
    }
    if ($size_label !== ''){
      $raw_attrs['size_label'] = $size_label;
    }

    $price_ctx = nb_design_json_meta($design_id, 'price_ctx');
    if ($size_value !== ''){
      $price_ctx['size'] = $size_value;
    }
    if ($size_label !== ''){
      $price_ctx['size_label'] = $size_label;
    }

    $variation_attrs = [];
    $cart_product_id = $product_id;
    $variation_id = 0;

    if ($product->is_type('variation')){
      $variation_id = $product->get_id();
      $cart_product_id = $product->get_parent_id() ?: $product_id;
      foreach ($product->get_attributes() as $attr_name => $attr_value){
        $attr_name = is_string($attr_name) ? trim($attr_name) : '';
        if ($attr_name === '') continue;
        $variation_attrs['attribute_'.$attr_name] = $attr_value;
      }
      $parent = wc_get_product($cart_product_id);
      if ($parent) {
        $product = $parent;
      }
    } elseif ($product->is_type('variable')) {
      $normalized_map = [];
      foreach ($raw_attrs as $key=>$value){
        if (!is_scalar($value)) continue;
        $clean_value = wc_clean((string)$value);
        if ($clean_value === '') continue;
        $clean_key = '';
        if (is_string($key) || is_numeric($key)){
          $clean_key = nb_utf8_strtolower(trim((string)$key));
        }
        if ($clean_key === '') continue;
        $normalized_map[$clean_key] = $clean_value;
        if (strpos($clean_key, 'attribute_') === 0){
          $normalized_map[substr($clean_key, 10)] = $clean_value;
        } elseif (strpos($clean_key, 'pa_') === 0){
          $normalized_map['attribute_'.$clean_key] = $clean_value;
          $normalized_map[substr($clean_key, 3)] = $clean_value;
        } else {
          $normalized_map['attribute_'.$clean_key] = $clean_value;
          $normalized_map['pa_'.$clean_key] = $clean_value;
        }
      }

      $product_variation_attributes = $product->get_variation_attributes();
      foreach ($product_variation_attributes as $attribute_name=>$options){
        $attribute_key = (string)$attribute_name;
        $normalized_attribute = nb_utf8_strtolower($attribute_key);
        $search_keys = [
          $normalized_attribute,
          nb_utf8_strtolower(str_replace('attribute_', '', $attribute_key)),
        ];
        $short = str_replace('attribute_', '', $attribute_key);
        $short_lower = nb_utf8_strtolower($short);
        if (strpos($short_lower, 'pa_') === 0){
          $search_keys[] = substr($short_lower, 3);
        } else {
          $search_keys[] = 'pa_'.$short_lower;
        }
        $matched_value = null;
        foreach ($search_keys as $candidate){
          if (isset($normalized_map[$candidate])){
            $matched_value = $normalized_map[$candidate];
            break;
          }
        }
        if ($matched_value === null) continue;
        if (is_array($options) && !empty($options) && !in_array($matched_value, $options, true)){
          $slug_candidate = sanitize_title($matched_value);
          if (in_array($slug_candidate, $options, true)){
            $matched_value = $slug_candidate;
          }
        }
        $variation_attrs[$attribute_name] = $matched_value;
      }

      $required_keys = array_filter(array_keys($product_variation_attributes));
      if (!empty($required_keys)){
        $missing = array_diff($required_keys, array_keys($variation_attrs));
        if (!empty($missing)){
          return new WP_Error('variant','Hiányzó variációs adatok', ['status'=>400]);
        }
      }

      if (!empty($variation_attrs)){
        if (!class_exists('WC_Data_Store')){
          return new WP_Error('wc','WooCommerce adatbolt nem érhető el', ['status'=>500]);
        }
        $data_store = WC_Data_Store::load('product');
        $match = $data_store->find_matching_product_variation($product, $variation_attrs);
        if ($match){
          $variation_id = $match;
          if (function_exists('wc_get_product_variation_attributes')) {
            $resolved_attrs = wc_get_product_variation_attributes($variation_id);
            if (is_array($resolved_attrs) && !empty($resolved_attrs)){
              $variation_attrs = $resolved_attrs;
            }
          }
        } else {
          return new WP_Error('variant','A kiválasztott kombináció nem elérhető', ['status'=>400]);
        }
      }
      if (! $variation_id) {
        return new WP_Error('variant','A kiválasztott kombináció nem elérhető', ['status'=>400]);
      }
    }

    $variation_product = null;
    if ($variation_id){
      $variation_product = wc_get_product($variation_id);
      if (! $variation_product){
        return new WP_Error('variant','A kiválasztott variáció nem található', ['status'=>400]);
      }
      if ('publish' !== $variation_product->get_status()){
        return new WP_Error('variant','A kiválasztott variáció nem érhető el', ['status'=>400]);
      }
      if (! $variation_product->is_in_stock() && ! $variation_product->backorders_allowed()){
        return new WP_Error('variant','A kiválasztott variáció nincs készleten', ['status'=>400]);
      }
    } else {
      if ('publish' !== $product->get_status()){
        return new WP_Error('product','A termék nem érhető el', ['status'=>400]);
      }
      if (! $product->is_in_stock() && ! $product->backorders_allowed()){
        return new WP_Error('product','A termék nincs készleten', ['status'=>400]);
      }
    }

    $preview_url = get_post_meta($design_id,'preview_url',true);
    $print_url = get_post_meta($design_id,'print_url',true);
    $print_width_px = intval(get_post_meta($design_id,'print_width_px',true));
    $print_height_px = intval(get_post_meta($design_id,'print_height_px',true));
    $preview_back_url = get_post_meta($design_id,'preview_back_url',true);
    $print_back_url = get_post_meta($design_id,'print_back_url',true);
    $print_back_width_px = intval(get_post_meta($design_id,'print_back_width_px',true));
    $print_back_height_px = intval(get_post_meta($design_id,'print_back_height_px',true));
    $printed_side_count = intval(get_post_meta($design_id,'printed_side_count',true));

    $unique_key = function_exists('wp_generate_uuid4') ? wp_generate_uuid4() : uniqid('nb_', true);

    $cart_item_data = [
      'nb_design_id'     => $design_id,
      'preview_url'      => $preview_url,
      'print_url'        => $print_url ?: $preview_url,
      'print_width_px'   => $print_width_px,
      'print_height_px'  => $print_height_px,
      'nb_cart_line_uid' => $unique_key,
      'unique_key'       => 'nb_'.$unique_key,
    ];
    if ($preview_back_url){
      $cart_item_data['preview_back_url'] = $preview_back_url;
    }
    if ($print_back_url){
      $cart_item_data['print_back_url'] = $print_back_url;
    }
    if ($print_back_width_px){
      $cart_item_data['print_back_width_px'] = $print_back_width_px;
    }
    if ($print_back_height_px){
      $cart_item_data['print_back_height_px'] = $print_back_height_px;
    }
    if ($printed_side_count > 0){
      $cart_item_data['nb_printed_side_count'] = $printed_side_count;
    }

    if (!empty($extra_cart_item_data)){
      foreach ($extra_cart_item_data as $extra_key => $extra_value){
        if (!is_string($extra_key) || $extra_key === ''){
          continue;
        }
        if (is_scalar($extra_value) || is_array($extra_value)){
          $cart_item_data[$extra_key] = $extra_value;
        }
      }
    }

    if (!empty($price_ctx)){
      $cart_item_data['nb_price_ctx_override'] = $price_ctx;
    }
    if ($size_label !== ''){
      $cart_item_data['nb_size_label_override'] = $size_label;
    }

    $override_ids = array_filter([$cart_product_id, $variation_id ? $variation_id : null]);
    $purchasable_filter = function($purchasable, $product_obj) use ($override_ids) {
      if (! is_object($product_obj) || ! is_a($product_obj, 'WC_Product')) {
        return $purchasable;
      }
      $id = $product_obj->get_id();
      if (! in_array($id, $override_ids, true)) {
        return $purchasable;
      }
      if (! $product_obj->exists()) {
        return false;
      }
      if ('publish' !== $product_obj->get_status()) {
        return false;
      }
      if (! $product_obj->is_in_stock() && ! $product_obj->backorders_allowed()) {
        return false;
      }
      if ($product_obj->get_price() === '') {
        return true;
      }
      return $purchasable;
    };

    add_filter('woocommerce_is_purchasable', $purchasable_filter, 10, 2);
    add_filter('woocommerce_variation_is_purchasable', $purchasable_filter, 10, 2);

    $added = WC()->cart->add_to_cart($cart_product_id, $quantity, $variation_id, $variation_attrs, $cart_item_data);

    remove_filter('woocommerce_is_purchasable', $purchasable_filter, 10);
    remove_filter('woocommerce_variation_is_purchasable', $purchasable_filter, 10);

    if (! $added) {
      $message = '';
      if (function_exists('wc_get_notices')){
        $errors = wc_get_notices('error');
        if (!empty($errors)){
          $pieces = [];
          foreach ($errors as $notice){
            if (is_array($notice) && isset($notice['notice'])){
              $pieces[] = wp_strip_all_tags($notice['notice']);
            } elseif (is_string($notice)){
              $pieces[] = wp_strip_all_tags($notice);
            }
          }
          $message = trim(implode(' ', array_filter($pieces)));
        }
        wc_clear_notices();
      }
      if ($message === ''){
        $message = 'Nem sikerült kosárba tenni';
      }
      return new WP_Error('cart', $message, ['status'=>500]);
    }

    return ['cart_item_key'=>$added];
  }
}

add_action('rest_api_init', function(){
  $permission_callback = function($req){
    $nonce = $req->get_header('X-WP-Nonce');
    if ( ! $nonce ) $nonce = $req->get_param('_wpnonce');
    if ( ! wp_verify_nonce($nonce, 'wp_rest') ) {
      return new WP_Error('rest_forbidden', 'Érvénytelen biztonsági token.', ['status' => 403]);
    }
    return true;
  };

  register_rest_route('nb/v1','/save', [
    'methods'  => 'POST',
    'permission_callback' => $permission_callback,
    'callback' => function($req){
      $rate = nb_check_rate_limit(
        'save',
        apply_filters('nb_designer_save_rate_limit', 20),
        apply_filters('nb_designer_save_rate_window', 10 * MINUTE_IN_SECONDS)
      );
      if (is_wp_error($rate)) return $rate;

      $limits = nb_design_upload_limits();
      $meta = $req->get_param('meta');
      $meta = is_array($meta) ? $meta : [];

      // Az árazási kontextust a szerver konfigurációjához kötjük; a kliens nem adhat meg
      // tetszőleges terméket vagy nem létező típus|szín párost.
      $storedSettings = nb_get_settings([]);
      $serverSettings = nb_sync_mockup_references(is_array($storedSettings) ? $storedSettings : []);
      $product_id = intval($meta['product_id'] ?? 0);
      $priceCtx = nb_validate_design_price_ctx($meta['price_ctx'] ?? [], $product_id, $serverSettings);
      if (is_wp_error($priceCtx)) return $priceCtx;
      // A méret és a felirata is a termék beállításaiból jön, különben a méretfelár megkerülhető.
      $size = nb_validate_design_size($priceCtx['size'] ?? '', $product_id, $serverSettings);
      if (is_wp_error($size)) return $size;
      $priceCtx['size'] = $priceCtx['size_label'] = $size;
      $attributes = isset($meta['attributes_json']) && is_array($meta['attributes_json']) ? $meta['attributes_json'] : [];
      if (isset($priceCtx['type'])) $attributes['pa_type'] = $priceCtx['type'];
      if (isset($priceCtx['color'])) $attributes['pa_color'] = $priceCtx['color'];
      $attributes['pa_size'] = $attributes['size_label'] = $size;

      $data = nb_decode_png_data_url($req->get_param('png_base64'), intval($limits['preview_bytes']), 'bad_png', 'előnézeti PNG');
      if (is_wp_error($data)) return $data;
      $print_png = $req->get_param('print_png_base64');
      $print_data = $data;
      if ($print_png){
        $print_data = nb_decode_png_data_url($print_png, intval($limits['print_bytes']), 'bad_print_png', 'nyomdai PNG');
        if (is_wp_error($print_data)) return $print_data;
      }
      $back_data = null;
      $back_print_data = null;
      $png_back = $req->get_param('png_back_base64');
      $print_png_back = $req->get_param('print_png_back_base64');
      if ($png_back){
        $back_data = nb_decode_png_data_url($png_back, intval($limits['preview_bytes']), 'bad_png_back', 'hátoldali PNG');
        if (is_wp_error($back_data)) return $back_data;
      }
      if ($print_png_back){
        $back_print_data = nb_decode_png_data_url($print_png_back, intval($limits['print_bytes']), 'bad_print_png_back', 'hátoldali nyomdai PNG');
        if (is_wp_error($back_print_data)) return $back_print_data;
      }

      if ( ! function_exists('wp_upload_bits') ) require_once ABSPATH.'wp-admin/includes/file.php';
      $timestamp = time();
      $paths = [];
      $store = function($prefix, $bytes, $ext = 'png') use (&$paths, $timestamp){
        $result = wp_upload_bits(nb_design_file_name($prefix, $timestamp, $ext), null, $bytes);
        if (!empty($result['error'])) return new WP_Error('upload','Mentési hiba: '.$result['error'], ['status'=>500]);
        $paths[] = $result['file'];
        return esc_url_raw($result['url']);
      };
      // Hiba esetén a már kiírt fájlok ne maradjanak a tárhelyen.
      $fail = function($error) use (&$paths){
        foreach ($paths as $path){
          if (file_exists($path)) wp_delete_file($path);
        }
        return $error;
      };

      $layers = nb_extract_layer_images($req->get_param('layers'), $limits, $store);
      if (is_wp_error($layers)) return $fail($layers);
      $layers_json = wp_json_encode($layers);
      if ($layers_json === false || strlen($layers_json) > intval($limits['layers_bytes'])) {
        return $fail(new WP_Error('bad_layers','A terv adatai túl nagyok vagy hibásak', ['status'=>413]));
      }

      $preview_url = $store('nb_preview', $data);
      if (is_wp_error($preview_url)) return $fail($preview_url);
      $print_url = $store('nb_print', $print_data);
      if (is_wp_error($print_url)) return $fail($print_url);
      $print_width_px = max(0, intval($req->get_param('print_width_px')));
      $print_height_px = max(0, intval($req->get_param('print_height_px')));
      $back_preview_url = $back_data !== null ? $store('nb_preview_back', $back_data) : '';
      if (is_wp_error($back_preview_url)) return $fail($back_preview_url);
      $back_print_url = $back_print_data !== null ? $store('nb_print_back', $back_print_data) : '';
      if (is_wp_error($back_print_url)) return $fail($back_print_url);
      $print_back_width_px = max(0, intval($req->get_param('print_back_width_px')));
      $print_back_height_px = max(0, intval($req->get_param('print_back_height_px')));

      // A nyomtatott oldalak számát és a kétoldalas felárat a szerver határozza meg a
      // ténylegesen feltöltött fájlokból és a saját beállításaiból, nem a kérésből.
      $has_back = $back_print_url !== '' || $back_preview_url !== '';
      $printed_side_count = $has_back ? 2 : 1;
      $double_enabled = $has_back ? 1 : 0;
      $double_fee = $has_back ? max(0, floatval($serverSettings['double_sided_fee'] ?? 0)) : 0;
      $printed_sides = isset($meta['printed_sides']) ? $meta['printed_sides'] : [];

      $frontArea = nb_design_physical_area($serverSettings, $priceCtx, 'front');
      $backArea = nb_design_physical_area($serverSettings, $priceCtx, 'back');
      $post_author = get_current_user_id();
      $access_key = bin2hex(random_bytes(16));
      // A wp_insert_post leveszi a visszaperjeleket, ezért wp_slash nélkül a JSON (ékezet, idézőjel, sortörés) megsérülne.
      $post_id = wp_insert_post(wp_slash([
        'post_type'=>'nb_design','post_status'=>'publish',
        'post_title'=>'Design #'.time(),
        'post_author' => $post_author,
        'meta_input'=>[
          'nb_data_version' => 2,
          'nb_access_key'   => $access_key,
          'preview_url'     => $preview_url,
          'print_url'       => $print_url,
          'layers_json'     => $layers_json,
          'width_mm'        => $frontArea['width_mm'],
          'height_mm'       => $frontArea['height_mm'],
          'dpi'             => $frontArea['dpi'],
          'mockup_id'       => $frontArea['mockup_id'],
          'print_area_id'   => $frontArea['area_id'],
          'back_width_mm'   => $backArea['width_mm'],
          'back_height_mm'  => $backArea['height_mm'],
          'back_dpi'        => $backArea['dpi'],
          'back_mockup_id'  => $backArea['mockup_id'],
          'back_print_area_id' => $backArea['area_id'],
          'product_id'      => $product_id,
          'attributes_json' => wp_json_encode($attributes),
          'price_ctx'       => wp_json_encode($priceCtx),
          'print_width_px'  => $print_width_px,
          'print_height_px' => $print_height_px,
          'preview_back_url'    => $back_preview_url,
          'print_back_url'      => $back_print_url,
          'print_back_width_px' => $print_back_width_px,
          'print_back_height_px'=> $print_back_height_px,
          'double_sided_enabled'=> $double_enabled,
          'printed_side_count'  => $printed_side_count,
          'double_sided_fee'    => $double_fee,
          'printed_sides_json'  => wp_json_encode(is_array($printed_sides) ? $printed_sides : []),
        ]
      ]));
      if (is_wp_error($post_id) || !$post_id) return $fail(new WP_Error('db','Nem sikerült menteni', ['status'=>500]));
      // Képenként egy sor: a takarítás ebből tudja, hogy egy képet más terv is használ-e.
      foreach (nb_layer_image_urls($layers) as $image_url) add_post_meta($post_id, 'nb_layer_image', esc_url_raw($image_url));
      return [
        'design_id'   => $post_id,
        'design_key'  => $access_key,
        'preview_url' => $preview_url,
        'print_url'   => $print_url,
      ];
    }
  ]);

  register_rest_route('nb/v1','/add-to-cart', [
    'methods'=>'POST',
    'permission_callback'=>$permission_callback,
    'callback'=>function($req){
      $design_id = intval($req->get_param('design_id'));
      if (! $design_id) {
        return new WP_Error('bad','Hiányzó design_id', ['status'=>400]);
      }
      if (get_post_type($design_id) !== 'nb_design' || !nb_user_can_open_design($design_id, $req->get_param('design_key'))) {
        return new WP_Error('design_not_found','A terv nem található. Frissítsd az oldalt, és próbáld újra.', ['status'=>404]);
      }

      $prepared = nb_rest_prepare_cart_environment();
      if (is_wp_error($prepared)) {
        return $prepared;
      }

      $storedSettings = nb_get_settings([]);
      $settings = is_array($storedSettings) ? $storedSettings : [];
      $settings = nb_clean_settings_unicode($settings);
      $design_product_id = intval(get_post_meta($design_id, 'product_id', true));

      $added = false;
      $bulk_sizes = $req->get_param('bulk_sizes');
      if (is_array($bulk_sizes) && !empty($bulk_sizes)){
        $normalized_entries = [];
        foreach ($bulk_sizes as $entry){
          if (!is_array($entry)){
            if (is_string($entry) && trim($entry) !== ''){
              $entry = ['value'=>$entry, 'quantity'=>1];
            } else {
              continue;
            }
          }
          $quantity = isset($entry['quantity']) ? intval($entry['quantity']) : 0;
          if ($quantity < 1) {
            continue;
          }
          $size = nb_validate_design_size($entry['value'] ?? ($entry['size'] ?? ''), $design_product_id, $settings);
          if (is_wp_error($size)) return $size;
          $normalized_entries[] = ['quantity' => $quantity, 'size' => $size];
        }
        $total_quantity = 0;
        foreach ($normalized_entries as $entry){
          $total_quantity += $entry['quantity'];
        }
        if ($total_quantity <= 0){
          return new WP_Error('cart','Nem lett mennyiség kiválasztva', ['status'=>400]);
        }
        // A csoport kedvezmény nélkül is kell: a vevő a kosárban később átlépheti a sávhatárt.
        $group_id = function_exists('wp_generate_uuid4') ? wp_generate_uuid4() : uniqid('nb_bulk_', true);
        foreach ($normalized_entries as $entry){
          $result = nb_rest_cart_single_add($design_id, [
            'size'     => ['value'=>$entry['size'], 'label'=>$entry['size']],
            'quantity' => $entry['quantity'],
            'cart_item_data' => ['nb_bulk_group_id' => $group_id],
          ]);
          if (is_wp_error($result)) {
            return $result;
          }
          $added = true;
        }
      } else {
        $quantity = intval($req->get_param('quantity'));
        if ($quantity < 1) {
          $quantity = 1;
        }
        $size_override = $req->get_param('size_override');
        if (is_array($size_override)) $size_override = $size_override['value'] ?? ($size_override['size'] ?? '');
        if (!is_scalar($size_override) || trim((string)$size_override) === '') {
          $size_override = nb_design_json_meta($design_id, 'price_ctx')['size'] ?? '';
        }
        $size = nb_validate_design_size($size_override, $design_product_id, $settings);
        if (is_wp_error($size)) return $size;
        $result = nb_rest_cart_single_add($design_id, [
          'size'     => ['value'=>$size, 'label'=>$size],
          'quantity' => $quantity,
        ]);
        if (is_wp_error($result)) {
          return $result;
        }
        $added = true;
      }

      if ($added) {
        if (method_exists(WC()->cart, 'set_session')) {
          WC()->cart->set_session();
        }
        if (method_exists(WC()->cart, 'maybe_set_cart_cookies')) {
          WC()->cart->maybe_set_cart_cookies();
        }
        if (method_exists(WC()->cart, 'calculate_totals')) {
          WC()->cart->calculate_totals();
        }
        return ['ok'=>true,'redirect'=>wc_get_cart_url()];
      }

      return new WP_Error('cart','Nem sikerült kosárba tenni', ['status'=>500]);
    }
  ]);

  register_rest_route('nb/v1','/templates', [
    'methods'=>'GET',
    'permission_callback'=>'__return_true',
    'callback'=>function($req){
      $cat_id = intval($req->get_param('category'));
      $search = sanitize_text_field($req->get_param('search'));
      
      $args = [
        'post_type' => 'nb_template',
        'post_status' => 'publish',
        'posts_per_page' => 50,
        'orderby' => 'date',
        'order' => 'DESC'
      ];

      if ($cat_id > 0){
        $args['tax_query'] = [[
          'taxonomy' => 'nb_template_cat',
          'field' => 'term_id',
          'terms' => $cat_id
        ]];
      }

      if ($search !== ''){
        $args['s'] = $search;
      }

      $query = new WP_Query($args);
      $templates = [];
      foreach($query->posts as $p){
        $preview = get_post_meta($p->ID, 'preview_url', true);
        $templates[] = [
          'id' => $p->ID,
          'title' => $p->post_title,
          'preview_url' => $preview
        ];
      }

      $categories = [];
      $terms = get_terms(['taxonomy'=>'nb_template_cat', 'hide_empty'=>false]);
      if (!is_wp_error($terms)){
        foreach($terms as $t){
          $categories[] = [
            'id' => $t->term_id,
            'name' => $t->name,
            'count' => $t->count
          ];
        }
      }

      return [
        'templates' => $templates,
        'categories' => $categories
      ];
    }
  ]);

  register_rest_route('nb/v1','/load-design', [
    'methods'=>'GET',
    'permission_callback'=>'__return_true',
    'callback'=>function($req){
      $id = intval($req->get_param('id'));
      if (!$id) return new WP_Error('no_id','Hiányzó ID', ['status'=>400]);
      // Idegen tervnél is „nem található”, hogy a sorszámokból ne derüljön ki, melyik létezik.
      if (!nb_user_can_open_design($id, $req->get_param('key'))) return new WP_Error('not_found','Nem található', ['status'=>404]);

      return [
        'id' => $id,
        'layers' => nb_design_json_meta($id, 'layers_json') ?: null,
        'meta' => [
          'product_id' => get_post_meta($id, 'product_id', true),
          'attributes_json' => nb_design_json_meta($id, 'attributes_json') ?: null,
          'price_ctx' => nb_design_json_meta($id, 'price_ctx') ?: null,
        ],
      ];
    }
  ]);

  register_rest_route('nb/v1','/settings',[
    'methods'=>'GET','permission_callback'=>'__return_true',
    'callback'=>function(){ return nb_public_settings(); }
  ]);
});
