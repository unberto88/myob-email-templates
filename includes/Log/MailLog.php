<?php
namespace MYOB_Email_Templates\Log;

if (!defined('ABSPATH')) exit;

final class MailLog {

    /**
     * @param array<string,mixed> $data
     */
    public static function add(array $data): void {
        $payload = array_merge(array(
            'ts' => gmdate('c'),
        ), $data);

        error_log('MYOB_MAIL: ' . wp_json_encode($payload));
    }
}
