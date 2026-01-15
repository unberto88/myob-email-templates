<?php
namespace MYOB_Email_Templates\Integrations\Woo\Emails;

use MYOB_Email_Templates\Domain\TemplateKey;
use MYOB_Email_Templates\Storage\TemplateRepository;
use MYOB_Email_Templates\Rendering\Context\WooContextBuilder;
use MYOB_Email_Templates\Rendering\PlaceholderRegistry;
use MYOB_Email_Templates\Rendering\PlaceholderRenderer;
use MYOB_Email_Templates\Rendering\TemplateRenderer;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
if ( ! class_exists( 'WC_Email_Customer_Processing_Order' ) ) {
    return;
}
/**
 * Override Woo "Customer Processing Order" email content using our CPT templates.
 *
 * Extends the original email so triggers and settings keep working.
 */
class CustomerProcessingOrder extends \WC_Email_Customer_Processing_Order {

    private TemplateRenderer $renderer;
    private WooContextBuilder $ctx_builder;

    public function __construct() {
        parent::__construct();

        $registry = new PlaceholderRegistry();
        $this->renderer = new TemplateRenderer(
            new TemplateRepository(),
            new PlaceholderRenderer( $registry )
        );
        $this->ctx_builder = new WooContextBuilder();

        // Keep the same email ID so Woo settings apply.
        $this->id = 'customer_processing_order';
    }

    public function get_subject(): string {
        $order = $this->object;
        if ( ! ( $order instanceof \WC_Order ) ) {
            return parent::get_subject();
        }

        $repo = new TemplateRepository();
        $post = $repo->find_by_key( TemplateKey::WOO_ORDER_RECEIVED_CUSTOMER );
        if ( $post instanceof \WP_Post && $repo->is_enabled( $post->ID ) ) {
            $subject = $repo->subject_override( $post->ID );
            if ( trim( $subject ) !== '' ) {
                $ctx = $this->ctx_builder->build( $order, $this );
                $registry = new PlaceholderRegistry();
                $subject_renderer = new PlaceholderRenderer( $registry );
                return $subject_renderer->render( $subject, $ctx );
            }
        }

        return parent::get_subject();
    }

    public function get_heading(): string {
        $order = $this->object;
        if ( ! ( $order instanceof \WC_Order ) ) {
            return parent::get_heading();
        }

        $repo = new TemplateRepository();
        $post = $repo->find_by_key( TemplateKey::WOO_ORDER_RECEIVED_CUSTOMER );
        if ( $post instanceof \WP_Post && $repo->is_enabled( $post->ID ) ) {
            $heading = $repo->heading_override( $post->ID );
            if ( trim( $heading ) !== '' ) {
                return $heading;
            }
        }

        return parent::get_heading();
    }

    public function get_content_html(): string {
        $order = $this->object;
        if ( ! ( $order instanceof \WC_Order ) ) {
            return parent::get_content_html();
        }

        $ctx = $this->ctx_builder->build( $order, $this );
        return $this->renderer->render_html( TemplateKey::WOO_ORDER_RECEIVED_CUSTOMER, $ctx );
    }

    public function get_content_plain(): string {
        $order = $this->object;
        if ( ! ( $order instanceof \WC_Order ) ) {
            return parent::get_content_plain();
        }

        $ctx = $this->ctx_builder->build( $order, $this );
        return $this->renderer->render_plain( TemplateKey::WOO_ORDER_RECEIVED_CUSTOMER, $ctx );
    }

    public function get_content(): string {
        return $this->get_content_html();
    }

}
