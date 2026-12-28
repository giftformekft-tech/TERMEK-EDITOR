<?php
if ( ! defined('ABSPATH') ) exit;

/** Egy darab egyedi nyomatának díja a mentett tervhez, a mindenkori admin beállításokból. */
function nb_calc_fee_for_design($design_id, $override_ctx = []){
  $w = floatval(get_post_meta($design_id,'width_mm',true))/10;
  $h = floatval(get_post_meta($design_id,'height_mm',true))/10;

  $price_ctx = nb_design_json_meta($design_id, 'price_ctx');
  foreach ((array)$override_ctx as $key=>$value){
    if (is_scalar($value)) $price_ctx[$key] = (string)$value;
  }

  // Ha van hátoldali nyomdai fájl, az kétoldalas nyomtatás, függetlenül a tárolt számtól.
  $two_sided = intval(get_post_meta($design_id,'printed_side_count',true)) > 1
    || get_post_meta($design_id,'print_back_url',true)
    || get_post_meta($design_id,'preview_back_url',true);

  $fee = nb_print_fee_parts(
    nb_get_settings([]),
    intval($price_ctx['product_id'] ?? get_post_meta($design_id,'product_id',true)),
    $price_ctx['type'] ?? '',
    $price_ctx['color'] ?? '',
    $price_ctx['size'] ?? '',
    (bool)$two_sided,
    max(0, $w * $h)
  );
  return $fee['total'];
}

/** A fő tervező tétele-e. A csapattervező tételei a saját ársávjaikból kapnak árat. */
function nb_is_priced_design_item($item){
  return !empty($item['nb_design_id']) && empty($item['nb_team']);
}

function nb_cart_item_print_fee($item){
  $override = !empty($item['nb_price_ctx_override']) && is_array($item['nb_price_ctx_override']) ? $item['nb_price_ctx_override'] : [];
  return nb_calc_fee_for_design(intval($item['nb_design_id']), $override);
}

/**
 * A nyomat díja a darabárba kerül, így minden darabra jár, és ugyanazt az áfakulcsot kapja,
 * mint a termék. A WooCommerce egy kérésen belül többször is újraszámol, ezért megjegyezzük,
 * milyen alapárra tettük rá a díjat, hogy ne adódjon hozzá kétszer.
 */
function nb_apply_print_price_to_cart($cart){
  static $applied = [];
  if (is_admin() && !defined('DOING_AJAX')) return;
  if (!is_object($cart) || !method_exists($cart, 'get_cart')) return;
  foreach ($cart->get_cart() as $key => $item){
    if (!nb_is_priced_design_item($item) || empty($item['data']) || !is_a($item['data'], 'WC_Product')) continue;
    $product = $item['data'];
    $current = floatval($product->get_price('edit'));
    $memo = $applied[$key] ?? null;
    $base = $memo && $memo['object'] === spl_object_id($product) && abs($memo['price'] - $current) < 0.0001 ? $memo['base'] : $current;
    $price = $base + nb_cart_item_print_fee($item);
    $product->set_price($price);
    $applied[$key] = ['object'=>spl_object_id($product), 'price'=>$price, 'base'=>$base];
  }
}
add_action('woocommerce_before_calculate_totals', 'nb_apply_print_price_to_cart', 20);
// A mini kosár a munkamenetből töltött tételeket összesítés nélkül is kiírja.
add_action('woocommerce_cart_loaded_from_session', 'nb_apply_print_price_to_cart', 20);

/** Mennyiségi kedvezmény: a kosárban lévő aktuális darabszám alapján, a termék és a nyomat együttes árára. */
add_action('woocommerce_cart_calculate_fees', function($cart){
  if ( is_admin() && ! defined('DOING_AJAX') ) return;
  $groups = [];
  foreach ($cart->get_cart() as $item){
    if (!nb_is_priced_design_item($item)) continue;
    // A több méretben rendelt terv közös csoport; az egyesével betett tételeket a terv köti össze.
    $group_id = (string)($item['nb_bulk_group_id'] ?? '');
    if ($group_id === '') $group_id = 'design-'.intval($item['nb_design_id']);
    $quantity = max(1, intval($item['quantity'] ?? 1));
    $line_total = 0;
    if (!empty($item['data']) && is_a($item['data'], 'WC_Product')){
      $line_total = function_exists('wc_get_price_excluding_tax')
        ? wc_get_price_excluding_tax($item['data'], ['qty'=>$quantity])
        : floatval($item['data']->get_price()) * $quantity;
    }
    if (!isset($groups[$group_id])) $groups[$group_id] = ['base'=>0, 'quantity'=>0];
    $groups[$group_id]['quantity'] += $quantity;
    $groups[$group_id]['base'] += max(0, floatval($line_total));
  }
  if (!$groups) return;

  // Azonos nevű díjat a WooCommerce csak egyszer fogad el, ezért százalékonként összevonjuk.
  $settings = nb_get_settings([]);
  $discounts = [];
  foreach ($groups as $group){
    $percent = nb_find_bulk_discount_for_quantity($group['quantity'], $settings);
    if ($percent <= 0) continue;
    $label = (string)(function_exists('wc_format_decimal') ? wc_format_decimal($percent, 2) : number_format_i18n($percent, 2));
    $discounts[$label] = ($discounts[$label] ?? 0) + round($group['base'] * ($percent / 100), 2);
  }
  foreach ($discounts as $label => $amount){
    if ($amount > 0) $cart->add_fee(sprintf(__('Mennyiségi kedvezmény (−%s%%)','nb-designer'), $label), -$amount, false);
  }
});

