<?php
namespace MYOB_Email_Templates\Rendering;

use MYOB_Email_Templates\Storage\TemplateRepository;
use MYOB_Email_Templates\PostTypes\EmailTemplateCPT;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class TemplateRenderer {

    private TemplateRepository $repo;
    private PlaceholderRenderer $placeholders;

    /** @var array<string, string> */
    private array $fallback_map = array(
        'woo.order_received.customer' => 'templates/woo/order-received.php',
    );

    public function __construct( TemplateRepository $repo, PlaceholderRenderer $placeholders ) {
        $this->repo = $repo;
        $this->placeholders = $placeholders;
    }


//    public function render_html( string $template_key, array $context ): string {
//         $post = $this->repo->find_by_key( $template_key );

//         if ( $post instanceof \WP_Post && $this->repo->is_enabled( $post->ID ) ) {
//             $raw = (string) $post->post_content;

//             if ( trim( $raw ) !== '' ) {
//                 $raw = wpautop( $raw );
//                 return $this->placeholders->render( $raw, $context );
//             }
//         }
//         return '';
//     }



    public function render_html( string $template_key, array $context ): string {
        // We use the repository object ($this->repo) exactly as in your original function
        $post = $this->repo->find_by_key( $template_key );

        if ( $post instanceof \WP_Post && $this->repo->is_enabled( $post->ID ) ) {
            $raw = (string) $post->post_content;

            if ( trim( $raw ) !== '' ) {
                // Standard WP function to wrap line breaks in <p> tags
                $raw = wpautop( $raw );
                
                // Render placeholders using your existing renderer
                $content = $this->placeholders->render( $raw, $context );

                // Wrap the result in a global layout
                return $this->wrap_in_layout( $content, $template_key );
            }
        }
        return '';
    }

    private function wrap_in_layout( string $content, string $template_key ): string {
        // The path is calculated relative to this file's location
        $layout_path = MYOB_EMAIL_TEMPLATES_DIR . 'templates/email-layout.php';

        if ( ! file_exists( $layout_path ) ) {
            error_log( "MYOB Debug: wrap_in_layout - file now found ".$layout_path  );
            return $content;
        }

        // Using output buffering to include the PHP template file
        ob_start();
        include $layout_path;
        $layout = ob_get_clean();

        // Replace our custom tag with the actual rendered content
        return str_replace( '{{content}}', $content, $layout );
    }

    public function render_plain( string $template_key, array $context ): string {
        $html = $this->render_html( $template_key, $context );
        $plain = wp_strip_all_tags( $html );
        $plain = html_entity_decode( $plain, ENT_QUOTES, get_bloginfo( 'charset' ) ?: 'UTF-8' );
        return trim( $plain );
    }



    public function render_subject( string $template_key, array $context ): string {
        $post = $this->repo->find_by_key( $template_key );

        if ( $post instanceof \WP_Post && $this->repo->is_enabled( $post->ID ) ) {
            $raw = $this->repo->subject_override( (int) $post->ID );
            $raw = trim( (string) $raw );
            if ( $raw !== '' ) {
                return trim( $this->placeholders->render( $raw, $context ) );
            }
        }

        return '';
    }


    public function render_heading( string $template_key, array $context ): string {
        $post = $this->repo->find_by_key( $template_key );

        if ( $post instanceof \WP_Post && $this->repo->is_enabled( $post->ID ) ) {
            $raw = $this->repo->heading_override( (int) $post->ID );
            $raw = trim( (string) $raw );
            if ( $raw !== '' ) {
                return trim( $this->placeholders->render( $raw, $context ) );
            }
        }

        return '';
    }

    private function render_php_template( string $abs_path, array $context ): string {
        ob_start();
        // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
        extract( $context, EXTR_SKIP );
        include $abs_path;
        return (string) ob_get_clean();
    }
}
