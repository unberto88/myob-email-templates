<?php
/**
 * Plugin Name: MYOB Email Templates
 * Description: Custom email templates (CPT) and WooCommerce/WordPress email overrides.
 * Author: UINO
 * Version: 2.0.0
 * Text Domain: myob-email-templates
 */

namespace MYOB_Email_Templates;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// 1. Define constants for paths
define( 'MYOB_EMAIL_TEMPLATES_VERSION', '2.0.0' );
define( 'MYOB_EMAIL_TEMPLATES_FILE', __FILE__ );
define( 'MYOB_EMAIL_TEMPLATES_DIR', plugin_dir_path( __FILE__ ) );
define( 'MYOB_EMAIL_TEMPLATES_URL', plugin_dir_url( __FILE__ ) );

/**
 * Basic autoloader for our namespace.
 * It maps MYOB_Email_Templates\Path\To\Class to includes/Path/To/Class.php
 */
spl_autoload_register( function ( $class ) {
    $prefix = 'MYOB_Email_Templates\\';
    $base_dir = MYOB_EMAIL_TEMPLATES_DIR . 'includes/';

    $len = strlen( $prefix );
    if ( strncmp( $prefix, $class, $len ) !== 0 ) {
        return;
    }

    $relative_class = substr( $class, $len );
    $file = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';

    if ( file_exists( $file ) ) {
        require_once $file;
    }
});


/**
 * Main Initialization Class
 */
final class Main {

    public static function init(): void {
        // CPT can be registered on standard init
        add_action( 'init', array( \MYOB_Email_Templates\PostTypes\EmailTemplateCPT::class, 'register' ) );

        // Use plugins_loaded to ensure WooCommerce is already loaded by WP
        add_action( 'plugins_loaded', array( __CLASS__, 'init_integrations' ) );

        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );

        // disable all UM emails
        // add_filter( 'um_disable_email_notification_sending', function( $disabled, $email, $template, $args ) {
        //     return true;
        // }, 10, 4 );

        add_filter( 'um_get_core_page_filter', function( $url, $key ) {
            if ( $key === 'password-reset' ) {
                return wc_get_endpoint_url( 'lost-password', '', wc_get_page_permalink( 'myaccount' ) );
            }
            return $url;
        }, 10, 2 );


    }

    /**
     * Delayed initialization for WooCommerce dependent classes
     */
    public static function init_integrations(): void {
        if ( class_exists( 'WooCommerce' ) ) {
            \MYOB_Email_Templates\Integrations\Woo\NotificationManager::init();
        }
    }

    public static function enqueue_admin_assets(): void {
        $screen = get_current_screen();
        if ( $screen && $screen->post_type === \MYOB_Email_Templates\PostTypes\EmailTemplateCPT::POST_TYPE ) {
            // CSS to hide standard Woo fields or style our meta boxes
            wp_enqueue_style( 'myob-email-admin', MYOB_EMAIL_TEMPLATES_URL . 'assets/css/admin.css', array(), MYOB_EMAIL_TEMPLATES_VERSION );
        }
    }
}


// Start the plugin
Main::init();
