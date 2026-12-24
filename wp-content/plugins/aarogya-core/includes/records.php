<?php
defined('ABSPATH') || exit;
add_action('init', function () {
    foreach (['aarogya_licence'=>['Drug Licences','Drug Licence'],'aarogya_pharmacist'=>['Pharmacists','Pharmacist']] as $type=>[$plural,$single]) {
       register_post_type($type, [
         'labels'=>['name'=>$plural,'singular_name'=>$single,'add_new_item'=>'Add '.$single,'edit_item'=>'Edit '.$single,'menu_name'=>$plural],
         'public'=>false,'publicly_queryable'=>false,'show_ui'=>true,'show_in_menu'=>'aarogya',
         'show_in_rest'=>false,'exclude_from_search'=>true,'has_archive'=>false,'rewrite'=>false,
         'supports'=>$type==='aarogya_pharmacist'?['title','thumbnail']:['title'],
         'capability_type'=>['aarogya_record','aarogya_records'],'map_meta_cap'=>true,
       ]);
    }
});
function aarogya_record_fields(string $type): array {
    return $type==='aarogya_licence'?[
      'number'=>['Drug licence number','text'],'type'=>['Licence type','text'],'holder'=>['Licence holder name','text'],
      'authority'=>['Issuing authority','text'],'validity'=>['Validity (if applicable)','date'],'address'=>['Licensed premises address','textarea'],
    ]:[
      'qualification'=>['Qualification','text'],'registration'=>['Registration number','text'],
      'council'=>['State Pharmacy Council','text'],'bio'=>['Approved professional details','textarea'],
    ];
}
add_action('add_meta_boxes', function () {
    foreach (['aarogya_licence','aarogya_pharmacist'] as $type) {
       add_meta_box('aarogya_record_details','Public record details','aarogya_record_box',$type,'normal','high');
    }
});
function aarogya_record_box(WP_Post $post): void {
    wp_nonce_field('aarogya_save_record','aarogya_record_nonce');
    echo '<p>Use the title for the licence label or pharmacist full name. Publish only verified fields; return the record to Draft to deactivate it. For pharmacist portraits, use an approved Featured Image.</p><table class="form-table"><tbody>';
    foreach (aarogya_record_fields($post->post_type) as $key=>[$label,$type]) {
        $value = get_post_meta($post->ID,'_aarogya_'.$key,true);
        echo '<tr><th><label for="aarogya-'.esc_attr($key).'">'.esc_html($label).'</label></th><td>';
        if ($type==='textarea') echo '<textarea class="large-text" rows="3" id="aarogya-'.esc_attr($key).'" name="aarogya_fields['.esc_attr($key).']">'.esc_textarea($value).'</textarea>';
        else echo '<input class="regular-text" type="'.esc_attr($type).'" id="aarogya-'.esc_attr($key).'" name="aarogya_fields['.esc_attr($key).']" value="'.esc_attr($value).'">';
        echo '</td></tr>';
    }
    echo '</tbody></table>';
}
function aarogya_save_record(int $post_id, WP_Post $post): void {
    if (wp_is_post_autosave($post_id)||wp_is_post_revision($post_id)||!current_user_can('edit_post',$post_id)) return;
    $nonce = $_POST['aarogya_record_nonce']??'';
    if (!is_string($nonce)||!wp_verify_nonce(sanitize_text_field(wp_unslash($nonce)),'aarogya_save_record')) return;
    $raw = isset($_POST['aarogya_fields'])&&is_array($_POST['aarogya_fields'])?wp_unslash($_POST['aarogya_fields']):[];
    foreach (aarogya_record_fields($post->post_type) as $key=>[$label,$type]) {
       $value = is_string($raw[$key]??null)?$raw[$key]:'';
       if ($type==='date' && $value!=='') {
          $date = DateTimeImmutable::createFromFormat('!Y-m-d',$value);
          $value = $date && $date->format('Y-m-d')===$value?$value:'';
       }
       $value = $type==='textarea'?sanitize_textarea_field($value):sanitize_text_field($value);
       update_post_meta( $post_id, '_aarogya_' . $key, wp_slash( $value ) );
    }
}
add_action('save_post_aarogya_licence','aarogya_save_record',10,2);
add_action('save_post_aarogya_pharmacist','aarogya_save_record',10,2);
function aarogya_records(string $type): array {
    if (!in_array($type,['aarogya_licence','aarogya_pharmacist'],true)) return [];
    return get_posts(['post_type'=>$type,'post_status'=>'publish','has_password'=>false,'numberposts'=>50,'orderby'=>'title','order'=>'ASC','suppress_filters'=>false]);
}
