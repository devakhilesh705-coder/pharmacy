<?php
defined('ABSPATH') || exit;
add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo');
    add_theme_support('html5', ['search-form', 'comment-form', 'gallery', 'caption', 'style', 'script']);
    register_nav_menus(['primary' => __('Primary menu', 'aarogya')]);
});
add_action('wp_enqueue_scripts', function () {
    $base = get_template_directory_uri() . '/assets/';
    $path = get_template_directory() . '/assets/';
    wp_enqueue_style('aarogya-theme', $base.'site.css', [], filemtime($path.'site.css'));
    wp_enqueue_script('aarogya-navigation', $base.'navigation.js', [], filemtime($path.'navigation.js'), true);
    if (is_file($path.'interactions.js')) {
        wp_enqueue_script('aarogya-interactions', $base.'interactions.js', ['aarogya-navigation'], filemtime($path.'interactions.js'), ['strategy'=>'defer','in_footer'=>true]);
    }
    if (is_front_page() && is_file($path.'effects.js')) {
        wp_enqueue_script('aarogya-effects', $base.'effects.js', ['aarogya-navigation'], filemtime($path.'effects.js'), ['strategy'=>'defer','in_footer'=>true]);
    }
});
function aarogya_theme_settings(): array {
    return function_exists('aarogya_get_settings') ? aarogya_get_settings() : ['name' => get_bloginfo('name'), 'address'=>'', 'hours'=>'', 'city'=>''];
}
function aarogya_page_url(string $slug): string {
    $page = get_page_by_path( $slug, OBJECT, array( 'page' ) );
    return $page && 'publish' === $page->post_status ? get_permalink( $page ) : home_url( '/' );
}
function aarogya_theme_icon(string $symbol): string {
    $paths = [
        'cross' => '<path d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6z"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 14l2 2 4-4"/>',
        'person' => '<circle cx="12" cy="8" r="4"/><path d="M4 22v-2a8 8 0 0 1 16 0v2"/>',
        'map' => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l4 2"/>',
        'search' => '<circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/>',
        'shield' => '<path d="M12 2 3 6v6c0 6 9 10 9 10s9-4 9-10V6Z"/><path d="m8 12 3 3 5-6"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'pill' => '<path d="m5 19 14-14a5 5 0 0 0-7-7L-2 12a5 5 0 0 0 7 7" transform="translate(2 3)"/><path d="m9 9 6 6"/>',
    ];
    return '<svg class="ico" aria-hidden="true" viewBox="0 0 24 24">' . ($paths[$symbol] ?? $paths['file']) . '</svg>';
}
function aarogya_theme_brand(): void {
    $s = aarogya_theme_settings(); ?>
    <a class="brand" href="<?php echo esc_url(home_url('/')); ?>">
    <?php if (has_custom_logo()) : ?>
        <?php echo wp_get_attachment_image(get_theme_mod('custom_logo'), 'thumbnail', false, ['class'=>'logo', 'alt'=>'']); ?>
    <?php else : ?><span class="logo"><?php echo aarogya_theme_icon('cross'); ?></span><?php endif; ?>
    <span><b><?php echo esc_html($s['name'] ?: get_bloginfo('name')); ?></b><small>PHARMACY &amp; WELLNESS</small></span></a>
<?php }
function aarogya_theme_nav(): void {
    $items = [''=>'Home','about'=>'About','drug-licence'=>'Drug Licence','pharmacist'=>'Pharmacist','medicine-stock'=>'Medicines','contact'=>'Contact'];
    echo '<nav id="site-menu" class="links" aria-label="Main navigation">';
    foreach ($items as $slug => $label) {
        $url = $slug ? aarogya_page_url($slug) : home_url('/');
        $current = (!$slug && is_front_page()) || ($slug && is_page($slug));
        printf('<a href="%s"%s>%s</a>', esc_url($url), $current ? ' class="active" aria-current="page"' : '', esc_html($label));
    }
    echo '</nav>';
}
