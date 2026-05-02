=== JSON POSTER FOR WOOCOMMERCE ===
Contributors: soomrojb
Donate link: https://profiles.wordpress.org/soomrojb/
Tags: product posting, woocommerce, php posting, simple products, variable products
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 8.2
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Posting products at WooCommerce has never been that easy before!

== Description ==

<h4>Simplify and Supercharge Your Product Listings!</h4>

Are you a developer looking for a seamless solution to streamline the process of posting products on WooCommerce? Look no further! We 'Ormoos.com' presents 'WC-JSONPOSTER', an innovative WordPress plugin designed to revolutionize the way you create and manage simple and variable products effortlessly.

With WC-JSONPOSTER, you can bid farewell to the tedious task of manually configuring product details and mapping complex data structures. Our plugin acts as a comprehensive wrapper around the renowned WooCommerce plugin, empowering developers of all levels to unleash their creativity and efficiently showcase their products to the world.

<h4>Why choose WC-JSONPOSTER?</h4>

Effortless Product Creation: Say goodbye to time-consuming manual product setup. Our plugin simplifies the process, enabling you to effortlessly post simple and variable products in just a few steps. By following basic instructions and mapping the JSON object correctly, you'll have your products up and running in no time.

Seamless WooCommerce Integration: WC-JSONPOSTER is built as an extension to WooCommerce, seamlessly integrating with its powerful features and functionalities. Leverage the full potential of WooCommerce while enjoying the added convenience and ease-of-use provided by our plugin.

Developer-Friendly Interface: We understand the importance of efficiency and flexibility for developers. WC-JSONPOSTER boasts a user-friendly interface, designed specifically with developers in mind. Our plugin empowers you to focus on your creativity and coding expertise while effortlessly managing product listings.

Streamlined Variable Product Management: Easily handle variable products with our plugin's intuitive and intelligent design. Map attributes, set pricing options, and manage variations effortlessly. Say goodbye to confusion and hello to an organized and efficient product listing process.

Unleash Your Potential: WC-JSONPOSTER unlocks a world of possibilities, allowing you to bring your product ideas to life in a fraction of the time. Maximize your productivity and take advantage of advanced features, such as image management, stock tracking, and more, to create attractive and compelling product listings.

So why wait? Experience the power of WC-JSONPOSTER for WooCommerce today and transform the way you post products on your WooCommerce store.

Also, feel free to contact us directly for any changes and suggestions, I'd love to see how to utilize out plugins!

Note: WC-JSONPOSTER requires an existing installation of WooCommerce to function seamlessly.

<h4>Supported Languages</h4>
* Python
* PHP
* C#/C
* ASP
* R

<h4>Missing Features</h4>
* Updating varition details afterward

== Installation ==

<h4>Setup</h4>

1. Upload `WC-JSONPOSTER` to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Permission of .htacces must 644
4. Enable this plugin on option page

<h4>Usage</h4>

1. Locate 'WC-JSONPOSTER' from menu
2. Check 'Status' checkbox to enable/disable the functionality
3. Check 'Password protected checkbox' if you'd like to make it secure
4. Copy 'Token & API Path'
5. Use 'PHP Curl', 'Postman', 'Visual Studio REST Client extension' or other tools of your choice
6. Paste/Add 'Token & API Path' in following JSON Object and send a post request
7. Comment irrelevant elements from the JSON

POST http://wordpress.local/index.php/wp-json/WC-JSONPOSTER/add-variable-products
content-type: application/json
token: 9d69352823a3dd72e9ff414dbc1f5001

