<?php defined('ABSPATH') || exit; $s = aarogya_theme_settings(); ?>
<!doctype html>
<html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>><?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>
<?php if (empty($s['launch_ready'])) : ?><div class="demo">Website under preparation · Pharmacy details must be verified before launch.</div><?php endif; ?>
<div class="top"><div class="wrap"><span><?php echo aarogya_theme_icon('map'); ?><?php echo esc_html($s['city'] ?? ''); ?></span><span><?php echo aarogya_theme_icon('clock'); ?><?php echo esc_html($s['hours'] ?? 'Hours to be confirmed'); ?></span></div></div>
<header class="nav"><div class="wrap"><?php aarogya_theme_brand(); aarogya_theme_nav(); ?><button id="menu-toggle" class="iconbtn menu" type="button" aria-label="Toggle navigation" aria-controls="site-menu" aria-expanded="false"><?php echo aarogya_theme_icon('menu'); ?></button></div></header>
