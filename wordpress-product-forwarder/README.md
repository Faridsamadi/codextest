# Product Forwarder for WooCommerce

This plugin sends **newly published WooCommerce products** to another website using a JSON POST request.

## Features
- Triggers when a product is published for the first time.
- Sends product data (name, prices, SKU, stock status, permalink, descriptions, categories, tags).
- Optional API key header (`X-API-Key`).
- Simple settings page under **Settings → Product Forwarder**.

## Installation
1. Copy the `wordpress-product-forwarder` folder into your WordPress `wp-content/plugins/` directory.
2. Activate **Product Forwarder for WooCommerce** in **Plugins**.
3. Go to **Settings → Product Forwarder**.
4. Enter your destination webhook URL and (optionally) an API key.
5. Save settings.

## Expected payload example

```json
{
  "id": 123,
  "name": "My Product",
  "slug": "my-product",
  "sku": "SKU-123",
  "price": "19.99",
  "regular_price": "29.99",
  "sale_price": "19.99",
  "stock_status": "instock",
  "permalink": "https://shop.example.com/product/my-product/",
  "description": "Long description",
  "short_description": "Short description",
  "created_at": "2026-02-11T08:00:00+00:00",
  "categories": ["Category A"],
  "tags": ["Tag 1", "Tag 2"]
}
```

## Notes
- Requires WooCommerce to be installed and active.
- Errors are logged via `error_log`.
