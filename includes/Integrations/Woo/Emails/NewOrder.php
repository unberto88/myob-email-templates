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

if ( ! class_exists( 'WC_Email_New_Order' ) ) {
    return;
}

class NewOrder extends \WC_Email_New_Order {

    private TemplateRenderer $renderer;
    private WooContextBuilder $ctx_builder;

    public function __construct() {
        error_log('MYOB: NewOrder override constructed');

        parent::__construct();

        $registry = new PlaceholderRegistry();
        $this->renderer = new TemplateRenderer(
            new TemplateRepository(),
            new PlaceholderRenderer( $registry )
        );
        $this->ctx_builder = new WooContextBuilder();

        // Keep original Woo email ID/settings.
        $this->id = 'new_order';
    }

    /**
     * Prevent Woo from wrapping message.
     */
    public function get_content(): string {
        return $this->get_content_html();
    }

    /**
     * Compute recipients: all users with role shop_manager and matching company meta.
     * Falls back to parent recipients if company/manager not found.
     */
    public function get_recipient(): string {
        error_log('MYOB: get_recipient started');
        $order = $this->object;
        if ( ! ( $order instanceof \WC_Order ) ) {
            return parent::get_recipient();
        }

        $company_id = (int) $order->get_meta( \MYOB_Shop::META_ORDER_COMPANY_ID, true );
        if ( $company_id <= 0 ) {
            return parent::get_recipient();
        }

        $q = new \WP_User_Query( array(
            'role'   => 'shop_manager',
            'fields' => array( 'user_email' ),
            'meta_query' => array(
                array(
                    'key'     => \MYOB_Shop::USER_META_COMPANIES, // ca_companies
                    'value'   => (string) $company_id,
                    'compare' => '=',
                ),
            ),
        ) );

        $emails = array();
        foreach ( (array) $q->get_results() as $email ) {
            $email = is_string( $email ) ? trim( $email ) : '';
            if ( $email && is_email( $email ) ) {
                $emails[] = $email;
            }
        }
        $emails = array_values( array_unique( $emails ) );

        return ! empty( $emails ) ? implode( ',', $emails ) : parent::get_recipient();
    }

    public function get_subject(): string {
        $order = $this->object;
        if ( ! ( $order instanceof \WC_Order ) ) {
            return parent::get_subject();
        }

        $ctx = $this->ctx_builder->build( $order, $this );
        $s   = $this->renderer->render_subject( TemplateKey::WOO_ORDER_RECEIVED_MANAGER, $ctx );

        return $s !== '' ? $s : parent::get_subject();
    }

    public function get_heading(): string {
        $order = $this->object;
        if ( ! ( $order instanceof \WC_Order ) ) {
            return parent::get_heading();
        }

        $ctx = $this->ctx_builder->build( $order, $this );
        $h   = $this->renderer->render_heading( TemplateKey::WOO_ORDER_RECEIVED_MANAGER, $ctx );

        return $h !== '' ? $h : parent::get_heading();
    }

    public function get_content_html(): string {
        $order = $this->object;
        if ( ! ( $order instanceof \WC_Order ) ) {
            return parent::get_content_html();
        }

        $ctx  = $this->ctx_builder->build( $order, $this );
        $html = $this->renderer->render_html( TemplateKey::WOO_ORDER_RECEIVED_MANAGER, $ctx );

        return $html !== '' ? $html : parent::get_content_html();
    }

    public function get_content_plain(): string {
        $order = $this->object;
        if ( ! ( $order instanceof \WC_Order ) ) {
            return parent::get_content_plain();
        }

        $ctx   = $this->ctx_builder->build( $order, $this );
        $plain = $this->renderer->render_plain( TemplateKey::WOO_ORDER_RECEIVED_MANAGER, $ctx );

        return $plain !== '' ? $plain : parent::get_content_plain();
    }

    // public function trigger( $order_id, $order = false ) {
    //     error_log('MYOB: trigger started');
    //     $order_id = (int) $order_id;
    //     if ( $order_id <= 0 ) {
    //         return;
    //     }

    //     $order = $order instanceof \WC_Order ? $order : wc_get_order( $order_id );
    //     if ( ! $order ) {
    //         return;
    //     }

    //     $company_id = (int) $order->get_meta( \MYOB_Shop::META_ORDER_COMPANY_ID, true );

    //     $emails = array();

    //     if ( $company_id > 0 ) {
           