{
    "author": "1",
    "product_title": "Product title",
    "product_slug": "product_slug",
    "post_status": "publish",
    "ping_status": "open",
    "long_description": "This is long_description",
    "short_description": "This is short_description",
    "canonical_url": "http://demo.canonical.com",
    "source_url": "http://product.fetching.source.com",
    "meta_title": "This is meta title",
    "meta_description": "This is meta_description",
    "focus_keyword": "First focus keyword",
    "sku": "simple_product_unique_sku",
    "regular_price": 200,
    "price": 200,
    "sale_price": 180,
    "purchase_note": "This is purchase_note",
    "sold_individually": "no",
    "yith_brand": "3M",
    "stock_status": "instock",
    "tags": ["tag #1","tag2 #2"],
    "image_type": "same|random",
    "cookies": "empty|cookies",
    "images": [
        {
            "href": "https://multimedia.3m.com/mws/media/1599039P/3m-speedglas-heavy-duty-welding-helmet-g5-01-without-welding-filter.jpg",
            "alt": "image alt",
            "title": "image title",
            "caption": "image caption",
            "description": "image description"
        },
        {
            "href": "https://multimedia.3m.com/mws/media/1920696P/3m-speedglas-heavy-duty-welding-helmet-g5-01-46-0099-35.jpg",
            "alt": "image alt",
            "title": "image title",
            "caption": "image caption",
            "description": "image description"
        }
    ],
    "categories": ["Clamps", "Sleeves and Ferrules", "Teaser"],
    "post_in_all_categories": true,
    "specifications": {
        "Battery Life": ["6 Hour"],
        "Battery Type": ["Economy Battery"],
        "Brand": ["Versaflo™"],
        "Specifications Met": ["NIOSH Approved"]
    },
    "variations": [
        {
            "attributes": {
                "Size": ["6 feet"],
                "Color": ["Red"]
            },
            "sku": "variation_1_unique_sku",
            "regular_price": 200,
            "sale_price": 180,
            "sale_start": "2022-08-20",
            "sale_end": "2022-08-23",
            "stock_qty": 10,
            "stock_status": "instock|outofstockonbackorder",
            "image": "imagehref",
            "back_order": "no",
            "manage_stock": "no",
            "weight": "2kg",
            "length": 33,
            "height": 5,
            "width": 6,
            "variation_description": "variation_1_sku description"
        },
        {
            "attributes": {
                "Size": ["9 feet"],
                "Color": ["Green"]
            },
            "sku": "variation_2_unique_sku",
            "ean": "i.e.182350538768",
            "regular_price": 400,
            "sale_price": 380,
            "sale_start": "",
            "sale_end": "2022-08-25",            
            "back_order": "no",
            "stock_qty": 15,
            "image": "imagehref",
            "stock_status": "instock|outofstockonbackorder",
            "manage_stock": "no",
            "weight": "1kg",
            "length": 22,
            "height": 2,
            "width": 5,
            "variation_description": "variation_2_sku description"
        }
    ],
    "shipping": {
        "weight": "5kg",
        "length": 44,
        "height": 12,
        "width": 15
    },
    "attachments": "<p>Document attachment tab - Woomart theme specific</p><p>Ignore if other theme</p>",
    "additional_details": {
        "Dimensions": {"Weight":"22.3 Grams", "Height":"21.6 Centimeter"},
        "Regulatory": {"EU RoHS":"Demo Product"},
    }
}

== Screenshots ==

1. Enabling & Disabling
2. Setting Password

== Changelog ==

= 1.2.0 =
* Security: Implemented standard WP REST API permission callbacks.
* CRUD: Switched variations to use WooCommerce CRUD API.
* AI: Added OpenAI-powered product description generation.
* Logging: Added activity logging table and dashboard.
* Cleanup: Added uninstall.php for proper data cleanup.
* PHP: Updated requirements to PHP 8.2+.

= 1.1.0 =
* Added support for Variable Products and Attributes.
* Added Image Sideloading functionality.
* Added custom Token authentication.

= 1.0.0 =
* First release (June 19, 2025)

== Frequently Asked Questions ==

= What happen if a product is previously posted? =
In such case, certaion sections of 'simple product' will get updated and 'variable product' will be ignored.

= Can I post variable product using some newly introduced language? =
Yes, as long as your following the JSON format, you should have freedom to use any language of your choice.

= I am receiving 500 error =
* check your JSON object, make sure you have followed in test json from instructions
* make sure you are using a unique SKU in simple product
* for variable products, make sure individual variation has unique SKU or remove that field instead
