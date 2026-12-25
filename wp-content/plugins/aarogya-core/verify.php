<?php
if (PHP_SAPI!=='cli') exit;
require '../../../wp-load.php';
require_once 'includes/inventory-admin.php';
require_once 'includes/inventory-files.php';
function verify($v,$label){if(!$v)throw new Exception($label);echo "$label OK\n";}
global $wpdb;
$test='qa_'.bin2hex(random_bytes(5)).'_';
foreach(['inventory','medicines','published'] as $name){
    $table=$wpdb->prefix.'aarogya_'.$name;
    verify($wpdb->query("CREATE TEMPORARY TABLE {$test}aarogya_$name LIKE $table")!==false,$name);
}
$user=get_users(['role'=>'administrator','number'=>1])[0];
wp_set_current_user($user->ID);
$wpdb->prefix=$test;
$r=aarogya_validate_stock(['sku'=>'001','name'=>'Test A','quantity'=>'2','low_limit'=>'3','price'=>'10.01','mrp'=>'15','batch'=>'Secret','expiry'=>current_datetime()->modify('+10 days')->format('Y-m-d')]);
aarogya_write_stock([$r]);
verify(!str_contains(aarogya_listing('stock'),'Test A'),'private');
verify(str_contains(aarogya_listing('admin'),'Low stock') && str_contains(aarogya_listing('admin'),'Expires soon'),'alerts');
$id=(int)$wpdb->get_var("SELECT id FROM {$wpdb->prefix}aarogya_medicines");
foreach ([''=>'Add medicine','0'=>'Save medicine',(string)$id=>'Delete medicine'] as $edit=>$expected) {
    if ($edit!=='') $_GET['edit']=(string)$edit;
    ob_start();
    aarogya_inventory_screen();
    verify(str_contains(ob_get_clean(),$expected),$expected);
}
unset($_GET['edit']);
aarogya_write_stock([$r],$id,true);
$html=aarogya_listing('prices');
verify(str_contains($html,'10.01') && !str_contains($html,'Secret'),'published price');
$_GET['medicine']='other';
verify(!str_contains(aarogya_listing('stock'),'Test A'),'search');
unset($_GET['medicine']);
$r['quantity']='0';
aarogya_write_stock([$r],$id,true);
verify(str_contains(aarogya_listing('stock'),'Out of stock</div>') || str_contains(aarogya_listing('stock'),'Out of stock '),'out');
$tmp=tempnam(sys_get_temp_dir(),'inv');
try{
foreach(['csv','xlsx'] as $ext){
if($ext==='xlsx') aarogya_xlsx(aarogya_export_rows(),$tmp);
else {$f=fopen($tmp,'w');foreach(aarogya_export_rows() as $values)fputcsv($f,$values,',','"','');fclose($f);}
$read=aarogya_parse_rows(aarogya_file_rows($tmp,$ext));
verify($read[0]==$r,$ext);
}
}finally{unlink($tmp);}
try{aarogya_write_stock([['sku'=>'002']+$r,$r]);}catch(InvalidArgumentException $e){}
verify(aarogya_count('inventory')===1,'rollback');
$wpdb->query("UPDATE {$wpdb->prefix}aarogya_published SET expiry='2000-01-01'");
verify(!str_contains(aarogya_listing('stock'),'Test A'),'expiry');
aarogya_write_stock([[]],$id,false,true);
verify(!aarogya_count('medicines')&&!aarogya_count('published')&&!aarogya_count('inventory'),'delete');
wp_set_current_user(0);
try{aarogya_write_stock([$r]);}catch(RuntimeException $e){}
verify(!aarogya_count('inventory'),'anonymous denied');
