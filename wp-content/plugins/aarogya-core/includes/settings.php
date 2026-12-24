<?php
defined('ABSPATH') || exit;
function aarogya_get_settings(): array {
    $defaults = ['name'=>get_bloginfo('name'),'address'=>'','city'=>'','phone'=>'','email'=>'','hours'=>'','about'=>'','map_url'=>'','launch_ready'=>false];
    $stored = get_option('aarogya_settings', []);
    return wp_parse_args(is_array($stored)?$stored:[], $defaults);
}
function aarogya_settings_screen(): void {
    if (!current_user_can('aarogya_manage')) wp_die('Not authorized.');
    $s = aarogya_get_settings();
    $fields = [
      'name'=>['Pharmacy name','text'], 'address'=>['Store address','textarea'],
      'city'=>['City / district','text'], 'phone'=>['Phone','tel'],
      'email'=>['Email','email'], 'hours'=>['Opening hours','text'],
      'about'=>['Pharmacy introduction','textarea'], 'map_url'=>['Google Maps link (HTTPS)','url'],
    ];
    ?>
    <div class="wrap"><h1>Pharmacy Settings</h1>
    <?php if (isset($_GET['saved']) && $_GET['saved']==='1'): ?><div class="notice notice-success is-dismissible"><p>Settings saved.</p></div><?php endif; ?>
    <p>Only enter accurate, approved information. The foundation is not ready for production use.</p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <input type="hidden" name="action" value="aarogya_save_settings"><?php wp_nonce_field('aarogya_save_settings'); ?>
    <table class="form-table"><tbody>
    <?php foreach ($fields as $key=>[$label,$type]): ?><tr><th scope="row"><label for="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th><td>
    <?php if ($type==='textarea'): ?><textarea class="large-text" rows="4" id="<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($key); ?>"><?php echo esc_textarea($s[$key]); ?></textarea>
    <?php else: ?><input class="regular-text" type="<?php echo esc_attr($type); ?>" id="<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($s[$key]); ?>"><?php endif; ?></td></tr><?php endforeach; ?></tbody></table>
    <p>Logo: a site administrator can configure the native WordPress custom logo in Appearance → Customize.</p>
    <?php submit_button(); ?></form></div>
    <?php
}
add_action('admin_post_aarogya_save_settings', function () {
    if (!current_user_can('aarogya_manage')) wp_die('Not authorized.');
    check_admin_referer('aarogya_save_settings');
    $raw = wp_unslash($_POST);
    $out = aarogya_get_settings();
    foreach (['name','city','phone','hours'] as $key) {
       $out[$key] = sanitize_text_field(is_string($raw[$key]??null)?$raw[$key]:'');
    }
    foreach (['address','about'] as $key) $out[$key] = sanitize_textarea_field(is_string($raw[$key]??null)?$raw[$key]:'');
    $out['email'] = sanitize_email(is_string($raw['email']??null)?$raw['email']:'');
    $out['map_url'] = esc_url_raw(is_string($raw['map_url']??null)?$raw['map_url']:'', ['https']);
    // Keep the preparation banner visible until the production release is implemented and reviewed.
    $out['launch_ready'] = false;
    update_option('aarogya_settings', $out, false);
    wp_safe_redirect(add_query_arg('saved','1',admin_url('admin.php?page=aarogya-settings')));
    exit;
});
