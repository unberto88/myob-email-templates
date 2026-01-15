<?php
namespace MYOB_Email_Templates\Domain;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class TemplateKey {
    public const WOO_ORDER_RECEIVED_CUSTOMER = 'woo.order_received.customer';
    public const WOO_ORDER_RECEIVED_MANAGER  = 'woo.order_received.manager';
    public const WOO_ORDER_APPROVED_CUSTOMER = 'woo.order_approved.customer';
    public const WOO_ORDER_REJECTED_CUSTOMER = 'woo.order_rejected.customer';
    public const WOO_ORDER_ON_THE_WAY_CUSTOMER = 'woo.order_on_the_way.customer';
    public const WOO_ORDER_ARRIVED_CUSTOMER  = 'woo.order_arrived.customer';
    public const WOO_ORDER_ARRIVED_MANAGER   = 'woo.order_arrived.manager';

    public const WP_ACCOUNT_CREATED_USER = 'wp.account_created.user';
    public const NEW_USER_CREATED = 'user.new_account';
    public const USER_PASSWORD_RESET = 'user.password_reset';
    public const WOO_ORDER_APPROVED_MANAGER = 'woo.order_approved.manager';
    public const WOO_ORDER_REJECTED_MANAGER = 'woo.order_rejected.manager';
    public const WOO_ORDER_COMPLETED_CUSTOMER = 'woo.order_completed.customer';
    public const WOO_ORDER_APPROVED_FULFILLMENT = 'woo.order_approved.fulfillment';
}
