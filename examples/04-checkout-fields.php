<?php

add_action('woocommerce_init', function () {
    woocommerce_register_additional_checkout_field([
        'id' => 'pizza/door-code',
        'label' => 'Door code',
        'location' => 'order',
        'type' => 'text',
    ]);
});
