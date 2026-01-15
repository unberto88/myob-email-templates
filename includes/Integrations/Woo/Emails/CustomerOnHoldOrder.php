<?php
namespace MYOB_Email_Templates\Integrations\Woo\Emails;

use MYOB_Email_Templates\Domain\TemplateKey;
use MYOB_Email_Templates\Rendering\Context\WooContextBuilder;
use MYOB_Email_Templates\Rendering\PlaceholderRegistry;
use MYOB_Email_Templates\Rendering\PlaceholderRenderer;
use MYOB_Email_Templates\Rendering\TemplateRenderer;
use MYOB_Email_Templates\Storage\TemplateRepository;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'WC_Email_Customer_On_Hold_Order' ) ) {
    return;
}

/**
 * Customer "Order on-hold" email override.
 * Used for "Order Received (Customer)" when order is placed and set to on-hold.
 */
class CustomerOnHoldOrder extends \WC_Email_Customer_On_Hold_Order {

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

        // Keep original Woo email ID/settings.
        $this->id = 'customer_on_hold_order';
    }

    /**
     * Prevent Woo from wrapping message.
     */
    public function get_content(): string {
        return $this->get_content_html();
    }

    public function get_content_html(): string {
        $order = $this->object;
        if ( ! ( $order instanceof \WC_Order ) ) {
            return parent::get_content_html();
        }

        $ctx  = $this->ctx_builder->build( $order, $this );
        $html = $this->renderer->render_html( TemplateKey::WOO_ORDER_RECEIVED_CUSTOMER, $ctx );

        return $html !== '' ? $html : parent::get_content_html();
    }


    public function get_content_plain(): string {
        $order = $this->object;
        if ( ! ( $order instanceof \WC_Order ) ) {
            return parent::get_content_plain();
        }

        $ctx   = $this->ctx_builder->build( $order, $this );
        $plain = $this->renderer->render_plain( TemplateKey::WOO_ORDER_RECEIVED_CUSTOMER, $ctx );

        return $plain !== '' ? $plain : parent::get_content_plain();
    }


    public function get_subject(): string {
        $order = $this->object;
        if ( ! ( $order instanceof \WC_Order ) ) {
            return parent::get_subject();
        }

        $ctx = $this->ctx_builder->build( $order, $this );
        $s   = $this->renderer->render_subject( TemplateKey::WOO_ORDER_RECEIVED_CUSTOMER, $ctx );

        return $s !== '' ? $s : parent::get_subject();
    }

    public function get_heading(): string {
        $order = $this->object;
        if ( ! ( $order instanceof \WC_Order ) ) {
            return parent::get_heading();
        }

        $ctx = $this->ctx_builder->build( $order, $this );
        $h   = $this->renderer->render_heading( TemplateKey::WOO_ORDER_RECEIVED_CUSTOMER, $ctx );

        return $h !== '' ? $h : parent::get_heading();
    }


}
