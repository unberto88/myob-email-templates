<?php
namespace MYOB_Email_Templates\Test;

use MYOB_Email_Templates\Rendering\Context\WooContextBuilder;
use MYOB_Email_Templates\Rendering\PlaceholderRegistry;
use MYOB_Email_Templates\Rendering\PlaceholderRenderer;
use MYOB_Email_Templates\Rendering\TemplateRenderer;
use MYOB_Email_Templates\Storage\TemplateRepository;
use MYOB_Email_Templates\Mail\Mailer;
use MYOB_Email_Templates\PostTypes\EmailTemplateCPT;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class for sending test emails from the admin interface.
 */
final class TestSender {

    public static function send_test( int $template_post_id, string $template_key, string $to_email, bool $use_sample = true ): bool {
        $order = self::get_test_order();
        if ( ! $order ) {
            return false;
        }

        $repository = new TemplateRepository();

        if ( $use_sample ) {
            $registry    = new PlaceholderRegistry();
            $renderer    = new TemplateRenderer( $repository, new PlaceholderRenderer( $registry ) );
            $ctx_builder = new WooContextBuilder();
            $context     = $ctx_builder->build( $order, null );

            $subject = $renderer->render_subject( $template_key, $context );
            $html    = $renderer->render_html( $template_key, $context );
        } else {
            $post = get_post( $template_post_id );
            if ( ! $post ) return false;

            $subject = (string) get_post_meta( $template_post_id, EmailTemplateCPT::META_SUBJECT, true );
            $html    = wpautop( $post->post_content );
        }

        if ( empty( $html ) ) {
            return false;
        }

        return Mailer::send(
            $to_email,
            "[TEST] " . $subject,
            $html,
            [],
            true,
            $template_key,
            $order->get_id()
        );
    }

    /**
     * Helper to find an order to use for test data.
     */
    private static function get_test_order(): ?\WC_Order {
        $orders = wc_get_orders( array( 'limit' => 1, 'orderby' => 'date', 'order' => 'DESC' ) );
        if ( ! empty( $orders ) ) {
            return $orders[0];
        }
        return null;
    }
}