<?php

add_action('woocommerce_order_status_processing', function ($order_id, WC_Order $order) {
    wp_remote_post('https://api.telegram.org/bot' . PIZZA_BOT_TOKEN . '/sendMessage', [
        'timeout' => 5,
        'body' => ['chat_id' => PIZZA_CHAT, 'text' => "Order №{$order->get_order_number()}: {$order->get_total()}"],
    ]);
}, 10, 2);
