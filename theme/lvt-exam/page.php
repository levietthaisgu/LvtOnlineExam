<?php
get_header();
while (have_posts()) :
    the_post();
    ?>
    <article class="sheet">
        <h1><?php the_title(); ?></h1>
        <?php the_content(); ?>
    </article>
    <?php
endwhile;
get_footer();
