<?php
namespace MYOB_Email_Templates\Storage;

use MYOB_Email_Templates\PostTypes\EmailTemplateCPT;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class TemplateRepository {

    public function find_by_key( string $template_key ): ?\WP_Post {
        $q = new \WP_Query(
            array(
                'post_type'      => EmailTemplateCPT::POST_TYPE,
                'post_status'    => array( 'publish', 'draft' ),
                'posts_per_page' => 1,
                'meta_query'     => array(
                    array(
                        'key'   => EmailTemplateCPT::META_TEMPLATE_KEY,
                        'value' => $template_key,
                    ),
                ),
            )
        );

        if ( empty( $q->posts ) ) {
            return null;
        }

        return $q->posts[0] instanceof \WP_Post ? $q->posts[0] : null;
    }

    public function is_enabled( int $post_id ): bool {
        $enabled = (string) get_post_meta( $post_id, EmailTemplateCPT::META_ENABLED, true );
        return $enabled !== '0';
    }

    public function subject_override( int $post_id ): string {
        return (string) get_post_meta( $post_id, EmailTemplateCPT::META_SUBJECT, true );
    }

    public function heading_override( int $post_id ): string {
        return (string) get_post_meta( $post_id, EmailTemplateCPT::META_HEADING, true );
    }
}
