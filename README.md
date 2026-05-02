# JSON Poster for WooCommerce 🚀

[![WordPress Plugin](https://img.shields.io/badge/WordPress-6.0%2B-blue.svg)](https://wordpress.org/plugins/wc-jsonposter/)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-Compatible-purple.svg)](https://woocommerce.com/)
[![License: GPL v2](https://img.shields.io/badge/License-GPL%20v2-lightgrey.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

**JSON Poster for WooCommerce** is a powerful REST API extension that allows you to post products (Simple and Variable) to your WooCommerce store using structured JSON data. It simplifies the product listing process for developers, making it easy to automate inventory management from external sources.

---

## ✨ Features

- ✅ **Simple & Variable Products**: Support for both product types with full variation handling.
- 🤖 **AI Content Generation**: Automatically generate SEO-optimized descriptions using OpenAI (GPT-4/GPT-3.5).
- 🖼️ **Image Sideloading**: Automatically download and attach images to products and variations.
- 🏷️ **Attributes & Taxonomies**: Handle custom attributes, categories, and tags seamlessly.
- 🔒 **Secure Authentication**: Built-in permission checks and optional token-based protection.
- 📜 **Activity Logging**: Track every API request and error in a dedicated admin log table.
- 📦 **Metadata Support**: Ready for Yoast SEO, YITH Brands, and custom specifications.
- 🛠️ **Developer Friendly**: Easily integrate with Python, PHP, C#, Node.js, and more.

---

## 🚀 Getting Started

### Prerequisites

- WordPress 6.0+
- WooCommerce installed and active
- PHP 7.4+

### Installation

1. Clone or download this repository into your `/wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Navigate to **WC-JSONPOSTER** in the admin sidebar.
4. Enable the status and configure your security settings.

---

## 🛠️ Usage

### API Endpoint
`POST [your-site-url]/wp-json/wc-jsonposter/add-variable-products`

### Example Request Body

```json
{
    "product_title": "Awesome Variable Product",
    "product_slug": "awesome-variable-product",
    "sku": "main-sku-123",
    "post_status": "publish",
    "ping_status": "open",
    "short_description": "A short overview of the product.",
    "long_description": "A detailed description including features and benefits.",
    "categories": ["Electronics", "Gadgets", "Smart Home"],
    "create_categories_hierarchy": true,
    "post_in_all_categories": true,
    "yith_brand": "Samsung",
    "tags": ["tech", "new", "limited"],
    "sold_individually": "no",
    "stock_status": "instock",
    "images": [
        {
            "href": "https://example.com/main-image.jpg",
            "alt": "Main Product View"
        },
        {
            "href": "https://example.com/side-view.jpg",
            "alt": "Side View"
        }
    ],
    "specifications": {
        "Material": ["Aluminum", "Glass"],
        "Warranty": ["2 Years"]
    },
    "variations": [
        {
            "sku": "sku-red-large",
            "regular_price": 299,
            "sale_price": 249,
            "sale_start": "2026-06-01",
            "sale_end": "2026-06-15",
            "stock_qty": 10,
            "stock_status": "instock",
            "manage_stock": "yes",
            "weight": "2kg",
            "length": 33,
            "height": 5,
            "width": 6,
            "variation_description": "A specific description for the Red/Large option.",
            "attributes": {
                "Color": ["Red"],
                "Size": ["Large"]
            },
            "image": "https://example.com/red-large.jpg"
        }
    ],
    "shipping": {
        "weight": "5kg",
        "length": 44,
        "height": 12,
        "width": 15
    },
    "canonical_url": "https://mysource.com/product/awesome-variable-product",
    "meta_title": "Buy Awesome Variable Product Online",
    "meta_description": "Check out this amazing variable product with multiple options.",
    "focus_keyword": "Variable Product",
    "attachments": "<h4>User Manual</h4><a href='...'>Download PDF</a>",
    "additional_details": {
        "Dimensions": {"Weight":"22.3 Grams", "Height":"21.6 Centimeter"},
        "Regulatory": {"EU RoHS":"Compliant"}
    },
    "generate_ai_description": true
}
```

### 🤖 AI Content Generation
To use the AI feature:
1. Provide your **OpenAI API Key** in the plugin settings.
2. Send `"generate_ai_description": true` in your JSON payload.
3. The plugin will use the `product_title` and `specifications` to generate a professional description.

### 📜 Activity Logging
Monitor your API health in real-time:
*   Navigate to **WC-JSONPOSTER > Activity Logs**.
*   View the status of the last 20 requests.
*   See detailed error messages if a product fails to post.

---

## 🔒 Security

The plugin follows WordPress standards for REST API authorization. Ensure your requests are authenticated using:
- **Application Passwords** (Recommended for WP 5.6+)
- **Custom Token**: Available in the plugin settings for legacy or specific use cases.

---

## 📜 Changelog

### 1.2.0 (May 2026)
- **Security**: Added standard WordPress REST API permission checks (`current_user_can`).
- **CRUD Integration**: Switched to WooCommerce CRUD API for product variations.
- **AI Content**: Integrated OpenAI GPT-4/3.5 for automatic product descriptions.
- **Logging**: Added custom DB table for tracking API activity and errors.
- **Cleanup**: Added `uninstall.php` for complete data removal on plugin deletion.
- **Optimization**: Scoped admin CSS enqueuing to specific plugin pages.
- **Standardization**: Updated code to support PHP 8.2+.

### 1.1.0 (July 2025)
- **Variable Products**: Added full support for WooCommerce variable products and attributes.
- **Image Sideloading**: Implemented automatic image downloading and attachment handling.
- **Security**: Introduced custom token-based authentication option.

### 1.0.0 (June 19, 2025)
- **Initial Release**: Basic simple product posting via JSON REST API.

---

## 🤝 Contributing

Contributions are welcome! If you have suggestions, feature requests, or bug reports, please open an issue or submit a pull request.

---

## 📜 License

This project is licensed under the GPLv2 or later. See the [LICENSE.txt](LICENSE.txt) file for details.

---

Developed with ❤️ by [Janib Soomro](https://github.com/soomrojb)
