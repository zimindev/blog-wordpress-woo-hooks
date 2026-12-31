<?php

add_action('plugins_loaded', function () {
    if (!class_exists('WooCommerce')) {
        return;
    }
    // hooks
});
