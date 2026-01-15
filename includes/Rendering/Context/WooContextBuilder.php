<?php
namespace MYOB_Email_Templates\Rendering\Context;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class WooContextBuilder {

    /**
     * @return array<string, mixed>
     */
    public function build( \WC_Order $order, ?\WC_Email $email = null ): array {
        $user = null;
        $uid  = (int) $order->get_user_id();
        if ( $uid > 0 ) {
            $user = get_user_by( 'id', $uid );
        }

        return array(
            'order' => $order,
            'user'  => $user,
            'email' => $email,
        );
    }
}
