<?php
get_header();
?>
<section class="hero">
    <div>
        <p class="eyebrow">WordPress demo · làm bài trên máy này</p>
        <h1>LVT Thi trực tuyến</h1>
        <p class="lede">Chọn một đề mẫu, trả lời ba câu, rồi xem điểm ngay. Dữ liệu nằm trong MariaDB của bản demo, không gửi đi đâu khác.</p>
    </div>
    <div class="stamp">Demo</div>
</section>
<section class="grid" aria-label="Đề thi mẫu">
<?php
$exams = new WP_Query(array(
    'post_type' => 'de_thi',
    'posts_per_page' => 12,
    'orderby' => 'title',
    'order' => 'ASC',
));
if ($exams->have_posts()) {
    while ($exams->have_posts()) {
        $exams->the_post();
        get_template_part('template-parts/exam', 'card');
    }
    wp_reset_postdata();
} else {
    echo '<p class="notice">Chưa có đề thi. Hãy chạy scripts/cloud-start.sh để nạp dữ liệu mẫu.</p>';
}
?>
</section>
<?php
get_footer();
