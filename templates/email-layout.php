<?php 
$image_base_name = str_replace(['.', '_'], '-', $template_key);
$image_file = $image_base_name . '.png';
$image_path = MYOB_EMAIL_TEMPLATES_DIR . 'assets/images/MYOB-' . $image_file;
$image_url  = MYOB_EMAIL_TEMPLATES_URL . 'assets/images/MYOB-' . $image_file;
$site_domain = parse_url( home_url(), PHP_URL_HOST );
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body, table, td, div, p, a { font-family: 'Inter', Arial, sans-serif !important; }
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
        a { color: #7B14EF; text-decoration: underline; }
        .wrapper { width: 100%; table-layout: fixed; background-color: #f4f4f4; padding-bottom: 40px; }
        .main { background-color: #ffffff; margin: 0 auto; width: 100%; max-width: 600px; border-spacing: 0; font-family: sans-serif; color: #666666; }
        .content { padding: 0px 43px 10px 43px; font-size: 15px; line-height: 1.6; }
        
        h1 { color: #000; font-size: 20px; margin: 27px 0 0 0; }
        h2 { color: #000; font-size: 20px; margin: 27px 0 0 0; }
        h3 { color: #000; font-size: 20px; margin: 27px 0 0 0; }
        p { margin-bottom: 0; font-size: 15px; }
        hr { border: 0; border-top: 1px solid #8A8A8A; }
        .header { background-color: #7B14EF; color: #FFFFFF; }
        .content-bottom { padding: 0 43px; }
        .content-bottom-table { background-color: #ffffff; margin: 0 auto; width: 100%; }
        .line-purple { background-color: #7B14EF; height: 2px; }
        .content-bottom-text { padding: 36px 0;}

        .footer { background-color: #000000; color: #FFFFFF; }
        .footer-top { padding: 30px 43px; color: #FFFFFF; }
        .footer-top-tab { width: 100%; }
        .footer-menu { text-align: right; }
        .footer-menu a { color: #FFFFFF; font-size: 13px; }
        .footer-bottom { padding: 10px 43px 30px 43px; font-size: 11px; }
        
    </style>
</head>
<body>
    <center class="wrapper">
        <table class="main" align="center">
            <tr>
                <td class="header">
                    <?php $logo_header_url = MYOB_EMAIL_TEMPLATES_URL . 'assets/images/MYOB-logo-email-header.png'; ?>
                    <a href="<?php echo esc_url( home_url() ); ?>" target="_blank">
                        <img src="<?php echo esc_url( $logo_header_url ); ?>" 
                            alt="MYOB Logo" 
                            style="display: block; border: 0; width: 100%; height: auto;">
                    </a>
                </td>
            </tr>
            <tr>
                <td class="header">
                    <a href="<?php echo esc_url( home_url() ); ?>" target="_blank">
                        <img src="<?php echo esc_url( $image_url ); ?>" alt="MYOB Begin" style="display: block; border: 0; width: 100%; height: auto;">
                    </a>
                </td>
            </tr>
            <tr>
                <td class="content">
                    {{content}}
                </td>
            </tr>
            <?php if(false): // $template_key === 'woo.order_completed.customer' ?>
            <tr>
                <td class="content">
                    <img src="<?php echo esc_url( MYOB_EMAIL_TEMPLATES_URL . 'assets/images/MYOB-woo-order-completed-customer-image.png' ); ?>" alt="MYOB Begin" style="display: block; border: 0; width: 100%; height: auto;">
                </td>
            <tr>
            <?php endif; ?>
            <tr>
                <td class="content-bottom">
                    <table class="content-bottom-table">
                        <tr>
                            <td class="line-purple"></td>
                        </tr>
                        <tr>
                            <td class="content-bottom-text">
                                <?php $domain = parse_url(home_url(), PHP_URL_HOST); ?>
                                Happy shopping <a href="<?php echo esc_url( home_url() ); ?>" target="_blank"><?php echo $domain; ?></a>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr class="footer">
                <td class="footer-top">
                    <table class="footer-top-tab">
                        <tr>
                            <td>
                                <?php $logo_footer_url = MYOB_EMAIL_TEMPLATES_URL . 'assets/images/MYOB-logo-email-footer.png'; ?>
                                <a href="<?php echo esc_url( home_url() ); ?>" target="_blank">
                                    <img src="<?php echo esc_url(  $logo_footer_url ); ?>" 
                                        alt="MYOB Logo" 
                                        style="display: block; border: 0; width: 86px; height: auto;">
                                </a>
                            </td>
                            <td class="footer-menu">
                                <a href="<?php echo esc_url( home_url( '/faq/' ) ); ?>" target="_blank">FAQ</a>&nbsp;&nbsp;&nbsp;&nbsp;
                                <a href="<?php echo esc_url( home_url( '/faq/#first-question' ) ); ?>" target="_blank">Contact</a>&nbsp;&nbsp;&nbsp;&nbsp;
                                <a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>" target="_blank">Privacy Policy</a>&nbsp;&nbsp;&nbsp;&nbsp;
                                <a href="<?php echo esc_url( home_url( '/terms/' ) ); ?>" target="_blank">Terms</a>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr class="footer">
                <td class="footer-bottom">
                    &copy; <?php echo date('Y'); ?> MYOB Australia Pty Ltd. Level 3, 168 Cremorne St, Cremorne, VIC 3121. All rights reserved.
                </td>
            </tr>
        </table>
    </center>
</body>
</html>