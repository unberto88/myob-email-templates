<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** @var WC_Order $order */

if ( ! ( $order instanceof WC_Order ) ) {
    return;
}

echo '<h2>' . esc_html__( 'Order received', 'myob-email-templates' ) . '</h2>';
echo '<p>' . esc_html__( 'Hi', 'myob-email-templates' ) . ' ' . esc_html( $order->get_billing_first_name() ) . ',</p>';

echo '<p>';
echo sprintf(
    esc_html__( 'Thanks for your order #%s.', 'myob-email-templates' ),
    esc_html( $order->get_order_number() )
);
echo '</p>';

echo '<h3>' . esc_html__( 'Order summary', 'myob-email-templates' ) . '</h3>';

echo '<ul>';
foreach ( $order->get_items() as $item ) {
    if ( ! $item instanceof WC_Order_Item_Product ) {
        continue;
    }
    echo '<li>' . esc_html( $item->get_name() ) . ' × ' . esc_html( (string) $item->get_quantity() ) . '</li>';
}
echo '</ul>';

echo '<p><strong>' . esc_html__( 'Order total:', 'myob-email-templates' ) . '</strong> ' . wp_kses_post( $order->get_formatted_order_total() ) . '</p>';

$addr = $order->get_formatted_shipping_address();
$addr = $addr ? $addr : $order->get_formatted_billing_address();

echo '<h3>' . esc_html__( 'Delivery address', 'myob-email-templates' ) . '</h3>';
echo '<p>' . nl2br( esc_html( wp_strip_all_tags( (string) $addr ) ) ) . '</p>';

echo '<p>' . esc_html__( 'Thanks for shopping with us!', 'myob-email-templates' ) . '</p>';
