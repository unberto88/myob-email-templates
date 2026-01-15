<?php
namespace MYOB_Email_Templates\Mail;

use MYOB_Email_Templates\Log\MailLog;

if ( ! defined('ABSPATH') ) exit;

final class Mailer {

    /**
     * @param string[] $headers
     */
    public static function send(
        string $to,
        string $subject,
        string $html,
        array $headers = array(),
        bool $force_from = true,
        ?string $template_key = null,
        int $order_id = 0
    ): bool {
        if ( ! is_email($to) ) {
            MailLog::add([
                'to' => $to,
                'subject' => $subject,
                'ok' => false,
                'template_key' => $template_key,
                'order_id' => $order_id,
                'error' => 'Invalid recipient email',
            ]);
            return false;
        }

        $headers = self::ensure_html_headers($headers);

        $ok = false;
        $ok = (bool) wp_mail($to, $subject, $html, $headers);

        // if ( ! $force_from ) {
        //     $ok = (bool) wp_mail($to, $subject, $html, $headers);
        // } else {
        //     $ok = (bool) self::with_forced_from(function () use ($to, $subject, $html, $headers) {
        //         return (bool) wp_mail($to, $subject, $html, $headers);
        //     });
        // }

        MailLog::add([
            'to' => $to,
            'subject' => $subject,
            'ok' => $ok,
            'template_key' => $template_key,
            'order_id' => $order_id,
        ]);

        return $ok;
    }


    /**
     * @param string[] $headers
     * @return string[]
     */
    private static function ensure_html_headers(array $headers): array {
        foreach ($headers as $h) {
            if (stripos((string)$h, 'content-type:') === 0) {
                return $headers;
            }
        }
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
        return $headers;
    }

    private static function with_forced_from(callable $fn): bool {
        // Only force on local to avoid interfering with production SMTP plugins.
        $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
        $is_local = in_array($host, array('localhost', '127.0.0.1'), true);

        if ( ! $is_local ) {
            return (bool) $fn();
        }

        $from_filter = function ($from) {
            $admin = get_option('admin_email');
            return is_email($admin) ? $admin : $from;
        };

        $from_name_filter = function ($name) {
            return get_bloginfo('name') ?: $name;
        };

        add_filter('wp_mail_from', $from_filter, 20);
        add_filter('wp_mail_from_name', $from_name_filter, 20);

        try {
            return (bool) $fn();
        } finally {
            remove_filter('wp_mail_from', $from_filter, 20);
            remove_filter('wp_mail_from_name', $from_name_filter, 20);
        }
    }
}
