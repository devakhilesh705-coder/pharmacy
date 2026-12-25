<?php defined('ABSPATH') || exit; get_header(); $s=aarogya_theme_settings(); ?>
<main id="main">
<div class="progress" aria-hidden="true"></div>
<section class="hero wrap">
    <div class="intro">
        <div class="eyebrow">Pharmacy information</div>
        <h1>Care you can trust.<br><em>Plan your visit.</em></h1>
        <p>Check medicine availability, review pharmacy credentials and find your way to <?php echo esc_html($s['name'] ?: get_bloginfo('name')); ?>.</p>
        <div class="actions">
            <a class="btn" href="<?php echo esc_url(aarogya_page_url('medicine-stock')); ?>"><?php echo aarogya_theme_icon('search'); ?> Find medicines</a>
            <a class="card-link" href="<?php echo esc_url(aarogya_page_url('contact')); ?>">Contact us</a>
        </div>
    </div>
    <div class="art">
        <div class="frame"><img fetchpriority="high" src="<?php echo esc_url(get_template_directory_uri().'/assets/pharmacy.jpg'); ?>" alt="Illustrative pharmacy interior"></div>
        <svg class="sprig" viewBox="0 0 120 160" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6">
            <path pathLength="1" d="M12 156Q24 79 100 14M35 95Q-4 70 22 21Q40 51 35 95M46 78Q81 46 113 63Q84 90 46 78M62 55Q45 27 75 3Q77 26 62 55M23 123Q54 90 94 107Q64 132 23 123"/>
        </svg>
        <a class="stamp" href="<?php echo esc_url(aarogya_page_url('medicine-stock')); ?>"><?php echo aarogya_theme_icon('pill'); ?> Stock &amp; prices <span aria-hidden="true">↗</span></a>
    </div>
</section>
<section class="section directory"><div class="wrap"><div class="section-head"><div><h2>Know your pharmacy</h2><p>Explore the information that matters before your visit.</p></div></div><div class="grid g4">
<?php
$lic = function_exists('aarogya_records') ? aarogya_records('aarogya_licence') : [];
$ph = function_exists('aarogya_records') ? aarogya_records('aarogya_pharmacist') : [];
$cards = [
['file','Drug licence',!empty($lic) ? get_post_meta($lic[0]->ID,'_aarogya_number',true) : 'Not yet published','drug-licence','View licence'],
['person','Registered pharmacist',!empty($ph) ? get_the_title($ph[0]) : 'Not yet published','pharmacist','View profile'],
['map','Pharmacy address',$s['address'] ?: 'Not yet published','contact','Store details'],
['clock','Opening hours',$s['hours'] ?: 'Not yet published','contact','View hours'],
];
foreach($cards as $card): ?><article class="card"><span class="tile-icon"><?php echo aarogya_theme_icon($card[0]); ?></span><h3><?php echo esc_html($card[1]); ?></h3><p><?php echo esc_html($card[2]); ?></p><a class="card-link" href="<?php echo esc_url(aarogya_page_url($card[3])); ?>"><?php echo esc_html($card[4]); ?></a></article><?php endforeach; ?>
</div></div></section>
<section class="section alt"><div class="wrap"><div class="section-head"><div><h2>Find your medicine</h2><p>Check availability by name or composition before you visit.</p></div><a class="btn secondary" href="<?php echo esc_url(aarogya_page_url('medicine-stock')); ?>">All medicines</a></div><div class="card"><?php if(shortcode_exists('aarogya_stock')) echo do_shortcode('[aarogya_stock limit="5"]'); else echo '<p>Medicine module not available.</p>'; ?></div></div></section>
</main><?php get_footer(); ?>
