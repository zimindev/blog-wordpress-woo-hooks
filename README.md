# Customize WooCommerce with Hooks 🛒

![Customize WooCommerce with Hooks](cover.png)

> WooCommerce snippets: fees, discounts, free delivery, checkout fields, product tabs, prices, minimum order, stock labels and emails.

📖 Read on the blog: [blog.zimin.dev/woocommerce-hooks-customize-cart-checkout-without-plugins](https://blog.zimin.dev/woocommerce-hooks-customize-cart-checkout-without-plugins/)

▶️ Live demo: [zimindev.github.io/blog-wordpress-woo-hooks](https://zimindev.github.io/blog-wordpress-woo-hooks/)

Hi, friends! "Free delivery from 500", "a box costs 10", "no order less than 200": for each of these there is a paid plugin. And in fact these are ten lines with hooks. In the demo there is a real WooCommerce with a cart and rules of a pizzeria.

```php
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
```

## Where to put it

In your own small plugin, not in the theme: the rules of the shop must survive a redesign. Check that WooCommerce is on:

```php
add_action('plugins_loaded', function () {
    if (!class_exists('WooCommerce')) {
        return;
    }
    // hooks
});
```

## Checkout fields

In the old checkout with a shortcode:

```php
add_filter('woocommerce_checkout_fields', function ($fields) {
    unset($fields['billing']['billing_company'], $fields['billing']['billing_postcode']);
    $fields['billing']['billing_phone']['required'] = true;
    $fields['billing']['billing_phone']['priority'] = 25;
    return $fields;
});
```

In the new **block** checkout this filter does not work. New shops have it by default. Fields are added like this:

```php
add_action('woocommerce_init', function () {
    woocommerce_register_additional_checkout_field([
        'id' => 'pizza/door-code',
        'label' => 'Door code',
        'location' => 'order',
        'type' => 'text',
    ]);
});
```

Look at the page "Checkout" in the editor: a shortcode `[woocommerce_checkout]` or a block. Half of the advice on the internet is about the first one.

## The product page

```php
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
```

In a block theme with the product template from blocks some of these hooks do not run. Then use blocks and patterns.

## Prices

```php
add_filter('woocommerce_get_price_html', function ($html, $product) {
    return $product->get_price() === '' ? 'Ask for the price' : $html;
}, 10, 2);
```

This changes only the text. Change the price for the calculation in `woocommerce_before_calculate_totals`, as in the demo. And count from `get_regular_price()`: the hook can run several times, and a discount from the current price would add up again and again.

## After the order

```php
add_action('woocommerce_order_status_processing', function ($order_id, WC_Order $order) {
    wp_remote_post('https://api.telegram.org/bot' . PIZZA_BOT_TOKEN . '/sendMessage', [
        'timeout' => 5,
        'body' => ['chat_id' => PIZZA_CHAT, 'text' => "Order №{$order->get_order_number()}: {$order->get_total()}"],
    ]);
}, 10, 2);
```

Do not hang it on `woocommerce_thankyou`: this page can be opened twice or not at all.

## Templates

Copy a template from `plugins/woocommerce/templates/cart/cart.php` to `my-theme/woocommerce/cart/cart.php`. After updates look at WooCommerce → Status: it shows outdated copies. If something can be done with a hook, do it with a hook.

Read more: [WooCommerce developer docs](https://developer.woocommerce.com/docs/).

## Code examples

The demo is in `index.html`, `style.css` and `script.js`. It runs a real WordPress in the browser with [php-wasm](https://github.com/seanmorris/php-wasm) and [blog-wordpress-playground](https://github.com/zimindev/blog-wordpress-playground). All snippets from the article as separate files:

- [01-intro.php](examples/01-intro.php)
- [02-where-to-put-it.php](examples/02-where-to-put-it.php)
- [03-checkout-fields.php](examples/03-checkout-fields.php)
- [04-checkout-fields.php](examples/04-checkout-fields.php)
- [05-the-product-page.php](examples/05-the-product-page.php)
- [06-prices.php](examples/06-prices.php)
- [07-after-the-order.php](examples/07-after-the-order.php)

---

Author: [Sasha Zimin](https://zimin.dev) · Blog: [blog.zimin.dev](https://blog.zimin.dev)
