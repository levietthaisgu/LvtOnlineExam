<?php
/**
 * Idempotent demo exams as normal WordPress posts.
 *
 * Run with: wp eval-file /seed.php
 */

$exams = array(
    array(
        'slug' => 'toan-lop-12',
        'title' => 'Toán lớp 12',
        'subject' => 'Toán',
        'minutes' => 15,
        'excerpt' => 'Ba câu rút gọn: đạo hàm, giới hạn và logarit.',
        'content' => "Đây là bài viết WordPress thông thường. Form trắc nghiệm bên dưới do plugin <strong>LVT Đề thi mẫu</strong> gắn vào.",
        'questions' => array(
            array(
                'prompt' => 'Đạo hàm của f(x) = x² là hàm nào?',
                'choices' => array('x', '2x', 'x²', '2'),
                'answer' => 1,
            ),
            array(
                'prompt' => 'Giới hạn lim(x→0) sin(x)/x bằng bao nhiêu?',
                'choices' => array('0', '1', '∞', 'Không tồn tại'),
                'answer' => 1,
            ),
            array(
                'prompt' => 'ln(e³) bằng bao nhiêu?',
                'choices' => array('e³', '1', '3', '0'),
                'answer' => 2,
            ),
        ),
    ),
    array(
        'slug' => 'tieng-anh-b1',
        'title' => 'Tiếng Anh B1',
        'subject' => 'Tiếng Anh',
        'minutes' => 10,
        'excerpt' => 'Ba câu rút gọn về giới từ, từ vựng và đồng nghĩa.',
        'content' => 'Bài viết mẫu dùng cấu trúc post mặc định của WordPress.',
        'questions' => array(
            array(
                'prompt' => 'She has lived here ___ 2019.',
                'choices' => array('for', 'since', 'at', 'in'),
                'answer' => 1,
            ),
            array(
                'prompt' => 'Từ trái nghĩa với "ancient" là từ nào?',
                'choices' => array('old', 'modern', 'historic', 'early'),
                'answer' => 1,
            ),
            array(
                'prompt' => 'Từ đồng nghĩa với "rapid" là từ nào?',
                'choices' => array('slow', 'rare', 'fast', 'late'),
                'answer' => 2,
            ),
        ),
    ),
    array(
        'slug' => 'lich-su-viet-nam',
        'title' => 'Lịch sử Việt Nam',
        'subject' => 'Lịch sử',
        'minutes' => 10,
        'excerpt' => 'Ba mốc thời gian trong chương trình lịch sử phổ thông.',
        'content' => 'Nội dung bài viết nằm trong bảng posts như mọi bài WordPress khác.',
        'questions' => array(
            array(
                'prompt' => 'Chiến thắng Điện Biên Phủ diễn ra năm nào?',
                'choices' => array('1945', '1954', '1975', '1968'),
                'answer' => 1,
            ),
            array(
                'prompt' => 'Nhà Trần đánh tan cuộc xâm lược Nguyên–Mông lần thứ nhất vào năm nào?',
                'choices' => array('938', '1077', '1258', '1427'),
                'answer' => 2,
            ),
            array(
                'prompt' => 'Tuyên ngôn Độc lập được đọc tại Quảng trường Ba Đình năm nào?',
                'choices' => array('1930', '1945', '1954', '1976'),
                'answer' => 1,
            ),
        ),
    ),
);

// Remove the earlier custom-post-type demos if they still exist.
$legacy = get_posts(
    array(
        'post_type' => 'de_thi',
        'post_status' => 'any',
        'numberposts' => -1,
        'fields' => 'ids',
    )
);
foreach ($legacy as $legacy_id) {
    wp_delete_post((int) $legacy_id, true);
}

$hello = get_page_by_path('hello-world', OBJECT, 'post');
if ($hello instanceof WP_Post) {
    wp_delete_post($hello->ID, true);
}

foreach ($exams as $exam) {
    $existing = get_posts(
        array(
            'name' => $exam['slug'],
            'post_type' => 'post',
            'post_status' => 'any',
            'numberposts' => 1,
        )
    );

    $postarr = array(
        'post_type' => 'post',
        'post_status' => 'publish',
        'post_title' => $exam['title'],
        'post_name' => $exam['slug'],
        'post_excerpt' => $exam['excerpt'],
        'post_content' => $exam['content'],
    );

    if ($existing) {
        $postarr['ID'] = $existing[0]->ID;
    }

    $post_id = wp_insert_post($postarr, true);
    if (is_wp_error($post_id)) {
        fwrite(STDERR, $post_id->get_error_message() . "\n");
        exit(1);
    }

    update_post_meta($post_id, 'lvt_mon', $exam['subject']);
    update_post_meta($post_id, 'lvt_thoi_gian', (string) $exam['minutes']);
    update_post_meta($post_id, 'lvt_so_cau', (string) count($exam['questions']));
    update_post_meta(
        $post_id,
        'lvt_cau_hoi',
        wp_json_encode($exam['questions'], JSON_UNESCAPED_UNICODE)
    );
}

update_option('blogdescription', 'Demo WordPress cho kỳ thi trực tuyến');
update_option('show_on_front', 'posts');
echo "Seeded " . count($exams) . " normal posts.\n";
