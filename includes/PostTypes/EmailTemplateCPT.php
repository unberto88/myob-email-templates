<?php
namespace MYOB_Email_Templates\PostTypes;

use MYOB_Email_Templates\Domain\TemplateKey;
use MYOB_Email_Templates\Test\TestSender;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class EmailTemplateCPT {

    public const POST_TYPE = 'myob_email_tpl';

    public const META_TEMPLATE_KEY = '_myob_template_key';
    public const META_ENABLED      = '_myob_enabled';
    public const META_SUBJECT      = '_myob_subject';
    public const META_HEADING      = '_myob_heading';

    public const META_ORDER_COMPANY_ID = '_ca_company_id';
    public const META_ORDER_STATUS_MODIFIED_BY = '_myob_status_changed_by';

    public static function register(): void {
        register_post_type(
            self::POST_TYPE,
            array(
                'labels' => array(
                    'name'          => __( 'Email Templates', 'myob-email-templates' ),
                    'singular_name' => __( 'Email Template', 'myob-email-templates' ),
                ),
                'public'          => false,
                'show_ui'         => true,
                'show_in_menu'    => true,
                'menu_position'   => 56,
                'menu_icon'       => 'dashicons-email-alt',
                'supports'        => array( 'title', 'editor' ),
                'capability_type' => 'post',
                'map_meta_cap'    => true,
                'show_in_rest'    => true,
            )
        );

        add_action( 'add_meta_boxes', array( __CLASS__, 'register_metaboxes' ) );
        add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_metaboxes' ), 10, 2 );

        // Admin UX for the "Send test email" button (Gutenberg-safe).
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
        
        // Disable Gutenberg for myob_email_tpl Post Types
        add_filter('use_block_editor_for_post_type', array( __CLASS__, 'manage_editors_for_cpt'), 10, 2);

        add_action( 'wp_ajax_myob_send_test_email', array( __CLASS__, 'ajax_send_test_email' ) );

        // Register the column header
        add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'add_custom_columns' ) );

        // Render the column content
        add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'render_custom_columns' ), 10, 2 );

    }

    public static function register_metaboxes(): void {
        add_meta_box(
            'myob_email_tpl_settings',
            __( 'Template Settings', 'myob-email-templates' ),
            array( __CLASS__, 'render_settings_metabox' ),
            self::POST_TYPE,
            'side',
            'default'
        );
    }

    public static function manage_editors_for_cpt($use_block_editor, $post_type) {
        if (self::POST_TYPE === $post_type) {
            return false;
        }
        return $use_block_editor; 
    }

    public static function render_settings_metabox( \WP_Post $post ): void {
        wp_nonce_field( 'myob_email_tpl_save', 'myob_email_tpl_nonce' );

        $template_key = (string) get_post_meta( $post->ID, self::META_TEMPLATE_KEY, true );
        $enabled      = (string) get_post_meta( $post->ID, self::META_ENABLED, true );
        $subject      = (string) get_post_meta( $post->ID, self::META_SUBJECT, true );
        $heading      = (string) get_post_meta( $post->ID, self::META_HEADING, true );

        if ( $enabled === '' ) {
            $enabled = '1';
        }

        echo '<p><label for="myob_template_key"><strong>' . esc_html__( 'Template key', 'myob-email-templates' ) . '</strong></label></p>';
        echo '<input type="text" id="myob_template_key" name="myob_template_key" class="widefat" value="' . esc_attr( $template_key ) . '" placeholder="woo.order_received.customer" />';

        echo '<p style="margin-top:12px;"><label>';
        echo '<input type="checkbox" name="myob_enabled" value="1" ' . checked( $enabled, '1', false ) . ' /> ';
        echo esc_html__( 'Enabled', 'myob-email-templates' );
        echo '</label></p>';

        echo '<p style="margin-top:12px;"><label for="myob_subject"><strong>' . esc_html__( 'Subject override', 'myob-email-templates' ) . '</strong></label></p>';
        echo '<input type="text" id="myob_subject" name="myob_subject" class="widefat" value="' . esc_attr( $subject ) . '" />';

        echo '<p style="margin-top:12px;"><label for="myob_heading"><strong>' . esc_html__( 'Heading override', 'myob-email-templates' ) . '</strong></label></p>';
        echo '<input type="text" id="myob_heading" name="myob_heading" class="widefat" value="' . esc_attr( $heading ) . '" />';

        // Test email UI (no nested <form>, works in block editor).
        $test_to   = (string) get_option( 'admin_email' );
        $ajax_nonce = wp_create_nonce( 'myob_send_test_email' );

        echo '<hr style="margin:12px 0;" />';
        echo '<p><strong>' . esc_html__( 'Test email', 'myob-email-templates' ) . '</strong></p>';

        echo '<input type="hidden" id="myob_test_email_nonce" value="' . esc_attr( $ajax_nonce ) . '" />';

        echo '<p><label for="myob_test_email_to">' . esc_html__( 'Send to', 'myob-email-templates' ) . '</label></p>';
        echo '<input type="email" id="myob_test_email_to" class="widefat" value="' . esc_attr( $test_to ) . '" />';

        echo '<p style="margin-top:10px;"><label>';
        echo '<input type="checkbox" id="myob_test_use_sample" value="1" checked="checked" /> ';
        echo esc_html__( 'Use sample data (replace placeholders)', 'myob-email-templates' );
        echo '</label></p>';

        echo '<p style="margin-top:10px;">';
        echo '<button type="button" class="button button-primary" id="myob_send_test_email_btn" data-template-id="' . (int) $post->ID . '">'
            . esc_html__( 'Send test email', 'myob-email-templates' )
            . '</button> ';
        echo '<span id="myob_send_test_email_status" style="margin-left:8px;"></span>';
        echo '</p>';
    }

    public static function enqueue_admin_assets(): void {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $screen || $screen->post_type !== self::POST_TYPE ) {
            return;
        }

        wp_enqueue_script( 'jquery' );

        $js = "jQuery(function($){
            var btn = $('#myob_send_test_email_btn');
            if(!btn.length){ return; }

            btn.on('click', function(e){
                e.preventDefault();

                var postId = btn.data('template-id') || 0;
                var to = $('#myob_test_email_to').val() || '';
                var useSample = $('#myob_test_use_sample').is(':checked') ? 1 : 0;
                var nonce = $('#myob_test_email_nonce').val() || '';

                $('#myob_send_test_email_status').text('Sending...');

                $.post(ajaxurl, {
                    action: 'myob_send_test_email',
                    nonce: nonce, 
                    template_post_id: postId,
                    to: to,
                    use_sample: useSample
                }).done(function(resp){
                    if(resp && resp.success){
                        $('#myob_send_test_email_status').text('Sent ✓');
                    } else {
                        var msg = (resp && resp.data && resp.data.message) ? resp.data.message : 'Failed';
                        $('#myob_send_test_email_status').text(msg);
                    }
                }).fail(function(){
                    $('#myob_send_test_email_status').text('Request failed');
                });
            });
        });";

        wp_add_inline_script( 'jquery', $js );
    }

    public static function ajax_send_test_email(): void {
        check_ajax_referer( 'myob_send_test_email', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ) );
        }

        $post_id = isset( $_POST['template_post_id'] ) ? (int) $_POST['template_post_id'] : 0;
        $to      = isset( $_POST['to'] ) ? sanitize_email( $_POST['to'] ) : '';
        $use_sample = isset( $_POST['use_sample'] ) && ( $_POST['use_sample'] === 'true' || $_POST['use_sample'] === '1' );

        if ( ! $post_id || ! $to ) {
            wp_send_json_error( array( 'message' => 'Invalid data provided' ) );
        }

        $template_key = (string) get_post_meta( $post_id, self::META_TEMPLATE_KEY, true );

        if ( empty( $template_key ) ) {
            wp_send_json_error( array( 'message' => 'Template key is missing for this post.' ) );
        }

        try {
            $ok = TestSender::send_test( $post_id, $template_key, $to, $use_sample );

            if ( $ok ) {
                wp_send_json_success( array( 'message' => 'Test email sent successfully to ' . $to ) );
            } else {
                wp_send_json_error( array( 'message' => 'Failed to send email. Check logs.' ) );
            }
        } catch ( \Throwable $e ) {
            wp_send_json_error( array( 'message' => 'Exception: ' . $e->getMessage() ) );
        }
    }

    public static function save_metaboxes( int $post_id, \WP_Post $post ): void {
        if ( ! isset( $_POST['myob_email_tpl_nonce'] ) || ! wp_verify_nonce( (string) $_POST['myob_email_tpl_nonce'], 'myob_email_tpl_save' ) ) {
            return;
        }

        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $template_key = isset( $_POST['myob_template_key'] ) ? sanitize_text_field( (string) $_POST['myob_template_key'] ) : '';
        $enabled      = isset( $_POST['myob_enabled'] ) ? '1' : '0';
        $subject      = isset( $_POST['myob_subject'] ) ? sanitize_text_field( (string) $_POST['myob_subject'] ) : '';
        $heading      = isset( $_POST['myob_heading'] ) ? sanitize_text_field( (string) $_POST['myob_heading'] ) : '';

        update_post_meta( $post_id, self::META_TEMPLATE_KEY, $template_key );
        update_post_meta( $post_id, self::META_ENABLED, $enabled );
        update_post_meta( $post_id, self::META_SUBJECT, $subject );
        update_post_meta( $post_id, self::META_HEADING, $heading );
    }

    public static function maybe_seed_defaults(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $existing = get_posts(
            array(
                'post_type'      => self::POST_TYPE,
                'posts_per_page' => 1,
                'post_status'    => array( 'publish', 'draft' ),
                'fields'         => 'ids',
            )
        );

        if ( ! empty( $existing ) ) {
            return;
        }

        $defaults = array(
            array(
                'title'        => 'Woo - Order Received (Customer)',
                'template_key' => TemplateKey::WOO_ORDER_RECEIVED_CUSTOMER,
                'subject'      => 'We received your order #[order_number]',
                'heading'      => 'Order received',
                'content'      => self::default_order_received_customer_html(),
            ),
        );

        foreach ( $defaults as $tpl ) {
            $post_id = wp_insert_post(
                array(
                    'post_type'    => self::POST_TYPE,
                    'post_status'  => 'publish',
                    'post_title'   => $tpl['title'],
                    'post_content' => $tpl['content'],
                ),
                true
            );

            if ( is_wp_error( $post_id ) ) {
                continue;
            }

            update_post_meta( $post_id, self::META_TEMPLATE_KEY, $tpl['template_key'] );
            update_post_meta( $post_id, self::META_ENABLED, '1' );
            update_post_meta( $post_id, self::META_SUBJECT, $tpl['subject'] );
            update_post_meta( $post_id, self::META_HEADING, $tpl['heading'] );
        }
    }

    private static function default_order_received_customer_html(): string {
        // Keep it simple and editable. Use placeholders.
        return '<h2>[email_heading]</h2>
            <p>Hi [customer_name],</p>
            <p>Thanks for your order <strong>#[order_number]</strong> placed on <strong>[order_date]</strong>.</p>

            <h3>Order summary</h3>
            [order_summary]

            <p><strong>Order total:</strong> [order_total]</p>

            <h3>Delivery address</h3>
            <p>[delivery_address]</p>

            <p>Thanks for shopping with us!</p>';
    }


    // Add "Enabled" column to the CPT list table.
    public static function add_custom_columns( array $columns ): array {
        // We insert the column before the date for better UX
        $new_columns = array();
        foreach ( $columns as $key => $title ) {
            if ( $key === 'date' ) {
                $new_columns['enabled'] = __( 'Enabled', 'myob-email-templates' );
            }
            $new_columns[$key] = $title;
        }
        return $new_columns;
    }

    // Render content for the "Enabled" column.
    public static function render_custom_columns( string $column, int $post_id ): void {
        if ( $column === 'enabled' ) {
            $enabled = (string) get_post_meta( $post_id, self::META_ENABLED, true );
            
            // Use dashicons for clear visual status (Green plus / Red minus)
            if ( $enabled === '1' || $enabled === '' ) {
                echo '<span class="dashicons dashicons-yes" style="color: #46b450; font-size: 24px;" title="Enabled"></span>';
            } else {
                echo '<span class="dashicons dashicons-no-alt" style="color: #dc3232; font-size: 24px;" title="Disabled"></span>';
            }
        }
    }

}