    //         $args = array(
    //             'role'       => 'shop_manager',
    //             'fields'       => array( 'user_email' ),
    //             'meta_query' => array(
    //                 array(
    //                     'key'     => \MYOB_Shop::USER_META_COMPANIES,
    //                     'value'   => (int) $company_id,
    //                     'compare' => 'LIKE',
    //                 ),
    //             ),
    //         );

    //         $user_query = new \WP_User_Query( $args );
    //         $users = $user_query->get_results();

    //         $emails = array();

    //         foreach ( $users as $user ) {
    //             $email = is_string( $user->user_email ) ? trim( $user->user_email ) : '';
    //             if ( $email && is_email( $email ) ) {
    //                 $emails[] = $email;
    //             }
    //         }

    //         $emails = array_values( array_unique( $emails ) );
    //     }
    //     error_log('MYOB: NewOrder recipient=' . implode( ',', $emails ));

    //     // Fallback to default recipients if not found.
    //     $this->recipient = ! empty( $emails ) ? implode( ',', $emails ) : $this->recipient;

    //     error_log('MYOB: NewOrder recipient=' . (string) $this->recipient . ' company_id=' . $company_id);

    //     parent::trigger( $order_id, $order );
    // }

    // public function trigger( $order_id, $order = false ) {
    //     if ( $order_id && ! is_a( $order, '\WC_Order' ) ) {
    //         $order = wc_get_order( $order_id );
    //     }

    //     if ( is_a( $order, '\WC_Order' ) ) {
    //         // 1. Get company ID from order meta
    //         $company_id = (int) $order->get_meta( \MYOB_Shop::META_ORDER_COMPANY_ID, true );

    //         if ( $company_id ) {
    //             $manager_emails = $this->get_managers_by_company( $company_id );
    //             if ( ! empty( $manager_emails ) ) {
    //                 // Store managers in a temporary property to use in the filter
    //                 $this->custom_managers_list = implode( ',', $manager_emails );

    //                 error_log('MYOB: NewOrder recipient=' . (string) $this->custom_managers_list . ' company_id=' . $company_id);

    //                 // Add a high priority filter to override the recipient
    //                 add_filter( 'woocommerce_email_recipient_new_order', array( $this, 'set_dynamic_recipient' ), 999, 2 );
    //             }
    //         }
    //     }

        

    //     // Call parent trigger to send the email to our new recipients
    //     parent::trigger( $order_id, $order );
        
    //     // Clean up: remove the filter so it doesn't affect other emails in the same request
    //     remove_filter( 'woocommerce_email_recipient_new_order', array( $this, 'set_dynamic_recipient' ), 999 );
    // }

    private function get_managers_by_company( $company_id ) {
        $user_query = new \WP_User_Query( array(
            'role'       => 'shop_manager',
            'fields'     => 'user_email',
            'meta_query' => array(
                array(
                    'key'     => \MYOB_Shop::USER_META_COMPANIES,
                    'value'   => $company_id,
                    'compare' => 'LIKE',
                ),
            ),
        ) );

        return $user_query->get_results();
    }
    
    // public function set_dynamic_recipient( $recipient, $order ) {
    //     error_log('Final Filter Recipient: ' . $this->custom_managers_list);
    //     return ! empty( $this->custom_managers_list ) ? $this->custom_managers_list : $recipient;
    // }


    public function trigger( $order_id, $order = false ) {
        if ( $order_id && ! is_a( $order, '\WC_Order' ) ) {
            $order = wc_get_order( $order_id );
        }

        if ( is_a( $order, '\WC_Order' ) ) {
            $company_id = (int) $order->get_meta( \MYOB_Shop::META_ORDER_COMPANY_ID, true );
            if ( $company_id ) {
                $manager_emails = $this->get_managers_by_company( $company_id );
                if ( ! empty( $manager_emails ) ) {
                    // 1. Force the property directly
                    $this->recipient = implode( ',', $manager_emails );
                    $this->custom_managers_list = $this->recipient;
                    
                    // 2. Enable the email if it was disabled in Woo settings
                    $this->enabled = 'yes'; 

                    error_log('MYOB: NewOrder trigger - forcing recipient: ' . $this->recipient);
                }
            }
        }

        // Use a very low priority for the filter
        add_filter( 'woocommerce_email_recipient_new_order', array( $this, 'set_dynamic_recipient' ), 10, 2 );

        parent::trigger( $order_id, $order );
        
        remove_filter( 'woocommerce_email_recipient_new_order', array( $this, 'set_dynamic_recipient' ), 10 );
    }

    public function set_dynamic_recipient( $recipient, $order ) {
        // If we have our custom recipient set in the property, use it
        return ! empty( $this->recipient ) ? $this->recipient : $recipient;
    }



}
