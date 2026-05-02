<?php
/**
 * WC JSON Poster Uninstall
 *
 * Uninstalling WC JSON Poster deletes options.
 *
 * @package wc-jsonposter
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$options = [
    'WPJSONPosterEnableStatus',
    'WPJSONPosterPassword',
    'WPJSONPosterPasswordProtected',
];

foreach ( $options as $option ) {
    delete_option( $option );
}
