<?php

add_filter('woocommerce_get_price_html', function ($html, $product) {
    return $product->get_price() === '' ? 'Ask for the price' : $html;
}, 10, 2);
