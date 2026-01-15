<?php
namespace MYOB_Email_Templates\Integrations\Woo;

use MYOB_Email_Templates\Domain\TemplateKey;
use MYOB_Email_Templates\PostTypes\EmailTemplateCPT;
use MYOB_Email_Templates\Rendering\Context\WooContextBuilder;
use MYOB_Email_Templates\Rendering\PlaceholderRegistry;
use MYOB_Email_Templates\Rendering\PlaceholderRenderer;
use MYOB_Email_Templates\Rendering\TemplateRenderer;
use MYOB_Email_Templates\Storage\TemplateRepository;
use MYOB_Email_Templates\Mail\Mailer;

if ( ! defined( 'ABSPATH' ) ) exit;

final class NotificationManager {

    public static function init(): void {
        // Blocking standard notifications
        add_filter( 'woocommerce_email_recipient_customer_on_hold_order', [ __CLASS__, 'disable_woo_email' ], 10, 2 );
        add_filter( 'woocommerce_email_recipient_new_order', [ __CLASS__, 'disable_woo_email' ], 10, 2 );
        add_filter( 'woocommerce_email_recipient_customer_processing_order', [ __CLASS__, 'disable_woo_email' ], 10, 2 );
        add_filter( 'woocommerce_email_recipient_cancelled_order', [ __CLASS__, 'disable_woo_email' ], 10, 2 );
        remove_action( 'woocommerce_reset_password_notification', 'wp_send_new_user_notifications', 10 ); 
        add_filter( 'woocommerce_email_enabled_customer_reset_password', '__return_false' );
        add_filter( 'wp_send_new_user_notifications', '__return_false' );
        add_filter( 'woocommerce_email_recipient_customer_completed_order', [ __CLASS__, 'disable_woo_email' ], 10, 2 );


        add_action( 'woocommerce_order_status_on-hold', [ __CLASS__, 'handle_order_on_hold' ], 20, 1 );
        add_action( 'woocommerce_order_status_processing', [ __CLASS__, 'handle_order_approved' ], 20, 1 );
        add_action( 'woocommerce_order_status_cancelled', [ __CLASS__, 'handle_order_rejected' ], 20, 1 );
        add_action( 'user_register',  [ __CLASS__, 'handle_new_user_registration' ], 10, 1 );
        add_action( 'woocommerce_reset_password_notification', [ __CLASS__, 'handle_woo_password_reset' ], 10, 2 );
        add_action( 'woocommerce_order_status_completed', [ __CLASS__, 'handle_order_completed' ], 20, 1 );
        
    }

    public static function handle_order_on_hold( int $order_id ): void {
        error_log("MYOB Debug: Hook triggered for Order ID: {$order_id}");

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            error_log("MYOB Debug: Order object not found for ID: {$order_id}");
            return;
        }

        // 1. Send to Customer
        error_log("MYOB Debug: Attempting to send Customer email...");
        self::send_by_key( $order, TemplateKey::WOO_ORDER_RECEIVED_CUSTOMER, $order->get_billing_email() );

        // 2. Send to Managers
        $meta_key = EmailTemplateCPT::META_ORDER_COMPANY_ID;
        $company_id = (int) $order->get_meta( $meta_key, true );
        error_log("MYOB Debug: Company ID found: {$company_id}");

