<?php
get_header();
if (have_posts()) {
    while (have_posts()) {
        the_post();
        ?>
        <article class="sheet">
            <h1><?php the_title(); ?></h1>
            <?php the_content(); ?>
        </article>
        <?php
    }
} else {
    echo '<p class="notice">Chưa có nội dung.</p>';
}
get_footer();
