<?php
namespace MYOB_Email_Templates\Rendering;

use MYOB_Email_Templates\PostTypes\EmailTemplateCPT;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PlaceholderRegistry {

    public const SUPPORT_EMAIL = 'myobstore@sendjolly.com.au';

    /** @var array<string, callable> */
    private array $map = array();

    public function __construct() {
        $this->register_defaults();
    }

    public function register( string $key, callable $resolver ): void {
        $this->map[ $key ] = $resolver;
    }

    public function has( string $key ): bool {
        return isset( $this->map[ $key ] );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function resolve( string $key, array $context ): string {
        if ( ! $this->has( $key ) ) {
            return '';
        }

        $val = call_user_func( $this->map[ $key ], $context );
        return is_string( $val ) ? $val : (string) $val;
    }

    private function register_defaults(): void {

        $this->register( 'email_heading', function( array $ctx ): string {
            $email = $ctx['email'] ?? null;
            if ( $email instanceof \WC_Email ) {
                return (string) $email->get_heading();
            }
            return 'Notification'; // Default for tests
        });

        $this->register('user_name', function(array $ctx): string {
            $user = $ctx['user'] ?? null;
            if ($user instanceof \WP_User) {
                return (string) $user->display_name;
            }
            return '';
        });

        $this->register('login', function(array $ctx): string {
            $user = $ctx['user'] ?? null;
            if ($user instanceof \WP_User) {
                return (string) $user->user_login;
            }
            return '';
        });

        $this->register( 'user_email', function( array $ctx ): string {
            $user = $ctx['user'] ?? null;
            if ( $user instanceof \WP_User ) {
                return $user->user_email;
            }
            
            $order = $ctx['order'] ?? null;
            if ( $order instanceof \WC_Order ) {
                return $order->get_billing_email();
            }

            return '';
        });

        $this->register( 'login_url', function( array $ctx ): string {
            return esc_url( home_url( '/login/' ) );
        });

        $this->register( 'wp_set_password_url', function( array $ctx ): string {
            $user = $ctx['user'] ?? null;
            if ( ! $user instanceof \WP_User ) {
                return '';
            }

            // Check if we already have a generated key in context
            $key = $ctx['password_reset_key'] ?? '';

            // If no key in context, generate a new one
            if ( empty( $key ) ) {
                $key = get_password_reset_key( $user );
            }

            if ( is_wp_error( $key ) ) {
                return '';
            }

            // Build the URL
            return network_site_url( 
                "wp-login.php?action=rp&key=$key&login=" . rawurlencode( $user->user_login ), 
                'login' 
            );
        });

        $this->register( 'set_password_url', function( array $ctx ): string {
            $user = $ctx['user'] ?? null;
            if ( ! $user instanceof \WP_User ) {
                return '';
            }

            // Get existing key from context or generate new one
            $key = $ctx['password_reset_key'] ?? '';
            if ( empty( $key ) ) {
                $key = get_password_reset_key( $user );
            }

            if ( is_wp_error( $key ) ) {
                return '';
            }

            // WooCommerce reset password endpoint
            $basename = wc_get_endpoint_url( 'lost-password', '', wc_get_page_permalink( 'myaccount' ) );
            
            // Building the URL with WC-specific parameters
            return add_query_arg( 
                [
                    'show-reset-form' => 'true',
                    'action'          => 'rp',
                    'key'             => $key,
                    'login'           => rawurlencode( $user->user_login )
                ], 
                $basename 
            );
        });

        $this->register( 'user_display_name', function( array $ctx ): string {
            $user = $ctx['user'] ?? null;
            return $user instanceof \WP_User ? $user->display_name : '';
        });

        $this->register( 'customer_name', function( array $ctx ): string {
            $order = $ctx['order'] ?? null;
            if ( $order instanceof \WC_Order ) {
                $name = trim( (string) $order->get_billing_first_name() );
                if ( $name !== '' ) return $name;
                $name = trim( (string) $order->get_billing_last_name() );
                if ( $name !== '' ) return $name;
            }
            $user = $ctx['user'] ?? null;
            if ( $user instanceof \WP_User ) {
                return (string) $user->display_name;
            }
            return '';
        });

        $this->register( 'order_number', function( array $ctx ): string {
            $order = $ctx['order'] ?? null;
            return ( $order instanceof \WC_Order ) ? (string) $order->get_order_number() : '';
        });

        $this->register( 'order_date', function( array $ctx ): string {
            $order = $ctx['order'] ?? null;
            if ( ! ( $order instanceof \WC_Order ) ) return '';
            $dt = $order->get_date_created();
            if ( ! $dt ) return '';
            return wc_format_datetime( $dt );
        });

        $this->register( 'order_total', function( array $ctx ): string {
            $order = $ctx['order'] ?? null;
            if ( ! ( $order instanceof \WC_Order ) ) return '';

            $subtotal = $order->get_subtotal();
            
            $shipping_cost = $order->get_meta( \MYOB_Shop::META_SHIPPING_COST, true );
            
            $total = $order->get_total();

            $shipping_row = '';
            if ( ! empty( $shipping_cost ) && (float) $shipping_cost > 0 ) {
                $shipping_row = '
                <tr>
                    <td style="text-align: right; color: #484848;">Shipping</td>
                    <td style="text-align: right;">' . wp_kses_post( wc_price( $shipping_cost ) ) . '</td>
                </tr>';
            }

            return '
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding: 8px 0px;">
                <tr>
                    <td style="text-align: right; color: #484848;">Subtotal</td>
                    <td style="text-align: right; width: 100px;">' . wp_kses_post( wc_price( $subtotal ) ) . '</td>
                </tr>
                ' . $shipping_row . '
                <tr>
                    <td style="text-align: right; font-weight: bold; color: #000;">Total</td>
                    <td style="text-align: right; font-weight: bold; color: #000;">' . wp_kses_post( wc_price( $total ) ) . '</td>
                </tr>
            </table>';
        });

        $this->register( 'delivery_address', function( array $ctx ): string {
            $order = $ctx['order'] ?? null;
            if ( ! ( $order instanceof \WC_Order ) ) return '';

            $address_data = $order->get_address( 'shipping' );
            
            if ( empty( $address_data['address_1'] ) ) {
                $address_data = $order->get_address( 'billing' );
            }

            $items = array_filter([
                $address_data['first_name'] . ' ' . $address_data['last_name'],
                $address_data['company'] ?? '',
                $address_data['address_1'],
                $address_data['address_2'] ?? '',
                $address_data['city'],
                $address_data['state'],
                $address_data['postcode'],
            ]);

            return implode( '<br>', array_map( 'esc_html', $items ) );
        });

        $this->register( 'order_review_link', function( array $ctx ): string {
            $order = $ctx['order'] ?? null;
            if ( ! ( $order instanceof \WC_Order ) ) {
                error_log("MYOB Debug: order_review_link EMpry order.");
                return '';
            }
            $order_id = $order->get_id();
            // $admin_orders_url = admin_url( 'admin.php?page=myob-team-orders' );
            // $login_url = site_url( '/login/?redirect_to=' . rawurlencode( $admin_orders_url ) );
            $login_url = site_url( '/wp-admin/admin.php?page=myob-team-orders' );
            return '<a href="' . esc_url( $login_url ) . '" style="color: #7B14EF; text-decoration: underline;">Review Order #' . esc_html( $order_id ) . '</a>';
        });

        $this->register( 'support_email', function(): string {
            $email = self::SUPPORT_EMAIL;
            return '<a href="mailto:' . esc_attr( $email ) . '" style="color: #7B14EF; text-decoration: none;">' . esc_html( $email ) . '</a>';
        });

        $this->register( 'manager_name', function( array $ctx ): string {
            $order = $ctx['order'] ?? null;
            if ( ! ( $order instanceof \WC_Order ) ) return '';

            // $manager_id = $order->get_meta('_myob_status_changed_by', true);
            $manager_id = $order->get_meta( EmailTemplateCPT::META_ORDER_STATUS_MODIFIED_BY, true );
            if ( ! $manager_id ) return 'Management'; // Fallback

            $user = get_userdata( (int) $manager_id );
            return $user ? $user->display_name : 'Management';
        });

        

        $this->register( 'order_summary', function( array $ctx ): string {
            $order = $ctx['order'] ?? null;
            if ( ! ( $order instanceof \WC_Order ) ) {
                return '';
            }

            $rows = '';
            foreach ( $order->get_items() as $item ) {
                if ( ! $item instanceof \WC_Order_Item_Product ) {
                    continue;
                }

                $product = $item->get_product();
                $qty     = (int) $item->get_quantity();
                $total   = $order->get_formatted_line_subtotal( $item );

                // 1. Image handling with vertical proportions
                $image_id = $product ? $product->get_image_id() : $item->get_product_id();
                $image_url = wp_get_attachment_image_url( $image_id, [300, 400] ) ?: wc_placeholder_img_src();

                // 2. Name and Meta Data cleanup
                $item_name = $product ? $product->get_name() : $item->get_name();
                $meta_html = '';
                
                $formatted_meta = $item->get_all_formatted_meta_data('');
                if ( ! empty( $formatted_meta ) ) {
                    $meta_list = [];
                    foreach ( $formatted_meta as $meta ) {
                        // Filter out system fields (starting with _)
                        if ( str_starts_with( $meta->key, '_' ) ) {
                            continue;
                        }
                        // Strip tags to remove <p> or other wrappers
                        $meta_list[] = $meta->display_key . ': ' . strip_tags( $meta->display_value );
                    }
                    if ( ! empty( $meta_list ) ) {
                        $meta_html = '<div style="font-size:14px; color:#777; margin-top:4px;">' 
                                . esc_html( implode( ', ', $meta_list ) ) 
                                . '</div>';
                    }
                }

                // 3. Row Construction
                $rows .= '<tr>'
                    // Forced width 83px for the image to match 83x106 proportions
                    . '<td style="padding: 15px 0; width: 83px; vertical-align: top;">'
                    . '<img src="' . esc_url( $image_url ) . '" width="83" style="width:83px; height:auto; border-radius:8px; display:block;" alt="' . esc_attr( $item_name ) . '">'
                    . '</td>'
                    
                    // Info Cell
                    . '<td style="padding: 15px 15px; vertical-align: top;">'
                    . '<div style="font-weight:bold; color:#000; line-height:1.2;">' . esc_html( $item_name ) . '</div>'
                    . $meta_html
                    . '</td>'
                    
                    // Quantity Cell (muted color)
                    . '<td style="padding: 15px 10px; vertical-align: top; text-align: right; width: 50px; font-weight:normal; color:#666666;">'
                    . 'x' . $qty
                    . '</td>'
                    
                    // Total Cell
                    . '<td style="padding: 15px 0; vertical-align: top; text-align: right; width: 100px; font-weight:bold; color:#000;">'
                    . wp_kses_post( $total )
                    . '</td>'
                    . '</tr>';
            }

            if ( $rows === '' ) {
                return '';
            }

            return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse; font-family: sans-serif;">'
                . '<tbody>' . $rows . '</tbody>'
                . '</table>';
        });
    }
}
