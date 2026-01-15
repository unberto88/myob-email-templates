<?php
namespace MYOB_Email_Templates\Rendering;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PlaceholderRenderer {

    private PlaceholderRegistry $registry;

    public function __construct( PlaceholderRegistry $registry ) {
        $this->registry = $registry;
    }

    /**
     * Replace placeholders like [customer_name] with values from context.
     *
     * @param array<string, mixed> $context
     */
    public function render( string $html, array $context ): string {
        return (string) preg_replace_callback(
            '/\[([a-zA-Z0-9_\-]+)\]/',
            function( array $m ) use ( $context ): string {
                $key = (string) $m[1];
                // Unknown placeholders remain empty to avoid leaking raw tokens.
                $val = $this->registry->resolve( $key, $context );
                return $val;
            },
            $html
        );
    }
}
