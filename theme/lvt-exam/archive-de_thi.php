<?php
get_header();
?>
<section class="hero">
    <div>
        <p class="eyebrow">Danh sách</p>
        <h1>Đề thi</h1>
    </div>
</section>
<section class="grid">
<?php
if (have_posts()) {
    while (have_posts()) {
        the_post();
        get_template_part('template-parts/exam', 'card');
    }
} else {
    echo '<p class="notice">Chưa có đề thi.</p>';
}
?>
</section>
<?php
get_footer();
