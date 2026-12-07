<?php
/**
 * Full-screen landing page: the event form on its own, with no site header, menu or footer.
 * wp_head()/wp_footer() still run so the site's analytics, SEO and cookie plugins keep working.
 */
if (!defined('ABSPATH')) exit;
$f = isset($GLOBALS['mbs_ef_landing_form']) ? $GLOBALS['mbs_ef_landing_form'] : mbs_ef_defaults();
$bg = mbs_ef_clean_hex($f['c_page'], '#eef2f7');
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<?php wp_head(); ?>
<style>html,body{margin:0!important;padding:0!important;background:<?php echo esc_html($bg); ?>!important;}body.mbs-ef-landing{min-height:100vh;}</style>
</head>
<body <?php body_class('mbs-ef-landing'); ?>>
<?php
while (have_posts()) {
    the_post();
    // Only the shortcode output — the page may carry nothing else, and if it does it is shown underneath.
    echo do_shortcode(get_the_content());
}
wp_footer();
?>
</body>
</html>
