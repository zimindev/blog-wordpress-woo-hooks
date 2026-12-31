<?php

add_action('woocommerce_single_product_summary', function () {
    global $product;
    if ($minutes = $product->get_meta('minutes')) {
        printf('<p>⏱ %d min</p>', $minutes);
    }
}, 25);                                    // 10 is the price, 30 is the button

add_filter('woocommerce_product_tabs', function ($tabs) {
    unset($tabs['additional_information']);
    $tabs['delivery'] = ['title' => 'Delivery', 'priority' => 20, 'callback' => fn () => print('<p>30–50 minutes</p>')];
    return $tabs;
});

add_filter('woocommerce_product_single_add_to_cart_text', fn () => 'I want it!');
