<?php
/**
 * Plugin Name: Product Forwarder for WooCommerce
 * Description: Sends newly published WooCommerce products to an external website.
 * Version: 1.0.0
 * Author: Codex
 * Requires Plugins: woocommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

final class WPF_Product_Forwarder
{
    private const OPTION_ENDPOINT = 'wpf_endpoint_url';
    private const OPTION_API_KEY = 'wpf_api_key';

    public static function init(): void
    {
        add_action('admin_menu', [self::class, 'register_settings_page']);
        add_action('admin_init', [self::class, 'register_settings']);

        add_action('transition_post_status', [self::class, 'send_on_first_publish'], 10, 3);
    }

    public static function register_settings_page(): void
    {
        add_options_page(
            'Product Forwarder',
            'Product Forwarder',
            'manage_options',
            'wpf-product-forwarder',
            [self::class, 'render_settings_page']
        );
    }

    public static function register_settings(): void
    {
        register_setting('wpf_settings_group', self::OPTION_ENDPOINT, [
            'sanitize_callback' => 'esc_url_raw',
            'type' => 'string',
        ]);

        register_setting('wpf_settings_group', self::OPTION_API_KEY, [
            'sanitize_callback' => 'sanitize_text_field',
            'type' => 'string',
        ]);

        add_settings_section(
            'wpf_main_section',
            'Forwarding Settings',
            static function (): void {
                echo '<p>Configure where new products are sent.</p>';
            },
            'wpf-product-forwarder'
        );

        add_settings_field(
            self::OPTION_ENDPOINT,
            'Destination URL',
            [self::class, 'render_endpoint_field'],
            'wpf-product-forwarder',
            'wpf_main_section'
        );

        add_settings_field(
            self::OPTION_API_KEY,
            'API Key (optional)',
            [self::class, 'render_api_key_field'],
            'wpf-product-forwarder',
            'wpf_main_section'
        );
    }

    public static function render_endpoint_field(): void
    {
        $value = get_option(self::OPTION_ENDPOINT, '');
        echo '<input type="url" name="' . esc_attr(self::OPTION_ENDPOINT) . '" value="' . esc_attr($value) . '" class="regular-text" placeholder="https://example.com/webhook" required />';
    }

    public static function render_api_key_field(): void
    {
        $value = get_option(self::OPTION_API_KEY, '');
        echo '<input type="text" name="' . esc_attr(self::OPTION_API_KEY) . '" value="' . esc_attr($value) . '" class="regular-text" autocomplete="off" />';
    }

    public static function render_settings_page(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        echo '<div class="wrap">';
        echo '<h1>Product Forwarder</h1>';
        echo '<form method="post" action="options.php">';
        settings_fields('wpf_settings_group');
        do_settings_sections('wpf-product-forwarder');
        submit_button('Save Settings');
        echo '</form>';
        echo '</div>';
    }

    public static function send_on_first_publish(string $new_status, string $old_status, \WP_Post $post): void
    {
        if ('product' !== $post->post_type) {
            return;
        }

        if ('publish' !== $new_status || 'publish' === $old_status) {
            return;
        }

        $endpoint = get_option(self::OPTION_ENDPOINT, '');
        if (empty($endpoint)) {
            return;
        }

        if (!function_exists('wc_get_product')) {
            return;
        }

        $product = wc_get_product($post->ID);
        if (!$product) {
            return;
        }

        $payload = [
            'id' => $product->get_id(),
            'name' => $product->get_name(),
            'slug' => $product->get_slug(),
            'sku' => $product->get_sku(),
            'price' => $product->get_price(),
            'regular_price' => $product->get_regular_price(),
            'sale_price' => $product->get_sale_price(),
            'stock_status' => $product->get_stock_status(),
            'permalink' => $product->get_permalink(),
            'description' => $product->get_description(),
            'short_description' => $product->get_short_description(),
            'created_at' => $product->get_date_created() ? $product->get_date_created()->date('c') : null,
            'categories' => wp_get_post_terms($product->get_id(), 'product_cat', ['fields' => 'names']),
            'tags' => wp_get_post_terms($product->get_id(), 'product_tag', ['fields' => 'names']),
        ];

        $headers = [
            'Content-Type' => 'application/json',
        ];

        $api_key = get_option(self::OPTION_API_KEY, '');
        if (!empty($api_key)) {
            $headers['X-API-Key'] = $api_key;
        }

        $response = wp_remote_post($endpoint, [
            'method' => 'POST',
            'headers' => $headers,
            'body' => wp_json_encode($payload),
            'timeout' => 20,
        ]);

        if (is_wp_error($response)) {
            error_log('WPF Product Forwarder error: ' . $response->get_error_message());
            return;
        }

        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code < 200 || $status_code >= 300) {
            error_log('WPF Product Forwarder unexpected status code: ' . $status_code);
        }
    }
}

WPF_Product_Forwarder::init();
