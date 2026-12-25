<?php
defined('ABSPATH') || exit;
const AAROGYA_FIELDS = [
    'sku'=>'Unique SKU','name'=>'Medicine name','generic_name'=>'Composition / generic name',
    'strength'=>'Strength','dosage_form'=>'Dosage form','pack_size'=>'Pack size',
    'manufacturer'=>'Manufacturer','batch'=>'Batch number','expiry'=>'Expiry date',
    'quantity'=>'Quantity (packs)','low_limit'=>'Low stock at (packs)','mrp'=>'MRP (₹)','price'=>'Selling price (₹)'
];

function aarogya_validate_stock(array $input): array {
    $data=[];
    foreach(AAROGYA_FIELDS as $key=>$label) {
        $value=$input[$key]??'';
        if (!is_scalar($value)) throw new InvalidArgumentException("Invalid $label.");
        $value=trim((string)$value);
        $max=match($key){'sku'=>64,'name','manufacturer','generic_name'=>191,default=>100};
        if (mb_strlen($value)>$max || sanitize_text_field($value)!==$value || preg_match('/^[=+@-]/',$value))
            throw new InvalidArgumentException("Check $label for length or unsupported characters.");
        if (in_array($key,['sku','name','quantity','low_limit'],true) && $value==='') throw new InvalidArgumentException("$label is required.");
        if (in_array($key,['quantity','low_limit'],true) && !preg_match('/^[0-9]{1,9}$/D',$value)) throw new InvalidArgumentException("Enter whole packs for $label.");
        if ($key==='expiry') {
            if ($value!=='' && (!preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D',$value) || !checkdate((int)substr($value,5,2),(int)substr($value,8), (int)$value)))
                throw new InvalidArgumentException('Use a valid YYYY-MM-DD expiry date.');
            $value=$value ?: null;
        }
        if ($key==='price' || $key==='mrp') {
            if ($value!=='' && !preg_match('/^[0-9]{1,9}(\.[0-9]{1,2})?$/D',$value)) throw new InvalidArgumentException("Invalid $label.");
            $value=$value==='' ? null : (int)round((float)$value*100);
            $key.='_minor';
        }
        $data[$key]=$value;
    }
    if ($data['mrp_minor']!==null && $data['price_minor']>$data['mrp_minor']) throw new InvalidArgumentException('Selling price exceeds MRP.');
    return $data;
}

function aarogya_write_stock(array $rows, int $id=0, bool $publish=false, bool $delete=false, bool $update=false, bool $import=false): void {
    global $wpdb;
    if (!current_user_can('aarogya_manage') || !aarogya_ready()) throw new RuntimeException();
    $prefix=$wpdb->prefix.'aarogya_';
    $catalog=$prefix.'medicines';
    $inventory=$prefix.'inventory';
    $public=$prefix.'published';
    $check=static function($result){if ($result===false) throw new RuntimeException();};
    $check($wpdb->query('START TRANSACTION'));
    try {
        $seen=[];
        foreach ($rows as $index=>$data) {
            $target=$id;
            if ($id && !$wpdb->get_var($wpdb->prepare("SELECT id FROM $catalog WHERE id=%d FOR UPDATE",$id))) throw new InvalidArgumentException('Medicine no longer exists.');
            if ($delete) {
                if (!$id) throw new InvalidArgumentException('Choose a medicine.');
                $check($wpdb->delete($public,['medicine_id'=>$id]));
                $check($wpdb->delete($inventory,['medicine_id'=>$id]));
                $check($wpdb->delete($catalog,['id'=>$id]));
                break;
            }
            $existing=(int)$wpdb->get_var($wpdb->prepare("SELECT id FROM $catalog WHERE sku=%s FOR UPDATE",$data['sku']));
            if ($existing && $existing!==$id) {
                if (!$update || $id || isset($seen[$existing])) throw new InvalidArgumentException('Duplicate SKU on entry '.($index+1).'.');
                $target=$existing;
            }
            $item=array_intersect_key($data,array_flip(['sku','name','generic_name','strength','pack_size','dosage_form']));
            $stock=array_diff_key($data,$item);
            $item['updated_at_gmt']=$stock['updated_at_gmt']=current_time('mysql',true);
            if ($target) $check($wpdb->update($catalog,$item,['id'=>$target]));
            else {
                $check($wpdb->insert($catalog,$item));
                $target=(int)$wpdb->insert_id;
            }
            $seen[$target]=true;
            $check($wpdb->replace($inventory,['medicine_id'=>$target]+$stock));
            $check($wpdb->delete($public,['medicine_id'=>$target]));
            if ($publish) {
                if ($import && (!$data['batch'] || $data['expiry']<current_time('Y-m-d'))) continue;
                if (!$data['batch'] || $data['expiry']<current_time('Y-m-d')) throw new InvalidArgumentException('Publishing requires a batch number and a current or future expiry date.');
                $snapshot=array_intersect_key($data,array_flip(['name','generic_name','strength','pack_size','dosage_form','manufacturer','expiry','price_minor','mrp_minor']));
                $check($wpdb->insert($public,['medicine_id'=>$target,'available'=>(int)($data['quantity']>0)]+$snapshot));
            }
        }
        $check($wpdb->query('COMMIT'));
    } catch(Throwable $e) {
        $wpdb->query('ROLLBACK');
        throw $e;
    }
}

add_action('admin_post_aarogya_inventory',function(){
    if (!current_user_can('aarogya_manage') || !aarogya_ready() || $_SERVER['REQUEST_METHOD']!=='POST') wp_die('Access denied.',403);
    $id=absint($_POST['record']??0);
    check_admin_referer('aarogya_inventory_'.$id);
    $op=$_POST['op']??'';
    try {
        if ($op==='csv' || $op==='xlsx' || $op==='import') {
            require_once __DIR__.'/inventory-files.php';
            if ($op!=='import') aarogya_export($op);
            $rows=aarogya_import();
            aarogya_write_stock($rows,0,isset($_POST['publish']),false,isset($_POST['overwrite']),true);
        } elseif ($op==='delete' && !empty($_POST['confirm']) && $id) {
            aarogya_write_stock([[]],$id,false,true);
        } elseif ($op==='save') {
            aarogya_write_stock([aarogya_validate_stock(wp_unslash($_POST['item']??[]))],$id,isset($_POST['publish']));
        } else throw new InvalidArgumentException('Confirm deletion first.');
    } catch(Throwable $e) {
        wp_die(esc_html($e instanceof InvalidArgumentException ? $e->getMessage() : 'Inventory operation failed. Check the file format and database setup.'),'Inventory',['back_link'=>true]);
    }
    wp_safe_redirect(admin_url('admin.php?page=aarogya-inventory&done='.$op));
    exit;
});
function aarogya_form_start($id=0) {
    echo '<form method="post" enctype="multipart/form-data" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="aarogya_inventory"><input type="hidden" name="record" value="'.(int)$id.'">';
    wp_nonce_field('aarogya_inventory_'.$id);
}
function aarogya_inventory_screen(): void {
    global $wpdb;
    if (!current_user_can('aarogya_manage')) wp_die('Access denied.');
    if (!aarogya_ready()) {aarogya_medicine_setup_notice();return;}
    $base=admin_url('admin.php?page=aarogya-inventory');
    echo '<div class="wrap ap-inventory"><h1>Medicine Inventory</h1>';
    if (isset($_GET['edit'])) {
        $id=absint(aarogya_input('edit'));
        $row=$id ? $wpdb->get_row($wpdb->prepare('SELECT m.*,i.*,p.medicine_id AS listed FROM '.aarogya_private_source().' WHERE m.id=%d',$id),ARRAY_A) : [];
        if ($id && !$row) wp_die('Medicine not found.');
        $row['price']=aarogya_money($row['price_minor']??null);
        $row['mrp']=aarogya_money($row['mrp_minor']??null);
        $row['low_limit']??=10;
        echo '<h2>'.($id?'Edit medicine':'Add medicine').'</h2><p>Use a separate SKU for each batch. Prices are in rupees per pack. Required fields are marked *.</p>';
        aarogya_form_start($id);
        echo '<div class="ap-fields">';
        foreach(AAROGYA_FIELDS as $key=>$label) {
            $required=in_array($key,['name','sku','quantity','low_limit'],true);
            $type=match($key){'expiry'=>'date','quantity','low_limit','price','mrp'=>'number',default=>'text'};
            $attrs=$type==='number' ? 'min="0" step="'.(in_array($key,['price','mrp'])?'0.01':'1').'"':'';
            echo '<label>'.esc_html($label).($required?' *':'').'<input type="'.$type.'" name="item['.$key.']" value="'.esc_attr($row[$key]??'').'" '.$attrs.($required?' required':'').'></label>';
        }
        echo '</div><p><label><input type="checkbox" name="publish" '.checked(!empty($row['listed']),true,false).'> Publish availability and prices on save. Requires a batch and valid expiry. Uncheck to withdraw.</label></p>';
        echo '<button class="button button-primary" name="op" value="save">Save medicine</button> <a class="button" href="'.esc_url($base).'">Cancel</a></form>';
        if ($id) {
            aarogya_form_start($id);
            echo '<p><label><input type="checkbox" required name="confirm"> Permanently delete this SKU and its listing</label> <button class="button-link-delete" name="op" value="delete">Delete medicine</button></p></form>';
        }
    } else {
        if (isset($_GET['done'])) wp_admin_notice('Inventory updated.',['type'=>'success']);
        echo '<p><a class="button button-primary" href="'.esc_url($base.'&edit=0').'">Add medicine</a></p>';
        echo '<p>Imports are private by default. To publish a private entry, select Edit, check Publish and save.</p>';
        echo '<details><summary>Import or export CSV / Excel</summary><p>Export for the column template. Use YYYY-MM-DD and one SKU per batch. Maximum 1,000 rows per file, 2 MB.</p>';
        aarogya_form_start();
        echo '<button class="button" name="op" value="csv">Export CSV</button> <button class="button" name="op" value="xlsx">Export Excel</button></form>';
        aarogya_form_start();
        echo '<p><input required type="file" name="upload" aria-label="Inventory file" accept=".csv,.xlsx"></p>
        <p><label><input type="checkbox" name="overwrite"> Replace matching SKUs and their previous publication settings</label></p>
        <p><label><input type="checkbox" name="publish"> Publish reviewed entries on import. Expired entries and those missing a batch or expiry stay private.</label></p>
        <button class="button" name="op" value="import">Import</button></form></details>';
        $today=current_datetime();
        $alerts=$wpdb->get_row($wpdb->prepare(
            'SELECT SUM(quantity<=low_limit) AS low, SUM(expiry BETWEEN %s AND %s) AS soon,
             SUM(expiry < %s) AS expired FROM %i',
            $today->format('Y-m-d'),$today->modify('+30 days')->format('Y-m-d'),
            $today->format('Y-m-d'),$wpdb->prefix.'aarogya_inventory'
        ));
        echo '<nav aria-label="Inventory alerts">';
        foreach (['low'=>'Low or empty','soon'=>'Expiring within 30 days','expired'=>'Expired'] as $key=>$label) {
            echo '<a class="button" href="'.esc_url(add_query_arg('availability',$key,$base)).'">'.esc_html($label).' ('.(int)$alerts->$key.')</a> ';
        }
        echo '</nav>';
        echo aarogya_listing('admin');
    }
    echo '</div>';
}