/** A darabárban lévő nyomat díja szövegként, a kosár áfa-megjelenítése szerint. */
function nb_cart_item_print_fee_text($item){
  $fee = nb_cart_item_print_fee($item);
  if ($fee <= 0 || empty($item['data']) || !is_a($item['data'], 'WC_Product') || !function_exists('wc_price')) return '';
  $with_tax = function_exists('WC') && WC()->cart && method_exists(WC()->cart, 'display_prices_including_tax') && WC()->cart->display_prices_including_tax();
  $shown = $with_tax ? wc_get_price_including_tax($item['data'], ['price'=>$fee]) : wc_get_price_excluding_tax($item['data'], ['price'=>$fee]);
  return sprintf(__('%s / db, az ár része', 'nb-designer'), trim(html_entity_decode(wp_strip_all_tags(wc_price($shown)), ENT_QUOTES, 'UTF-8')));
}

add_filter('woocommerce_get_item_data', function($data, $item){
  if (!nb_is_priced_design_item($item)) return $data;
  $text = nb_cart_item_print_fee_text($item);
  if ($text !== '') $data[] = ['key'=>__('Egyedi nyomat', 'nb-designer'), 'value'=>$text];
  return $data;
}, 10, 2);

add_action('woocommerce_checkout_create_order_line_item', function($item, $cart_item_key, $values, $order){
  if (!empty($values['nb_design_id'])) $item->add_meta_data('nb_design_id',$values['nb_design_id']);
  if (!empty($values['preview_url']))  $item->add_meta_data('preview_url',$values['preview_url']);
  if (!empty($values['print_url']))    $item->add_meta_data('print_url',$values['print_url']);
  if (!empty($values['print_width_px']))  $item->add_meta_data('print_width_px', intval($values['print_width_px']));
  if (!empty($values['print_height_px'])) $item->add_meta_data('print_height_px', intval($values['print_height_px']));
  if (!empty($values['preview_back_url'])) $item->add_meta_data('preview_back_url',$values['preview_back_url']);
  if (!empty($values['print_back_url']))   $item->add_meta_data('print_back_url',$values['print_back_url']);
  if (!empty($values['print_back_width_px']))  $item->add_meta_data('print_back_width_px', intval($values['print_back_width_px']));
  if (!empty($values['print_back_height_px'])) $item->add_meta_data('print_back_height_px', intval($values['print_back_height_px']));
  if (!empty($values['nb_printed_side_count'])) $item->add_meta_data('nb_printed_side_count', intval($values['nb_printed_side_count']));
  $print_fee_text = nb_is_priced_design_item($values) ? nb_cart_item_print_fee_text($values) : '';
  if ($print_fee_text !== '') $item->add_meta_data(__('Egyedi nyomat', 'nb-designer'), $print_fee_text);

  $design_id = intval($values['nb_design_id'] ?? 0);
  if ($design_id && function_exists('nb_get_design_attribute_summary')){
    $product_id = $item->get_product_id();
    if (! $product_id && method_exists($item, 'get_product')){
      $product = $item->get_product();
      if ($product && is_a($product, 'WC_Product')){
        $product_id = $product->get_id();
      }
    }

    $extra_candidates = [];
    if (! empty($values['variation']) && is_array($values['variation'])){
      foreach ($values['variation'] as $meta_key => $meta_value){
        if (! is_scalar($meta_value)){
          continue;
        }
        if (! function_exists('nb_detect_attribute_group_from_key')){
          continue;
        }
        $group = nb_detect_attribute_group_from_key($meta_key);
        if (! $group){
          continue;
        }
        $clean = trim((string)$meta_value);
        if ($clean === ''){
          continue;
        }
        if (! isset($extra_candidates[$group])){
          $extra_candidates[$group] = [];
        }
        if (! in_array($clean, $extra_candidates[$group], true)){
          $extra_candidates[$group][] = $clean;
        }
      }
    }

    if (! empty($values['nb_size_label_override'])){
      $clean_override = trim((string)$values['nb_size_label_override']);
      if ($clean_override !== ''){
        if (! isset($extra_candidates['size'])){
          $extra_candidates['size'] = [];
        }
        if (! in_array($clean_override, $extra_candidates['size'], true)){
          $extra_candidates['size'][] = $clean_override;
        }
      }
    }

    $summary = nb_get_design_attribute_summary($design_id, $product_id, $item, $extra_candidates);
    if (! empty($summary)){
      foreach ($summary as $row){
        if (empty($row['key']) || empty($row['value'])){
          continue;
        }
        $meta_key = '_nb_attr_'.$row['key'].'_label';
        if (method_exists($item, 'update_meta_data')){
          $item->update_meta_data($meta_key, $row['value']);
        } else {
          $item->add_meta_data($meta_key, $row['value']);
        }
      }
    }
  }
},10,4);
