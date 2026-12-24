<?php defined('ABSPATH') || exit; get_header(); ?>
<main id="main"><?php while(have_posts()): the_post(); ?><section class="page-head"><div class="wrap"><div class="crumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home</a> / <?php the_title(); ?></div><h1><?php the_title(); ?></h1></div></section><section class="section"><div class="wrap page-content"><?php the_content(); ?></div></section><?php endwhile; ?></main>
<?php get_footer(); ?>
