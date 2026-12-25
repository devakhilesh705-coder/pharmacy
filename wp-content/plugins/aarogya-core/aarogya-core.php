<?php
/**
 * Plugin Name: Aarogya Pharmacy Core
 * Description: Pharmacy information portal foundation and private record management.
 * Version: 0.3.0
 * Requires at least: 6.4
 * Requires PHP: 8.2
 * Text Domain: aarogya
 */
defined('ABSPATH') || exit;
define('AAROGYA_CORE_VERSION', '0.3.0');
require_once __DIR__ . '/includes/medicines.php';
require_once __DIR__.'/includes/settings.php';
require_once __DIR__.'/includes/records.php';
require_once __DIR__.'/includes/public.php';
require_once __DIR__.'/includes/stock.php';
if (is_admin()) require_once __DIR__.'/includes/inventory-admin.php';

function aarogya_activate(): void {
    if ( ! aarogya_install_medicines() ) {
        wp_die( esc_html__( 'Medicine storage setup failed. Check database permissions and indexes.', 'aarogya' ) );
    }
    // Individual site roles, not network-wide multisite.
    $caps = ['aarogya_manage','edit_aarogya_records','edit_others_aarogya_records','publish_aarogya_records','read_private_aarogya_records','delete_aarogya_records','delete_private_aarogya_records','delete_published_aarogya_records','delete_others_aarogya_records','edit_private_aarogya_records','edit_published_aarogya_records'];
    $role = get_role('administrator');
    if ($role) foreach ($caps as $cap) $role->add_cap($cap);
    $manager = add_role('aarogya_manager', __('Pharmacy Manager','aarogya'), ['read'=>true,'upload_files'=>true]) ?: get_role('aarogya_manager');
    if ($manager) foreach ($caps as $cap) $manager->add_cap($cap);
    $pages = [
       'home' => ['Home',''],
       'about' => ['About Our Pharmacy','[aarogya_about]'],
       'drug-licence' => ['Drug Licence Information','[aarogya_licences]'],
       'pharmacist' => ['Registered Pharmacist','[aarogya_pharmacists]'],
       'medicine-stock' => ['Medicine Catalogue','[aarogya_stock]'],
       'contact' => ['Contact Us','[aarogya_contact]'],
    ];
    foreach ($pages as $slug => $page) {
       if ( get_page_by_path( $slug, OBJECT, array( 'page' ) ) ) {
           continue;
       }
       $created = wp_insert_post(
           array(
               'post_title'   => $page[0],
               'post_name'    => $slug,
               'post_content' => $page[1],
               'post_type'    => 'page',
               'post_status'  => 'publish',
           ),
           true
       );
       if ( is_wp_error( $created ) ) {
           wp_die( esc_html( $created->get_error_message() ) );
       }
    }
    // Do not change existing homepage, permalink, indexing, or other site-wide options.
    update_option('aarogya_core_version', AAROGYA_CORE_VERSION);
}
register_activation_hook(__FILE__, 'aarogya_activate');
add_action('admin_menu', function () {
    add_menu_page('Pharmacy Management','Pharmacy Management','aarogya_manage','aarogya','aarogya_dashboard','dashicons-clipboard',25);
    add_submenu_page('aarogya','Medicine Inventory','Medicine Inventory','aarogya_manage','aarogya-inventory','aarogya_inventory_screen');
    add_submenu_page('aarogya','Overview','Overview','aarogya_manage','aarogya','aarogya_dashboard');
    add_submenu_page('aarogya','Pharmacy Settings','Pharmacy Settings','aarogya_manage','aarogya-settings','aarogya_settings_screen');
}, 9);
function aarogya_dashboard(): void {
    if (!current_user_can('aarogya_manage')) wp_die('Not authorized.');
    $s = aarogya_get_settings();
    $checks = [
       ['Pharmacy details', !empty($s['name']) && !empty($s['address']) && !empty($s['phone']), admin_url('admin.php?page=aarogya-settings')],
       ['Drug licence records', count(aarogya_records('aarogya_licence')) > 0, admin_url('edit.php?post_type=aarogya_licence')],
       ['Registered pharmacist records', count(aarogya_records('aarogya_pharmacist')) > 0, admin_url('edit.php?post_type=aarogya_pharmacist')],
       ['Medicine inventory', aarogya_ready() && aarogya_count('inventory'), admin_url('admin.php?page=aarogya-inventory')],
       ['Published stock', aarogya_ready() && aarogya_count('published'), admin_url('admin.php?page=aarogya-inventory')],
    ];
    echo '<div class="wrap"><h1>Pharmacy Management</h1><p>Internal information-completion aid — not a government certification.</p><p>Manage stock and review public listings in Medicine Inventory.</p><table class="widefat striped" style="max-width:860px"><thead><tr><th>Module</th><th>Status</th><th>Action</th></tr></thead><tbody>';
    foreach ($checks as [$name,$done,$url]) {
       echo '<tr><td>'.esc_html($name).'</td><td>'.esc_html($done?'Completed':($url?'Incomplete':'Planned')).'</td><td>'.($url?'<a href="'.esc_url($url).'">Manage</a>':'Next development module').'</td></tr>';
    }
    echo '</tbody></table><p><a class="button" href="'.esc_url(home_url('/')).'">View website</a></p></div>';
}
// This foundation always stays out of indexing; remove only after production readiness review.
add_filter('wp_robots', function (array $robots): array {
    $robots['noindex'] = true;
    unset($robots['index']);
    return $robots;
});

add_action('admin_enqueue_scripts', function ($hook) {
    $screen = get_current_screen();
    if (!str_ends_with($hook, '_page_aarogya-inventory') && $hook !== 'toplevel_page_aarogya' && !str_ends_with($hook, '_page_aarogya-settings')
        && !in_array($screen->post_type ?? '', ['aarogya_licence','aarogya_pharmacist'], true)) return;
    if (str_ends_with($hook, '_page_aarogya-inventory')) aarogya_inventory_styles();
    wp_enqueue_style('aarogya-admin', plugins_url('admin.css', __FILE__), [], filemtime(__DIR__.'/admin.css'));
});

function aarogya_inventory_styles() {
    wp_enqueue_style('aarogya-stock', plugins_url('inventory.css', __FILE__), [], filemtime(__DIR__.'/inventory.css'));
}
add_action('wp_enqueue_scripts', function(){
    if (is_front_page() || is_page(['medicine-stock','medicine-price-list']) ||
        has_shortcode(get_post_field('post_content',get_queried_object_id()),'aarogya_stock') ||
        has_shortcode(get_post_field('post_content',get_queried_object_id()),'aarogya_prices')) aarogya_inventory_styles();
});
