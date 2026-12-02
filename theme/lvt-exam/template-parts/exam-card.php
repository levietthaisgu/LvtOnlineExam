<?php
$subject = (string) get_post_meta(get_the_ID(), 'mon', true);
$minutes = (string) get_post_meta(get_the_ID(), 'thoi_gian', true);
$count = (string) get_post_meta(get_the_ID(), 'so_cau', true);
?>
<article class="exam-card">
    <?php if ($subject !== '') : ?>
        <p class="chip"><?php echo esc_html($subject); ?></p>
    <?php endif; ?>
    <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
    <p><?php echo esc_html(get_the_excerpt()); ?></p>
    <p class="meta"><?php echo esc_html($minutes); ?> phút · <?php echo esc_html($count); ?> câu</p>
    <a class="button" href="<?php the_permalink(); ?>">Làm bài</a>
</article>