        if ( $company_id > 0 ) {
            $managers = self::get_managers_by_company( $company_id );
            error_log("MYOB Debug: Managers found: " . count($managers));
            foreach ( $managers as $manager_email ) {
                self::send_by_key( $order, TemplateKey::WOO_ORDER_RECEIVED_MANAGER, $manager_email );
            }
        }
    }

    public static function handle_order_approved( int $order_id ): void {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;
        
        // send to customer
        self::send_by_key( $order, TemplateKey::WOO_ORDER_APPROVED_CUSTOMER, $order->get_billing_email() );
        
        // send to managers
        $company_id = (int) $order->get_meta( EmailTemplateCPT::META_ORDER_COMPANY_ID, true );
        if ( $company_id > 0 ) {
            $managers = self::get_managers_by_company( $company_id );
            foreach ( $managers as $manager_email ) {
                self::send_by_key( $order, TemplateKey::WOO_ORDER_APPROVED_MANAGER, $manager_email );
            }
        }

        // send to fulfillmen managers
        $fulfillment_managers = get_users([
            'role'   => 'fulfillment_manager',
            'fields' => 'user_email', 
        ]);
        if ( ! empty( $fulfillment_managers ) ) {
            foreach ( $fulfillment_managers as $f_email ) {
                self::send_by_key( $order, TemplateKey::WOO_ORDER_APPROVED_FULFILLMENT, $f_email );
            }
        }
    }

    public static function handle_order_rejected( int $order_id ): void {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        // send to customer
        self::send_by_key( $order, TemplateKey::WOO_ORDER_REJECTED_CUSTOMER, $order->get_billing_email() );

        // send to managers
        $company_id = (int) $order->get_meta( EmailTemplateCPT::META_ORDER_COMPANY_ID, true );
        if ( $company_id > 0 ) {
            $managers = self::get_managers_by_company( $company_id );
            foreach ( $managers as $manager_email ) {
                self::send_by_key( $order, TemplateKey::WOO_ORDER_REJECTED_MANAGER, $manager_email );
            }
        }
    }

    public static function handle_order_completed( int $order_id ): void {
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return;
        }
        self::send_by_key( $order, TemplateKey::WOO_ORDER_COMPLETED_CUSTOMER, $order->get_billing_email() );
    }

    private static function send_by_key( \WC_Order $order, string $template_key, string $to ): void {
        error_log("MYOB Debug: Preparing to send key [{$template_key}] to [{$to}]");

        if ( ! is_email( $to ) ) {
            error_log("MYOB Debug: Invalid email address: {$to}");
            return;
        }

        $repository  = new TemplateRepository();

        $template = $repository->find_by_key( $template_key );
        if ( ! $template || ! $repository->is_enabled( $template->ID ) ) {
            error_log("MYOB Debug: Template [{$template_key}] is disabled or not found. Skipping send.");
            return;
        }

        $registry    = new PlaceholderRegistry();
        $renderer    = new TemplateRenderer( $repository, new PlaceholderRenderer( $registry ) );
        $ctx_builder = new WooContextBuilder();

        $context = $ctx_builder->build( $order );
        
        $subject = $renderer->render_subject( $template_key, $context );
        $html    = $renderer->render_html( $template_key, $context );

        if ( empty( $html ) ) {
            error_log("MYOB Debug: HTML content is empty for key [{$template_key}]. Check if template is Enabled and content exists.");
            return;
        }

        error_log("MYOB Debug: HTML generated (length: " . strlen($html) . "). Calling Mailer::send...");
        $sent = Mailer::send( $to, $subject, $html, [], true, $template_key, $order->get_id() );
        
        error_log("MYOB Debug: Mailer result: " . ($sent ? 'SUCCESS' : 'FAILED'));
    }

    public static function handle_new_user_registration( $user_id ): void {
        $user_obj = get_userdata( $user_id );
        if ( ! $user_obj ) return;

        $template_key = TemplateKey::NEW_USER_CREATED;
        $repository   = new TemplateRepository();
        
        $template = $repository->find_by_key( $template_key );
        
        if ( ! $template || ! $repository->is_enabled( $template->ID ) ) {
            return; 
        }

        $key = get_password_reset_key( $user_obj );
        $context = [
            'user'               => $user_obj,
            'password_reset_key' => $key
        ];

        $registry = new PlaceholderRegistry();
        $renderer = new TemplateRenderer( $repository, new PlaceholderRenderer( $registry ) );
        
        $subject = $renderer->render_subject( $template_key, $context );
        $html    = $renderer->render_html( $template_key, $context );

        if ( ! empty( $html ) ) {
            Mailer::send( $user_obj->user_email, $subject, $html, [], true, $template_key );
        }
    }

    public static function handle_woo_password_reset( $user_login, $key ) {
        error_log( "MYOB Debug: woocommerce_reset_password_notification triggered" );

        $user = get_user_by( 'login', $user_login );
        if ( ! $user ) {
            error_log( "MYOB Debug: User not found by login: " . $user_login );
            return;
        }

        $template_key = TemplateKey::USER_PASSWORD_RESET;
        $repository   = new TemplateRepository();
        
        $template = $repository->find_by_key( $template_key );
        
        if ( ! $template || ! $repository->is_enabled( $template->ID ) ) {
            error_log( "MYOB Debug: Template [{$template_key}] is disabled or not found. Skipping." );
            return; 
        }

        $registry     = new PlaceholderRegistry();
        $renderer     = new TemplateRenderer( $repository, new PlaceholderRenderer( $registry ) );

        $context = [
            'user'               => $user,
            'password_reset_key' => $key,
        ];

        $subject = $renderer->render_subject( $template_key, $context );
        $html    = $renderer->render_html( $template_key, $context );

        if ( ! empty( $html ) ) {
            error_log( "MYOB Debug: Sending MYOB template for Woo password reset" );
            Mailer::send( $user->user_email, $subject, $html, [], true, $template_key );
        } else {
            error_log( "MYOB Debug: Template [{$template_key}] is empty." );
        }
    }
    

    private static function get_managers_by_company( int $company_id ): array {
        $query = new \WP_User_Query( [
            'role'       => 'shop_manager',
            'fields'     => 'user_email',
            'meta_query' => [
                [
                    'key'     => 'ca_companies', 
                    'value'   => $company_id,
                    'compare' => 'LIKE', // Assuming stored as serialized or partial string
                ],
            ],
        ] );

        return (array) $query->get_results();
    }

    public static function disable_woo_email( $recipient, $object ) {
        error_log("MYOB Debug: disable_woo_email");
        return ''; 
    }

    
}