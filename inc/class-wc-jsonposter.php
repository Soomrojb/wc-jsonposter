<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCJsonPoster_REST {

    protected $plugname;
    protected $plugversion;
    private $attachIds = array();

    public function __construct() {
        $this->plugversion = '1.0.0';
        if (defined('WCJSONPOSTER_VERSION')) {
            $this->plugversion = WCJSONPOSTER_VERSION;
        }

        $this->plugname = WCJSONPOSTER_NAME;
    }

    /**
     * Check if the user has permission to add/edit products
     */
    public function check_permission(WP_REST_Request $request) {
        return current_user_can('edit_products');
    }

    /** Double check if global meta exists */
    public function get_post_id_from_meta( $meta_key, $meta_value, $post_type = 'attachment' ) {
        global $wpdb;
    
        $post_id = $wpdb->get_var( $wpdb->prepare("
            SELECT pm.post_id
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
            WHERE pm.meta_key = %s
              AND pm.meta_value = %s
              AND p.post_type = %s
            LIMIT 1
        ", $meta_key, $meta_value, $post_type) );
    
        return is_numeric($post_id) ? (int) $post_id : false;
    }

    /** Register taxonomy & make it available inside attributes section */
    public function register_taxonomy($attrname,$taxonomy)
    {
        wc_create_attribute(array(
            'name'         => ucfirst($attrname),
            'slug'         => wc_sanitize_taxonomy_name($attrname),
            'type'         => 'select',
            'order_by'     => 'menu_order',
            'has_archives' => false,
        ));

        register_taxonomy(
            $taxonomy,
            'product_variation',
            array(
                'hierarchical' => false,
                'label' => ucfirst($attrname),
                'query_var' => true,
                'rewrite' => array('slug' => sanitize_title($attrname)),
            )
        );
    }

    /**
     * Store images
     * @product_id = int
     * @imgesobj = dictionary inside list
     * @reqtype = string
     */
    public function save_images($product_id, $imagesobj, $reqtype, $imgtype='same', $cookies=null)
    {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $first_image = true;
        $returned_ids = [];
        $is_variation = ($reqtype === 'variation');
        $parent_id = $is_variation ? wp_get_post_parent_id($product_id) : $product_id;

        foreach ($imagesobj as $imageobj) {
            $imageurl = $imageobj['href'];
            if (empty($imageurl)) continue;

            // Check if already exists
            $attach_id = $this->get_post_id_from_meta('_ref_image_href', $imageurl, 'attachment');

            if (!is_int($attach_id)) {

                // -------------------------
                // Filename (extension may be missing)
                // -------------------------
                $file_parts = pathinfo($imageurl);
                $imageextn  = $file_parts['extension'] ?? '';
                $basename   = sanitize_file_name($file_parts['filename'] ?? 'image');
                $uniq       = date('dmY') . (int) microtime(true);

                $filename = $product_id . '--' . $basename;
                if (!empty($imgtype) && $imgtype !== 'same') {
                    $filename = $product_id . '--' . $uniq;
                }

                if (!empty($imageextn)) {
                    $filename .= '.' . $imageextn;
                }

                $upload_dir  = wp_upload_dir();
                $upload_file = $upload_dir['path'] . '/' . $filename;

                // -------------------------
                // Download via curl (browser-like)
                // -------------------------
                $fp = fopen($upload_file, 'w+');
                $ch = curl_init();
                curl_setopt_array($ch, [
                    CURLOPT_URL            => $imageurl,
                    CURLOPT_FILE           => $fp,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 30,
                    CURLOPT_USERAGENT      => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36',
                ]);

                if (!empty($cookies)) {
                    curl_setopt($ch, CURLOPT_COOKIE, $cookies);
                }

                curl_exec($ch);
                $curl_error = curl_error($ch);
                curl_close($ch);
                fclose($fp);

                if (!empty($curl_error) || !file_exists($upload_file) || filesize($upload_file) < 100) {
                    update_post_meta($product_id, '_external_product_image', esc_url_raw($imageurl));
                    continue;
                }

                // -------------------------
                // FINAL & CRITICAL FIX:
                // Detect real MIME from file itself
                // -------------------------

                // $real_mime = mime_content_type($upload_file);

                // fail safe
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $real_mime = finfo_file($finfo, $upload_file);
                finfo_close($finfo);

                $allowed_mimes = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                    'image/gif'  => 'gif',
                    'image/avif' => 'avif',
                ];

                if (empty($real_mime) || !isset($allowed_mimes[$real_mime])) {
                    unlink($upload_file);
                    continue;
                }

                $real_ext = $allowed_mimes[$real_mime];

                // Ensure filename extension matches actual file
                if (pathinfo($upload_file, PATHINFO_EXTENSION) !== $real_ext) {
                    $new_upload_file = $upload_file . '.' . $real_ext;
                    rename($upload_file, $new_upload_file);
                    $upload_file = $new_upload_file;
                    $filename    = basename($upload_file);
                }

                // -------------------------
                // WordPress validation (final gatekeeper)
                // -------------------------
                $wp_filetype = wp_check_filetype_and_ext($upload_file, $filename);
                if (!$wp_filetype['type']) {
                    unlink($upload_file);
                    continue;
                }
  
                // -------------------------
                // Insert attachment
                // -------------------------
                $attachment = [
                    'post_mime_type' => $wp_filetype['type'],
                    'post_title'     => $imageobj['title'] ?? '',
                    'post_excerpt'   => $imageobj['caption'] ?? '',
                    'post_content'   => $imageobj['description'] ?? '',
                    'post_status'    => 'inherit',
                ];

                $attach_id = wp_insert_attachment($attachment, $upload_file, $parent_id);
                if (!$attach_id) {
                    unlink($upload_file);
                    continue;
                }

                wp_update_attachment_metadata(
                    $attach_id,
                    wp_generate_attachment_metadata($attach_id, $upload_file)
                );

                // Save alt text
                if (!empty($imageobj['alt'])) {
                    update_post_meta($attach_id, '_wp_attachment_image_alt', $imageobj['alt']);
                }

                // Keep reference
                update_post_meta($attach_id, '_ref_image_href', $imageurl);
            }

            // -------------------------
            // Assign featured / gallery (products only)
            // -------------------------
            if (!$is_variation) {
                $target_id = $parent_id; // Always use parent for attachments/meta
                if ($first_image) {
                    update_post_meta($target_id, '_thumbnail_id', $attach_id);
                    $first_image = false;
                } else {
                    $gallery = array_filter(explode(',', get_post_meta($target_id, '_product_image_gallery', true)));
                    if (!in_array($attach_id, $gallery)) {
                        $gallery[] = $attach_id;
                        update_post_meta($target_id, '_product_image_gallery', implode(',', $gallery));
                    }
                }
            }

            $this->attachIds[] = $attach_id;
            $returned_ids[] = $attach_id;
        }

        // For variations, return **only the first image ID** so you can use set_image_id()
        if ($reqtype === 'variation') {
            return $returned_ids[0] ?? null;
        }
        
        return $returned_ids;
    }

    /**
     * Log activity to custom table
     */
    public function add_log($status, $sku, $message, $request_data = '') {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wc_jsonposter_logs';

        $wpdb->insert(
            $table_name,
            array(
                'time' => current_time('mysql'),
                'status' => $status,
                'sku' => $sku,
                'message' => $message,
                'request_data' => is_array($request_data) ? json_encode($request_data) : $request_data,
            )
        );
    }

    /**
     * Generate content via OpenAI
     */
    public function generate_ai_content($title, $specs = []) {
        $api_key = get_option('WPJSONPoster_OpenAI_Key');
        $model = get_option('WPJSONPoster_AI_Model', 'gpt-3.5-turbo');
        $prompt_template = get_option('WPJSONPoster_AI_Prompt');

        if (empty($api_key)) {
            return false;
        }

        $specs_text = '';
        if (is_array($specs)) {
            foreach ($specs as $key => $values) {
                $specs_text .= $key . ': ' . (is_array($values) ? implode(', ', $values) : $values) . "\n";
            }
        }

        $prompt = str_replace(['{title}', '{specs}'], [$title, $specs_text], $prompt_template);

        $response = wp_remote_post('https://api.openai.com/v1/chat/completions', array(
            'timeout' => 30,
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
            ),
            'body' => json_encode(array(
                'model' => $model,
                'messages' => array(
                    array('role' => 'user', 'content' => $prompt)
                ),
                'temperature' => 0.7,
            )),
        ));

        if (is_wp_error($response)) {
            return false;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        return $body['choices'][0]['message']['content'] ?? false;
    }

    public function add_variable_products( WP_REST_Request $request)
    {
        $data = $request->get_params();
        $headers = json_encode($request->get_headers());
        $auth_header = $request->get_header('token');
        $error = array( 'status'=> true, 'message'=> '' );

        /**
         * Ensure security
        */
        if (get_option('WPJSONPosterPasswordProtected')=='on') {
            $WPJSONPosterPassword_Token = md5(get_option('WPJSONPosterPassword'));
            if ($auth_header != $WPJSONPosterPassword_Token) {
                $error['status'] = false;
                $error['message'] = 'Unauthorized access!';
            }
        }

        /**
         * Checking if WooCommerce Plugin is installed
         */
        if (!function_exists('wc_get_product')) {
            $error['status'] = false;
            $error['message'] = 'Install WooCommerce plugin first!';
        }

        /**
         * Make sure we proceed only when settings are favorable
         */
        if ($error['status'] == false) {
            $response = new WP_REST_Response( $error );
            $response->set_status(400);
            return $response;
            exit();
        }

        $categoryIds = array();
        $attributes = array();
        $updated_varitions = array();
        $brandid = 0;
        $image_type = "same";

        /** keep images with random name of same name (+product_id) */
        $image_type_options = array("random","same");
        if (isset($data["image_type"]) && in_array($data["image_type"], $image_type_options))
        {
            $image_type = $data["image_type"];
        }

        $long_description = "";
        if (isset($data["long_description"]))
        {
            $long_description = $data["long_description"];
        }

        $short_description = "";
        if (isset($data["short_description"]))
        {
            $short_description = $data["short_description"];
        }

        // AI Description Generation
        if (isset($data['generate_ai_description']) && $data['generate_ai_description'] == true) {
            $ai_content = $this->generate_ai_content($data['product_title'], $data['specifications'] ?? []);
            if ($ai_content) {
                $long_description = $ai_content;
            }
        }

        $cookies = $data['cookies'] ?? null;

        $postname = $data['product_title'];
        $author = empty( $data['author'] ) ? '1' : $data['author'];
        $post_status = empty( $data['post_status'] ) ? 'publish' : $data['post_status'];
        $ping_status = empty( $data['ping_status'] ) ? 'open' : $data['ping_status'];
        $product_slug = $data['product_slug'];

        /** Search product by slug/post_name */
        $post_exists = get_page_by_path( $product_slug, OBJECT, 'product' );
        if (empty($post_exists))
        {
            /** Post new product */
            $post_data = array(
                "post_author"       =>  $author,
                "post_name"         =>  $product_slug,
                "post_title"        =>  $postname,
                "post_content"      =>  $long_description,
                "post_excerpt"      =>  $short_description,
                "post_status"       =>  $post_status,
                "ping_status"       =>  $ping_status,
                "post_type"         =>  "product"
            );

            /** Creating the product (post data) */
            $product_id = wp_insert_post( $post_data );

            /** Add/Update categories */
            if (is_array($data['categories']) && !empty($data['categories']))
            {
                include_once( ABSPATH . "/wp-admin/includes/taxonomy.php" );

                // show product in all categories
                $category_flag = true;
                if ( isset($data['post_in_all_categories']) )
                {
                    if ($data['post_in_all_categories'] == false)
                    {
                        // post in last category only
                        $category_flag = false;
                    }
                }

                // create hierarchy in categories
                $category_hierarchy = true;
                if ( isset($data['create_categories_hierarchy']) )
                {
                    if ($data['create_categories_hierarchy'] == false)
                    {
                        $category_hierarchy = false;
                    }
                }

                $categoryIds = array();
                $lastcatid = null;
                $cattaxonomy = "product_cat";
                foreach ($data['categories'] as $category) {

                    if ($category_hierarchy == true) {
                        $catgid = term_exists($category, $cattaxonomy, $lastcatid);
                    } else {
                        $catgid = term_exists($category, $cattaxonomy, "");
                    }

                    if ($catgid) {
                        // category already exists
                        array_push( $categoryIds, $catgid['term_id'] );
                        $lastcatid = $catgid['term_id'];
                    } else {
                        // make a new category
                        $catgarray = array(
                            "taxonomy" => $cattaxonomy,
                            "cat_name" => $category,
                            "category_description" => sanitize_title($category),
                            "category_parent" => null
                        );
                        // add with parent if true
                        if ($category_hierarchy == true) {
                            $catgarray['category_parent'] = $lastcatid;
                        }
                        $catgid = wp_insert_category($catgarray);
                        $lastcatid = $catgid;
                        array_push( $categoryIds, $catgid['term_id'] );
                    }
                    wp_set_object_terms( $product_id, intval($lastcatid), $cattaxonomy, $category_flag );
                }
            }

            /** Add tags */
            if (isset($data['tags']) && !empty($data['tags']))
            {
                $tags = $data['tags'];
                wp_set_object_terms( $product_id, $tags, 'product_tag', true );
            }

            /** Static specifications */
            if (is_array($data['specifications']) && !empty($data['specifications'])) {
                $position = 0;
                foreach ($data['specifications'] as $attrname => $attrvalues) {
                    $taxonomy = 'pa_' . wc_sanitize_taxonomy_name($attrname);
                    
                    if (!taxonomy_exists($taxonomy)) {
                        $this->register_taxonomy($attrname, $taxonomy);
                    }

                    foreach ($attrvalues as $option) {
                        if (!term_exists($option, $taxonomy)) {
                            wp_insert_term($option, $taxonomy);
                        }

                        $term = get_term_by('name', $option, $taxonomy);
                        wp_set_object_terms($product_id, $option, $taxonomy, true);

                        // $term_id or $term->slug can be used later if needed
                    }

                    $attributes[$taxonomy] = array(
                        'name'         => $taxonomy,
                        'value'        => "",
                        'is_visible'   => 1,
                        'is_variation' => 0,
                        'is_taxonomy'  => 1,
                        'position'     => $position
                    );
                    $position++;
                }
            }

            /** Document attachment Tab [Woodmart theme] */
            if (isset($data['attachments']) && !empty($data['attachments']))
            {
                $status = get_post_meta($product_id, '_woodmart_product_custom_tab_title' );
                if (empty($status))
                {
                    add_post_meta( $product_id, "_woodmart_product_custom_tab_title", "Document Attachments" );
                } else {
                    update_post_meta( $product_id, "_woodmart_product_custom_tab_title", "Document Attachments" );
                }

                $status = get_post_meta($product_id, '_woodmart_product_custom_tab_content' );
                if (empty($status))
                {
                    add_post_meta( $product_id, "_woodmart_product_custom_tab_content", $data['attachments'] );
                } else {
                    update_post_meta( $product_id, "_woodmart_product_custom_tab_content", $data['attachments'] );
                }
            }

            /** Additional Details Tab [Woodmart theme] */
            if (isset($data['additional_details']) && !empty($data['additional_details']))
            {
                $status = get_post_meta($product_id, '_woodmart_product_custom_tab_title_2' );
                if (empty($status))
                {
                    add_post_meta( $product_id, "_woodmart_product_custom_tab_title_2", "Additional Details" );
                } else {
                    update_post_meta( $product_id, '_woodmart_product_custom_tab_title_2', 'Additional Details' );
                }

                $status = get_post_meta($product_id, '_woodmart_product_custom_tab_content_2' );
                if (empty($status))
                {
                    add_post_meta( $product_id, "_woodmart_product_custom_tab_content_2", $data['additional_details'] );
                } else {
                    update_post_meta( $product_id, '_woodmart_product_custom_tab_content_2', $data['additional_details'] );
                }
            }
            
            /** Consider 'simple product' if variations not set or empty */
            if ( !isset($data['variations']) || (is_array($data['variations']) && empty($data['variations'])) )
            {
                /** Add simple product with basic details */
                $modifiers = array("sku","price","sale_price","regular_price","purchase_note","sold_individually","stock_status");
                foreach ($modifiers as $modifier)
                {
                    if (isset($data[$modifier]) && !empty($data[$modifier]))
                    {
                        $status = get_post_meta($product_id, '_'.$modifier );
                        if (empty($status))
                        {
                            add_post_meta( $product_id, '_'.$modifier, $data[$modifier] );
                        } else {
                            update_post_meta( $product_id, '_'.$modifier, $data[$modifier] );
                        }
                    }
                }

            } else {
                /** Add variation along with attributes and price */
                wp_set_object_terms($product_id, 'variable', 'product_type');
                $product = wc_get_product($product_id);
                $variation_post_schema = array(
                    'post_title'  => $product->get_name(),
                    'post_name'   => 'product-'.$product_id.'-variation',
                    'post_status' => 'publish',
                    'post_parent' => $product_id,
                    'post_type'   => 'product_variation',
                    'guid'        => $product->get_permalink()
                );

                /** Add static details */
                $modifiers = array("sku","manage_stock","sold_individually","stock_status");
                foreach ($modifiers as $modifier)
                {
                    if (isset($data[$modifier]) && !empty($data[$modifier]))
                    {
                        $status = get_post_meta($product_id, '_'.$modifier );
                        if (empty($status))
                        {
                            add_post_meta( $product_id, '_'.$modifier, $data[$modifier] );
                        } else {
                            update_post_meta( $product_id, '_'.$modifier, $data[$modifier] );                    
                        }
                    }
                }

                foreach ($data['variations'] as $variation) {
                    // Insert variation post
                    $variation_post = $variation_post_schema;
                    $variation_id   = wp_insert_post($variation_post);
                    $variation_obj  = new WC_Product_Variation($variation_id);

                    $position = 0;

                    foreach ($variation['attributes'] as $attrname => $attrvalues) {
                        $taxonomy = 'pa_' . wc_sanitize_taxonomy_name($attrname);

                        // Register taxonomy if missing
                        if (!taxonomy_exists($taxonomy)) {
                            $this->register_taxonomy($attrname, $taxonomy);
                        }

                        foreach ($attrvalues as $option) {
                            // Insert term if missing
                            if (!term_exists($option, $taxonomy)) {
                                wp_insert_term($option, $taxonomy);
                            }

                            // Assign term to parent product
                            wp_set_object_terms($product_id, $option, $taxonomy, true);

                            // Assign variation-specific attribute
                            $term = get_term_by('name', $option, $taxonomy);
                            if ($term) {
                                update_post_meta($variation_id, 'attribute_' . $taxonomy, $term->slug);
                            }
                        }

                        // Add to product attributes array
                        $attributes[$taxonomy] = [
                            'name'         => $taxonomy,
                            'value'        => "",      // leave blank for taxonomy-based variations
                            'is_visible'   => 1,
                            'is_variation' => 1,
                            'is_taxonomy'  => 1,
                            'position'     => $position,
                        ];
                        $position++;
                    }

                    // Set variation properties
                    $variation_obj->set_status('publish');

                    $fields = [
                        'sku', 'price', 'sale_price', 'sale_start', 'sale_end', 
                        'regular_price', 'weight', 'length', 'height', 'width', 'variation_description'
                    ];

                    foreach ($fields as $field) {
                        if (!empty($variation[$field])) {
                            $setter = 'set_' . $field;
                            if (method_exists($variation_obj, $setter)) {
                                $variation_obj->$setter($variation[$field]);
                            }
                        }
                    }

                    // Handle stock
                    if (isset($variation['manage_stock'])) {
                        $manage_stock = in_array($variation['manage_stock'], ['yes','no']) ? $variation['manage_stock'] : 'no';
                        $variation_obj->set_manage_stock($manage_stock);
                    }

                    if (!empty($variation['stock_qty'])) {
                        $variation_obj->set_stock_quantity($variation['stock_qty']);
                    }

                    if (!empty($variation['stock_status'])) {
                        $variation_obj->set_stock_status($variation['stock_status']);
                    }

                    // Handle backorders
                    if (!empty($variation['back_order'])) {
                        $back_order = in_array($variation['back_order'], ['yes','no']) ? $variation['back_order'] : 'no';
                        $variation_obj->set_backorders($back_order);
                        if ($back_order === 'yes') $variation_obj->set_stock_quantity('');
                    }

                    // GTIN / UPC / EAN
                    if (!empty($variation['ean'])) {
                        $variation_obj->update_meta_data('_global_unique_id', $variation['ean']);

                    }

                    if (!empty($variation['image'])) {
                        $image_obj = [
                            'href' => $variation['image']
                        ];
                        $images_array = [$image_obj];
                        $thumb_id = $this->save_images($variation_id, $images_array, 'variation', $image_type, $cookies);
                        if (!empty($thumb_id)) {
                            $variation_obj->set_image_id($thumb_id);
                        }
                    }

                    $variation_obj->save();
                }

            }

            /** Update variable and non-variable specifications at once */
            if (is_array($attributes) && !empty($attributes)) {
                update_post_meta( $product_id, '_product_attributes', $attributes );
            }

            /** Update shipping details */
            if (isset($data['shipping']) && is_array($data['shipping']) && !empty($data['shipping']) )
            {
                $shipping_dict = $data['shipping'];
                if (isset($shipping_dict['weight']) && !empty($shipping_dict['weight']))
                {
                    add_post_meta( $product_id, "_weight", $shipping_dict['weight'] );
                }

                if (isset($shipping_dict['length']) && !empty($shipping_dict['length']))
                {
                    add_post_meta( $product_id, "_length", $shipping_dict['length'] );
                }

                if (isset($shipping_dict['height']) && !empty($shipping_dict['height']))
                {
                    add_post_meta( $product_id, "_height", $shipping_dict['height'] );
                }

                if (isset($shipping_dict['width']) && !empty($shipping_dict['width']))
                {
                    add_post_meta( $product_id, "_width", $shipping_dict['width'] );
                }
            }

            /** Add yoast canonical url */
            if (isset($data['canonical_url']) && !empty($data['canonical_url']))
            {
                $status = get_post_meta($product_id, '_yoast_wpseo_canonical' );
                if (empty($status))
                {
                    add_post_meta( $product_id, "_yoast_wpseo_canonical", $data['canonical_url'] );
                }
            }

            /** Add yoast meta title */
            if (isset($data['meta_title']) && !empty($data['meta_title']))
            {
                $status = get_post_meta($product_id, '_yoast_wpseo_title' );
                if (empty($status))
                {
                    add_post_meta( $product_id, "_yoast_wpseo_title", $data['meta_title'] );
                }
            }

            /** Add yoast meta description */
            if (isset($data['meta_description']) && !empty($data['meta_description']))
            {
                $status = get_post_meta($product_id, '_yoast_wpseo_metadesc' );
                if (empty($status))
                {
                    add_post_meta( $product_id, "_yoast_wpseo_metadesc", $data['meta_description'] );
                }
            }

            /** Add yoast focus keywords */
            if (isset($data['focus_keyword']) && !empty($data['focus_keyword']))
            {
                $status = get_post_meta($product_id, '_yoast_wpseo_focuskw' );
                if (empty($status))
                {
                    add_post_meta( $product_id, "_yoast_wpseo_focuskw", $data['focus_keyword'] );
                }
            }

            /** Add yith brand */
            if (isset($data['yith_brand']) && !empty($data['yith_brand']))
            {
                $brandid = term_exists($data['yith_brand'], "yith_product_brand");
                wp_set_object_terms( $product_id, intval($brandid['term_id']), "yith_product_brand" );
            }

            /** Add product source */
            if (isset($data['source_url']) && !empty($data['source_url']))
            {
                $status = get_post_meta($product_id, '_product_source' );
                if (empty($status))
                {
                    add_post_meta( $product_id, "_product_source", $data['source_url'] );
                }
            }

            /** Save product images in media */
            if (is_array($data['images']) && !empty($data['images']))
            {
                $this->save_images( $product_id, $data['images'], "simple", $image_type, $cookies );
            }

            /** Attach images */
            if (!empty($this->attachIds))
            {
                $thumbnail = end($this->attachIds);
                array_pop($this->attachIds);
                add_post_meta( $product_id, "_thumbnail_id", $thumbnail );
                add_post_meta( $product_id, "_product_image_gallery", join(",",array_unique($this->attachIds)) );
            }

            $response = new WP_REST_Response( array("product_id" => $product_id, "attachIds" => $this->attachIds, "post_data" => $post_data) );
            $response->set_status(200);
            return $response;
        
        } else {

            /** Product already exists */
            $product_id = $post_exists->ID;
            $product = wc_get_product($product_id);

            /** Identify product-type */
            $product_type = 'simple';
            if (!empty($product->is_type( 'variable' )))
            {
                $product_type = 'variable';
            }

            /** Update Post basic details (wp_posts) */
            $update_post = array();

            if (isset($data['product_title']) && !empty($data['product_title']))
            {
                $update_post['post_title'] = $data['product_title'];
            }

            if (isset($data['long_description']) && !empty($data['long_description']))
            {
                $update_post['post_content'] = $data['long_description'];
            }

            if (isset($data['short_description']) && !empty($data['short_description']))
            {
                $update_post['post_excerpt'] = $data['short_description'];
            }

            if (isset($data['post_status']) && !empty($data['post_status']))
            {
                $update_post['post_status'] = $data['post_status'];
            }

            if (isset($data['ping_status']) && !empty($data['ping_status']))
            {
                $update_post['ping_status'] = $data['ping_status'];
            }

            /** Update posts table only */
            if (!empty($update_post))
            {
                $update_post['ID'] = $product_id;
                wp_update_post( $update_post );
            }

            /** Update Static specifications */
            if (is_array($data['specifications']) && !empty($data['specifications'])) {
                $position = 0;

                foreach ($data['specifications'] as $attrname => $attrvalues) {
                    $taxonomy = 'pa_' . wc_sanitize_taxonomy_name($attrname);

                    // Register taxonomy if it doesn't exist
                    if (!taxonomy_exists($taxonomy)) {
                        $this->register_taxonomy($attrname, $taxonomy);
                    }

                    // Loop through options and insert terms if missing
                    foreach ($attrvalues as $option) {
                        if (!term_exists($option, $taxonomy)) {
                            wp_insert_term($option, $taxonomy);
                        }

                        // Assign term to product (append = true)
                        wp_set_object_terms($product_id, $option, $taxonomy, true);

                        // You can get term_id or slug if needed later
                        $term = get_term_by('name', $option, $taxonomy);
                        // $term->term_id or $term->slug can be used if necessary
                    }

                    // Add attribute to $attributes array for WC
                    $attributes[$taxonomy] = array(
                        'name'         => $taxonomy,
                        'value'        => "",   // leave blank for taxonomy-based variations
                        'is_visible'   => 1,
                        'is_variation' => 0,    // set to 1 if this should be a variation attribute
                        'is_taxonomy'  => 1,
                        'position'     => $position,
                    );

                    $position++;
                }
            }

            /** Document attachment tab [Woodmart theme] */
            if (isset($data['attachments']) && !empty($data['attachments']))
            {
                $status = get_post_meta($product_id, '_woodmart_product_custom_tab_title' );
                if (empty($status))
                {
                    add_post_meta( $product_id, "_woodmart_product_custom_tab_title", "Document Attachments" );
                } else {
                    update_post_meta( $product_id, '_woodmart_product_custom_tab_title', 'Document Attachments' );
                }

                $status = get_post_meta($product_id, '_woodmart_product_custom_tab_content' );
                if (empty($status))
                {
                    add_post_meta( $product_id, "_woodmart_product_custom_tab_content", $data['attachments'] );
                } else {
                    update_post_meta( $product_id, "_woodmart_product_custom_tab_content", $data['attachments'] );
                }
            }

            /** Additional Details Tab [Woodmart theme] */
            if (isset($data['additional_details']) && !empty($data['additional_details']))
            {
                $status = get_post_meta($product_id, '_woodmart_product_custom_tab_title_2' );
                if (empty($status))
                {
                    add_post_meta( $product_id, "_woodmart_product_custom_tab_title_2", "Additional Details" );
                } else {
                    update_post_meta( $product_id, '_woodmart_product_custom_tab_title_2', 'Additional Details' );
                }

                $status = get_post_meta($product_id, '_woodmart_product_custom_tab_content_2' );
                if (empty($status))
                {
                    add_post_meta( $product_id, "_woodmart_product_custom_tab_content_2", $data['additional_details'] );
                } else {
                    update_post_meta( $product_id, '_woodmart_product_custom_tab_content_2', $data['additional_details'] );
                }
            }

            if ($product_type == 'simple')
            {
                /** Update simple product basic details */
                $modifiers = array("sku","price","sale_price","regular_price","purchase_note","sold_individually","stock_status");
                foreach ($modifiers as $modifier)
                {
                    if (isset($data[$modifier]) && !empty($data[$modifier]))
                    {
                        $status = get_post_meta($product_id, '_'.$modifier );
                        if (empty($status))
                        {
                            add_post_meta( $product_id, '_'.$modifier, $data[$modifier] );
                        } else {
                            update_post_meta( $product_id, '_'.$modifier, $data[$modifier] );                    
                        }
                    }
                }

                /** Add tags */
                if (isset($data['tags']) && !empty($data['tags']))
                {
                    $tags = $data['tags'];
                    wp_set_object_terms( $product_id, $tags, 'product_tag', true );
                }
            
            } else {

                /** Update variation details */
                foreach ($data['variations'] as $variation) {

                    if (empty($variation['sku'])) continue;

                    $var_id      = wc_get_product_id_by_sku($variation['sku']);
                    if (!$var_id) continue;

                    $var_product = wc_get_product_object('variation', $var_id);
                    $position    = 0;

                    /** Update attributes */
                    foreach ($variation['attributes'] as $attrname => $attrvalues) {
                        $taxonomy = 'pa_' . wc_sanitize_taxonomy_name($attrname);
                        if (!taxonomy_exists($taxonomy)) {
                            $this->register_taxonomy($attrname, $taxonomy);
                        }

                        foreach ($attrvalues as $option) {
                            if (!term_exists($option, $taxonomy)) {
                                wp_insert_term($option, $taxonomy);
                            }

                            // Assign term to parent product
                            wp_set_object_terms($product_id, $option, $taxonomy, true);

                            $term = get_term_by('name', $option, $taxonomy);
                            if ($term) {
                                update_post_meta($var_id, 'attribute_' . $taxonomy, $term->slug);
                            }
                        }

                        $attributes[$taxonomy] = [
                            'name'         => $taxonomy,
                            'value'        => "",
                            'is_visible'   => 1,
                            'is_variation' => 1,
                            'is_taxonomy'  => 1,
                            'position'     => $position,
                        ];
                        $position++;
                    }

                    $var_product->set_status('publish');

                    // Common fields to loop over
                    $fields = [
                        'price', 'sale_price', 'sale_start', 'sale_end',
                        'regular_price', 'weight', 'length', 'height', 'width',
                        'variation_description'
                    ];
                    foreach ($fields as $field) {
                        if (!empty($variation[$field])) {
                            $setter = 'set_' . $field;
                            if (method_exists($var_product, $setter)) {
                                $var_product->$setter($variation[$field]);
                            }
                        }
                    }

                    // Stock and backorder
                    if (isset($variation['manage_stock'])) {
                        $manage_stock = in_array($variation['manage_stock'], ['yes','no']) ? $variation['manage_stock'] : 'no';
                        $var_product->set_manage_stock($manage_stock);
                    }

                    if (!empty($variation['stock_qty'])) {
                        $var_product->set_stock_quantity($variation['stock_qty']);
                    }

                    if (!empty($variation['stock_status'])) {
                        $var_product->set_stock_status($variation['stock_status']);
                    }

                    if (!empty($variation['back_order'])) {
                        $back_order = in_array($variation['back_order'], ['yes','no']) ? $variation['back_order'] : 'no';
                        $var_product->set_backorders($back_order);
                        if ($back_order === 'yes') $var_product->set_stock_quantity('');
                    }

                    // GTIN / UPC / EAN
                    if (!empty($variation['ean'])) {
                        $var_product->update_meta_data('_global_unique_id', $variation['ean']);
                    }

                    // Save variation-specific image
                    if (!empty($variation['image'])) {
                        $image_obj = [
                            'href' => $variation['image']
                        ];
                        $images_array = [$image_obj];
                        $thumb_id = $this->save_images($var_id, $images_array, 'variation', $image_type, $cookies);
                        if (!empty($thumb_id)) {
                            $var_product->set_image_id($thumb_id);
                        }
                    }

                    $var_product->save();
                    $updated_varitions[] = $var_id;
                }

            }

            /** Save product images in media */
            if (is_array($data['images']) && !empty($data['images']))
            {
                $this->save_images( $product_id, $data['images'], "simple", $image_type, $cookies );
            }
            
            /** Update variable and non-variable specifications at once */
            if (is_array($attributes) && !empty($attributes)) {
                update_post_meta( $product_id, '_product_attributes', $attributes );
            }

            $response = new WP_REST_Response(
                array(
                    "product_id" => $product_id,
                    "product_type" => $product_type,
                    "updated_varitions" => $updated_varitions
                )
            );
            $response->set_status(200);

            // Log Success
            $this->add_log('success', $data['sku'] ?? '', 'Product created/updated successfully.', $data);

            return $response;
        }
    }

}
