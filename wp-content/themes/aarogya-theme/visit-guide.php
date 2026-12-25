<?php
defined('ABSPATH') || exit;
$licence = is_page('drug-licence');
$settings = aarogya_theme_settings();
$links = $licence
    ? ['pharmacist'=>['person','Pharmacist registration'], 'about'=>['file','About the pharmacy']]
    : ['medicine-stock'=>['search','Medicine availability & prices'], 'drug-licence'=>['file','View drug licence']];
?>
<aside class="visit-guide" aria-labelledby="guide-title">
    <div class="visit-panel">
        <div class="eyebrow"><?php echo $licence ? 'Pharmacy records' : 'Before your visit'; ?></div>
        <h2 id="guide-title"><?php echo $licence ? 'Questions about the licence?' : 'Speak with the pharmacist'; ?></h2>
        <p><?php echo $licence ? 'Have the licence number and premises address handy when you contact the pharmacy about this record.' : 'Contact the pharmacy to confirm when the pharmacist will be available.'; ?></p>
        <?php if (!empty($settings['hours'])): ?>
            <div class="visit-hours"><?php echo aarogya_theme_icon('clock'); ?><div>Pharmacy hours<br><strong><?php echo esc_html($settings['hours']); ?></strong></div></div>
        <?php endif; ?>
        <a class="btn" href="<?php echo esc_url(aarogya_page_url('contact')); ?>">Contact pharmacy <span aria-hidden="true">↗</span></a>
    </div>
    <?php foreach ($links as $slug=>[$icon,$label]): ?>
        <a class="visit-link" href="<?php echo esc_url(aarogya_page_url($slug)); ?>"><?php echo aarogya_theme_icon($icon); ?><span><?php echo esc_html($label); ?></span><span aria-hidden="true">→</span></a>
    <?php endforeach; ?>
</aside>
