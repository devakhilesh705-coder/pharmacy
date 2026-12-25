<?php
defined('ABSPATH') || exit;

function aarogya_ready(): bool {
    return AAROGYA_MEDICINE_SCHEMA === get_option('aarogya_medicine_schema');
}
function aarogya_count($table): int {
    global $wpdb;
    return (int)$wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i',$wpdb->prefix.'aarogya_'.$table));
}
function aarogya_input($key): string {
    return isset($_GET[$key]) && is_string($_GET[$key]) ? sanitize_text_field(wp_unslash($_GET[$key])) : '';
}
function aarogya_money($minor): string {
    return $minor === null ? '' : number_format($minor/100,2,'.','');
}
function aarogya_private_source(): string {
    global $wpdb;
    $base = $wpdb->prefix.'aarogya_';
    return "{$base}medicines m LEFT JOIN {$base}inventory i ON m.id=i.medicine_id
        LEFT JOIN {$base}published p ON p.medicine_id=m.id";
}
function aarogya_listing($mode, $limit=0): string {
    global $wpdb;
    $admin = $mode==='admin';
    if (!aarogya_ready() || ($admin && !current_user_can('aarogya_manage'))) return '<p>Inventory is not available yet.</p>';
    $catalogue = !$admin && !$limit;
    $min = $catalogue ? aarogya_input('min_price') : '';
    $max = $catalogue ? aarogya_input('max_price') : '';
    $sort = $catalogue ? aarogya_input('price_order') : '';
    $orders = [''=>'Name (A–Z)','asc'=>'Price low to high','desc'=>'Price high to low'];
    $today = current_datetime();
    $date = $today->format('Y-m-d');
    $soon = $today->modify('+30 days')->format('Y-m-d');
    $base = $admin ? admin_url('admin.php?page=aarogya-inventory') : get_permalink();
    $search = $limit ? '' : aarogya_input('medicine');
    $status = $limit ? '' : aarogya_input('availability');
    $filters = [''=>'All availability','in'=>'In stock','out'=>'Out of stock'];
    $source = $wpdb->prefix.'aarogya_published m';
    $select = 'm.*';
    $where = [$wpdb->prepare('m.expiry >= %s',$date)];
    if ($catalogue) {
        $source .= " JOIN {$wpdb->prefix}aarogya_inventory inv ON inv.medicine_id=m.medicine_id";
        $select .= ', inv.updated_at_gmt AS updated';
        foreach (['>='=>$min,'<='=>$max] as $operator=>$amount) {
            if ($amount==='') continue;
            if (!preg_match('/^[0-9]{1,9}([.][0-9]{1,2})?$/D',$amount))
                $error='Enter prices from ₹0 to ₹999999999.99 with up to two decimal places.';
            else $where[] = $wpdb->prepare("m.price_minor $operator %d",round((float)$amount*100));
        }
        if ($min!=='' && $max!=='' && (float)$min>(float)$max) $error='Minimum price must not exceed maximum price.';
    }
    $conditions = ['in'=>'m.available=1','out'=>'m.available=0'];
    if ($admin) {
        $source = aarogya_private_source();
        $select = 'm.*, i.*, p.medicine_id AS listed';
        $where = ['1=1'];
        $filters += ['low'=>'Low stock','soon'=>'Expiring within 30 days','expired'=>'Expired','private'=>'Private'];
        $conditions = ['in'=>"i.quantity>0 AND i.expiry>='$date'",'out'=>'i.quantity=0',
            'low'=>'i.quantity<=i.low_limit','soon'=>"i.expiry BETWEEN '$date' AND '$soon'",
            'expired'=>"i.expiry<'$date'",'private'=>'p.medicine_id IS NULL'];
    }
    if (isset($conditions[$status])) $where[] = $conditions[$status];
    if ($search!=='') {
        $like = '%'.$wpdb->esc_like($search).'%';
        $match = $wpdb->prepare('m.name LIKE %s OR m.generic_name LIKE %s',$like,$like);
        if ($admin) $match .= $wpdb->prepare(' OR m.sku LIKE %s OR i.batch LIKE %s',$like,$like);
        $where[] = "($match)";
    }
    $size = $limit ?: 20;
    $page = $limit ? 1 : max(1,min(1000000,(int)aarogya_input('stock_page')));
    $from = "FROM $source WHERE ".implode(' AND ',$where);
    if ($catalogue && !isset($error)) {
        $total = (int)$wpdb->get_var("SELECT COUNT(*) $from");
        $pages = max(1,(int)ceil($total/$size));
        $page = min($page,$pages);
    }
    $offset = ($page-1)*$size;
    $order = $admin ? 'm.id' : 'm.medicine_id';
    $order = "m.name,$order";
    if ($sort==='asc' || $sort==='desc') {
        $direction = $sort==='asc' ? 'ASC' : 'DESC';
        $order = "m.price_minor IS NULL, m.price_minor $direction, $order";
    }
    $sql = "SELECT $select $from ORDER BY $order LIMIT ".($size+(int)$admin)." OFFSET $offset";
    $rows = isset($error) ? [] : $wpdb->get_results($sql);
    $more = count($rows)>$size;
    ob_start(); ?>
    <div class="ap-stock">
    <?php if (!$admin && array_filter($rows,static fn($row)=>str_starts_with($row->name,'DEMO '))): ?>
        <p><strong>Sample inventory.</strong> DEMO prices and availability are for testing only.</p>
    <?php endif; ?>
    <?php if (!$limit): ?>
    <form method="get" action="<?=esc_url($base)?>" class="ap-search">
        <?php if ($admin): ?><input type="hidden" name="page" value="aarogya-inventory"><?php elseif (!get_option('permalink_structure')): ?><input type="hidden" name="page_id" value="<?=get_the_ID()?>"><?php endif; ?>
        <label>Medicine or composition<?= $admin ? ', SKU or batch' : '' ?><input name="medicine" type="search" value="<?=esc_attr($search)?>"></label>
        <label>Availability<select name="availability">
        <?php foreach($filters as $key=>$label): ?><option value="<?=esc_attr($key)?>" <?php selected($key,$status); ?>><?=esc_html($label)?></option><?php endforeach; ?>
        </select></label>
        <?php if ($catalogue): ?>
        <label>Min ₹<input type="number" min="0" max="999999999.99" step="0.01" name="min_price" value="<?=esc_attr($min)?>"></label>
        <label>Max ₹<input type="number" min="0" max="999999999.99" step="0.01" name="max_price" value="<?=esc_attr($max)?>"></label>
        <label>Sort by<select name="price_order">
        <?php foreach ($orders as $key=>$label): ?><option value="<?=$key?>" <?php selected($sort,$key); ?>><?=esc_html($label)?></option><?php endforeach; ?>
        </select></label>
        <?php endif; ?>
        <button class="button button-primary btn">Search</button>
        <a href="<?=esc_url($base)?>">Reset</a>
    </form>
    <?php endif;
    if (!$rows) {
        $empty = $admin ? 'Add your first medicine or import a file.' : 'No medicines have been published yet.';
        $filtered = $search!=='' || $status!=='' || $min!=='' || $max!=='' || $page>1;
        echo '<p class="note">'.esc_html($error ?? ($filtered ? 'No matching medicines.' : $empty)).'</p>';
    }
    foreach(array_slice($rows,0,$size) as $r):
        $info = implode(' · ',array_filter([$r->generic_name,$r->strength,$r->dosage_form,$r->pack_size,$r->manufacturer],'strlen'));
        $available = $admin ? $r->quantity>0 && $r->expiry >= $date : $r->available;
        ?>
        <div class="ap-row">
            <div><strong><?=esc_html($r->name)?></strong><small><?=esc_html($info)?></small>
            <?php if ($catalogue && $r->updated): ?><small>Last updated <?=esc_html(get_date_from_gmt($r->updated, get_option('date_format')))?></small><?php endif; ?>
            <?php if ($admin): ?><small>SKU <?=esc_html($r->sku)?> · Batch <?=esc_html($r->batch ?: '—')?> · <?= $r->listed && $r->expiry >= $date ? 'Published' : 'Private' ?></small><?php endif; ?></div>
            <div class="<?= $available ? 'ap-ok':'ap-warning' ?>">
            <?php if ($admin): ?>
                <?= $r->quantity===null?'Unknown':(int)$r->quantity.' packs' ?>
                <?php if ($r->quantity!==null && $r->quantity <= $r->low_limit): ?><b class="ap-warning"><?= $r->quantity ? 'Low stock':'Out of stock' ?></b><?php endif; ?>
                <small class="<?= $r->expiry <= $soon ? 'ap-warning':'' ?>"><?= !$r->expiry ? 'Expiry missing' : ($r->expiry<$date?'Expired ':($r->expiry<=$soon?'Expires soon ':'Expires ')).esc_html($r->expiry) ?></small>
            <?php else: echo $available ? 'In stock':'Out of stock'; endif; ?>
            </div>
            <div><?= $r->price_minor===null ? 'Price pending' : '₹'.esc_html(aarogya_money($r->price_minor)).' / pack' ?>
            <?php if ($r->mrp_minor!==null): ?><small>MRP ₹<?=esc_html(aarogya_money($r->mrp_minor))?></small><?php endif; ?>
            <?php if ($catalogue && $r->price_minor!==null && $r->mrp_minor>$r->price_minor): ?>
                <strong class="ap-saving"><?=esc_html(number_format_i18n(100*($r->mrp_minor-$r->price_minor)/$r->mrp_minor,1))?>% off</strong>
            <?php endif; ?></div>
            <?php if ($admin): ?><a class="button" href="<?=esc_url(add_query_arg('edit',$r->id,$base))?>">Edit</a><?php endif; ?>
        </div>
    <?php endforeach;
    if ($catalogue && !isset($error)) {
        $range = $total ? ($offset+1).'–'.($offset+count($rows)) : '0';
        echo '<div class="ap-pager"><span>Showing '.$range.' of '.$total.($total===1?' product':' products').'</span>';
        if ($total) echo '<span>Page '.$page.' of '.$pages.'</span>';
        if ($pages>1) {
            $args = array_filter(['medicine'=>$search,'availability'=>$status,'min_price'=>$min,'max_price'=>$max,'price_order'=>$sort],static fn($v)=>$v!=='');
            $url = add_query_arg(array_map('rawurlencode',$args),$base);
            echo '<nav aria-label="Medicine catalogue pages">'.paginate_links([
                'base'=>add_query_arg('stock_page','%#%',$url),
                'format'=>'','current'=>$page,'total'=>$pages,'mid_size'=>1,'show_all'=>$pages<=6,
                'prev_text'=>'Previous','next_text'=>'Next',
            ]).'</nav>';
        }
        echo '</div>';
    }
    if ($admin) foreach ([$page-1=>'Previous',$page+1=>'Next'] as $n=>$label) {
        if ($n<1 || ($n>$page && !$more)) continue;
        echo '<a class="button" href="'.esc_url(add_query_arg(['medicine'=>rawurlencode($search),'availability'=>rawurlencode($status),'stock_page'=>$n],$base)).'">'.$label.'</a> ';
    }
    return ob_get_clean().'</div>';
}
add_shortcode('aarogya_stock',fn($atts)=>aarogya_listing('stock',min(50,absint($atts['limit']??0))));
add_shortcode('aarogya_prices',fn()=>aarogya_listing('stock'));

add_action('template_redirect',function(){
    if (!is_page('medicine-price-list') || is_preview()) return;
    $page=get_page_by_path('medicine-stock');
    if (!$page || $page->post_status!=='publish') return;
    $args=[];
    foreach (['medicine','availability','stock_page','min_price','max_price','price_order'] as $key) {
        $value=aarogya_input($key);
        if ($value!=='') $args[$key]=rawurlencode($value);
    }
    wp_safe_redirect(add_query_arg($args,get_permalink($page)),301);
    exit;
});
