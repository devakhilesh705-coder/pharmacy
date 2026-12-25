<?php defined('ABSPATH') || exit; get_header(); ?>
<main id="main">
<?php while (have_posts()): the_post();
    $credentials = is_page(['drug-licence','pharmacist']) && !post_password_required();
?>
<section class="page-head">
    <div class="wrap">
        <div class="crumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home</a> / <?php the_title(); ?></div>
        <h1><?php the_title(); ?></h1>
    </div>
</section>
<section class="section">
    <div class="wrap page-content<?php if ($credentials) echo ' credentials'; ?>">
        <?php if ($credentials): ?>
            <div class="records"><?php the_content(); ?></div>
            <?php get_template_part('visit-guide'); ?>
        <?php else: the_content(); endif; ?>
    </div>
</section>
<?php endwhile; ?>
</main>
<?php get_footer(); ?>
