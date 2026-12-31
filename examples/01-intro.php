<?php
// a box for each pizza, delivery is free from 500
add_action('woocommerce_cart_calculate_fees', function (WC_Cart $cart) {
    $boxes = 0;
    foreach ($cart->get_cart() as $item) {
        if (has_term('pizza', 'product_cat', $item['product_id'])) {
            $boxes += $item['quantity'];
        }
    }
    if ($boxes) {
        $cart->add_fee('Boxes', $boxes * 10);
    }
    if ($cart->get_subtotal() < 500) {
        $cart->add_fee('Delivery', 60);
    }
});

// every third pizza is half price
add_action('woocommerce_before_calculate_totals', function (WC_Cart $cart) {
    foreach ($cart->get_cart() as $item) {
        if ($item['quantity'] >= 3) {
            $price = (float) $item['data']->get_regular_price();
            $free = intdiv($item['quantity'], 3);
            $item['data']->set_price($price - $price * 0.5 * $free / $item['quantity']);
        }
    }
});

// a minimum order
add_action('woocommerce_check_cart_items', function () {
    if (WC()->cart->get_subtotal() < 200) {
        wc_add_notice('The minimum order is ' . wc_price(200), 'error');
    }
});

// a label instead of a dry "In stock"
add_filter('woocommerce_get_availability_text', function ($text, WC_Product $product) {
    $left = $product->get_stock_quantity();
    return $left && $left < 5 ? "Only $left left, hurry up" : $text;
}, 10, 2);

function show_cart(array $items): void
{
    $cart = WC()->cart;
    $cart->empty_cart();
    foreach ($items as $sku => $amount) {
        $cart->add_to_cart(wc_get_product_id_by_sku($sku), $amount);
    }
    $cart->calculate_totals();
    $money = fn ($sum) => html_entity_decode(wp_strip_all_tags(wc_price($sum)));
    foreach ($cart->get_cart() as $item) {
        echo $item['data']->get_name(), ' × ', $item['quantity'], ' = ', $money($item['line_total']), "\n";
    }
    foreach ($cart->get_fees() as $fee) {
        echo '  + ', $fee->name, ': ', $money($fee->total), "\n";
    }
    echo 'Total: ', $money($cart->get_total('edit')), "\n";
    wc_clear_notices();
    do_action('woocommerce_check_cart_items');
    foreach (wc_get_notices('error') as $notice) {
        echo '⛔ ', html_entity_decode(wp_strip_all_tags($notice['notice'])), "\n";
    }
    echo "\n";
}

demo(function () {
    wc_load_cart();
    show_cart(['drink-1' => 2]);
    show_cart(['pizza-1' => 1, 'drink-1' => 1]);
    show_cart(['pizza-1' => 3]);

    foreach (['pizza-1', 'pizza-2', 'pizza-3'] as $sku) {
        $product = wc_get_product(wc_get_product_id_by_sku($sku));
        echo $product->get_name(), ': ', $product->get_availability()['availability'], "\n";
    }
});
