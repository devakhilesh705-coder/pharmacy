<?php defined('ABSPATH') || exit; $s = aarogya_theme_settings(); ?>
<!doctype html>
<html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>><?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>
<?php if (!empty($s['city']) || !empty($s['hours'])) : ?>
<div class="top"><div class="wrap">
<?php foreach (['city'=>'map','hours'=>'clock'] as $key=>$icon) if (!empty($s[$key])) : ?>
<span><?php echo aarogya_theme_icon($icon).esc_html($s[$key]); ?></span>
<?php endif; ?></div></div>
<?php endif; ?>
<header class="nav"><div class="wrap"><?php aarogya_theme_brand(); ?><button id="menu-toggle" class="iconbtn menu" type="button" aria-label="Toggle navigation" aria-controls="site-menu" aria-expanded="false"><?php echo aarogya_theme_icon('menu'); ?></button><?php aarogya_theme_nav(); ?></div></header>
