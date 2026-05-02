<?php
/**
 * Plugin Name: JSON Poster for WooCommerce
 * Plugin URI: https://ormoos.com
 * Description: Making WordPress/WooCommerce Product posting fun again!
 * Version: 1.2.0
 * Author: Janib Soomro
 * Author URI: https://pk.linkedin.com/in/janibsoomro
 * Author EMAIL: soomrojb@gmail.com
 * Text Domain: wc-jsonposter
 * Domain Path: https://ormoos.com
 * Requires at least: 6.0
 * Requires PHP: 8.2
 *
 * @package wc-jsonposter
 * 
 */

/** Double ensure! */
if ( !defined('WPINC') ) {
    die();
}

define( 'WCJSONPOSTER_NAME', 'JSON Poster for WooCommerce' );
define( 'WCJSONPOSTER_SLUG', 'wc-jsonposter');
define( 'WCJSONPOSTER_VERSION', '1.2.0' );

require plugin_dir_path( __FILE__ ) . 'inc/class-' . WCJSONPOSTER_SLUG . '.php';

function wcjsonposter_activate_plugin() {
    /** Define default settings */
    add_option("WPJSONPosterEnableStatus", 'off', null, "no");
    add_option("WPJSONPosterPassword", 'V3ryDiff1cUltP$wd$$', null, "no");
    add_option("WPJSONPosterPasswordProtected", "off", null, "no");

    // AI Settings defaults
    add_option("WPJSONPoster_AI_Model", 'gpt-3.5-turbo', null, "no");
    add_option("WPJSONPoster_AI_Prompt", "Write a professional, SEO-optimized product description for this product. Use HTML bullet points for features.", null, "no");

    // Create Logging Table
    global $wpdb;
    $table_name = $wpdb->prefix . 'wc_jsonposter_logs';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
        status varchar(20) NOT NULL,
        sku varchar(100) DEFAULT '' NOT NULL,
        message text NOT NULL,
        request_data longtext DEFAULT '' NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
}

function wcjsonposter_deactivate_plugin() {
    /** Do nothing on deactivation to preserve user settings */
}

register_activation_hook( __FILE__, 'wcjsonposter_activate_plugin' );
register_deactivation_hook( __FILE__, 'wcjsonposter_deactivate_plugin' );

/** Conditionally Enable/Disable custom REST API Route */
if (get_option('WPJSONPosterEnableStatus') == 'on' ) {
    add_action( 'rest_api_init', function() {
        register_rest_route (
            WCJSONPOSTER_SLUG,
            '/add-variable-products',
            array (
                'methods' => WP_REST_SERVER::CREATABLE,
                'callback' => [new WCJsonPoster_REST(), 'add_variable_products'],
                'permission_callback' => [new WCJsonPoster_REST(), 'check_permission'],
            )
        );
    });
}

/** Save form settings in options table */
add_action( 'admin_init', 'wcjsonposter_process_form_settings' );
function wcjsonposter_process_form_settings() {
    register_setting( 'wcjsonposter_settings_group', 'WPJSONPosterEnableStatus' );
    register_setting( 'wcjsonposter_settings_group', 'WPJSONPosterPassword', 'sanitize_text_field' );
    register_setting( 'wcjsonposter_settings_group', 'WPJSONPosterPasswordProtected' );

    // Register AI Settings
    register_setting( 'wcjsonposter_settings_group', 'WPJSONPoster_OpenAI_Key', 'sanitize_text_field' );
    register_setting( 'wcjsonposter_settings_group', 'WPJSONPoster_AI_Model', 'sanitize_text_field' );
    register_setting( 'wcjsonposter_settings_group', 'WPJSONPoster_AI_Prompt', 'sanitize_textarea_field' );

    if (isset($_POST['action']) && current_user_can('manage_options') && isset($_POST['option_page']) && $_POST['option_page'] == 'wcjsonposter_settings_group') {
        check_admin_referer('wcjsonposter_settings_group-options');

        update_option('WPJSONPosterEnableStatus', isset($_POST['WPJSONPosterEnableStatus']) ? 'on' : 'off');
        update_option('WPJSONPosterPasswordProtected', isset($_POST['WPJSONPosterPasswordProtected']) ? 'on' : 'off');

        if (isset($_POST['WPJSONPosterPassword'])) {
            update_option('WPJSONPosterPassword', sanitize_text_field($_POST['WPJSONPosterPassword']));
        }

        // Update AI Settings
        if (isset($_POST['WPJSONPoster_OpenAI_Key'])) {
            update_option('WPJSONPoster_OpenAI_Key', sanitize_text_field($_POST['WPJSONPoster_OpenAI_Key']));
        }
        if (isset($_POST['WPJSONPoster_AI_Model'])) {
            update_option('WPJSONPoster_AI_Model', sanitize_text_field($_POST['WPJSONPoster_AI_Model']));
        }
        if (isset($_POST['WPJSONPoster_AI_Prompt'])) {
            update_option('WPJSONPoster_AI_Prompt', sanitize_textarea_field($_POST['WPJSONPoster_AI_Prompt']));
        }

        // Handle Clear Logs
        if (isset($_POST['wcjsonposter_clear_logs'])) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'wc_jsonposter_logs';
            $wpdb->query("TRUNCATE TABLE $table_name");
        }
    }
}

/**
 * Register a custom menu page.
 */
function wcjsonposter_admin_menu(){
	add_menu_page( 
		__( 'JSON Poster' . ' Settings', 'textdomain' ),
		'JSON Poster',
		'manage_options',
		'wc-jsonposter',
		'wcjsonposter_index_page',
		'dashicons-products',
		10
	); 
}
add_action( 'admin_menu', 'wcjsonposter_admin_menu' );

/**
 * Enqueue scripts/styles for the admin dashboard
 */
function wcjsonposter_admin_enqueue_scripts( $hook ) {
    if ( 'toplevel_page_wc-jsonposter' !== $hook ) {
        return;
    }
    wp_enqueue_style( 'wc-jsonposter-style', plugins_url( 'assets/css/style.css', __FILE__ ), array(), WCJSONPOSTER_VERSION );
}
add_action( 'admin_enqueue_scripts', 'wcjsonposter_admin_enqueue_scripts' );

/**
 * Display a custom menu page
 */
function wcjsonposter_index_page() {
    include_once('inc/admin/dashboard.php');
    $WCJSONPoster = new WCJSONPoster_AdminDashboard();
    $WCJSONPoster->optionsIndexPage();
}
