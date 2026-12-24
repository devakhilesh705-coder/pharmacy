<?php
defined('ABSPATH') || exit;
function aarogya_public_details(array $details): string {
    $html = '<dl class="details">';
    foreach ($details as [$label,$value]) $html .= '<div class="detail"><dt><small>'.esc_html($label).'</small></dt><dd style="margin:0"><b>'.esc_html($value!==''?(string)$value:'Not published').'</b></dd></div>';
    return $html.'</dl>';
}
add_shortcode('aarogya_licences', function () {
    $records=aarogya_records('aarogya_licence');
    if (!$records) return '<p>Drug licence information has not yet been published.</p>';
    $html='<div class="grid g2">';
    foreach ($records as $p) {
       $details=[];
       foreach (aarogya_record_fields('aarogya_licence') as $key=>[$label,$type]) $details[]=[$label,get_post_meta($p->ID,'_aarogya_'.$key,true)];
       $html.='<article class="card"><h2>'.esc_html(get_the_title($p)).'</h2>'.aarogya_public_details($details).'</article>';
    }
    return $html.'</div>';
});
add_shortcode('aarogya_pharmacists',function () {
    $records=aarogya_records('aarogya_pharmacist');
    if (!$records) return '<p>Registered pharmacist details have not yet been published.</p>';
    $html='<div class="grid g2">';
    foreach ($records as $p) {
       $details=[];
       foreach (aarogya_record_fields('aarogya_pharmacist') as $key=>[$label,$type]) $details[]=[$label,get_post_meta($p->ID,'_aarogya_'.$key,true)];
       $photo = get_the_post_thumbnail($p->ID,'medium',['alt'=>'Approved pharmacist photograph']);
       $html.='<article class="card">'.($photo?'<div class="portrait">'.$photo.'</div>':'').'<h2>'.esc_html(get_the_title($p)).'</h2>'.aarogya_public_details($details).'</article>';
    }
    return $html.'</div>';
});
add_shortcode('aarogya_about',function () {
    $s=aarogya_get_settings();
    return '<div class="card"><h2>'.esc_html($s['name']).'</h2><p>'.nl2br(esc_html($s['about']?:'Pharmacy introduction will be published after confirmation.')).'</p>'.aarogya_public_details([['Address',$s['address']],['Hours',$s['hours']]]).'</div>';
});
add_shortcode('aarogya_contact',function () {
    $s=aarogya_get_settings();
    return '<div class="card"><h2>Visit our pharmacy</h2>'.aarogya_public_details([['Address',$s['address']],['Phone',$s['phone']],['Email',$s['email']],['Opening hours',$s['hours']]]).($s['map_url']?'<p><a class="btn secondary" href="'.esc_url($s['map_url'],['https']).'" target="_blank" rel="noopener noreferrer">Open location map</a></p>':'<p>Store map has not been configured.</p>').'</div>';
});
// Placeholders kept deliberately truthful until the inventory publication service is implemented.
add_shortcode('aarogya_stock',fn()=>'<div class="note"><p>Medicine inventory has not yet been published. This feature will become available after inventory setup.</p></div>');
add_shortcode('aarogya_prices',fn()=>'<div class="note"><p>No medicine prices have been published yet.</p></div>');
