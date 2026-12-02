<?php
/**
 * Minimal site seed for local/dev — no business exam data in Foundation.
 *
 * Run with: wp eval-file /seed.php
 */

update_option('blogdescription', 'LVT Online Exam — WordPress plugin foundation');
update_option('show_on_front', 'posts');

// Remove leftover demo quiz posts from the retired lvt-exam plugin if present.
$slugs = array('toan-lop-12', 'tieng-anh-b1', 'lich-su-viet-nam');
foreach ($slugs as $slug) {
    $posts = get_posts(
        array(
            'name' => $slug,
            'post_type' => 'post',
            'post_status' => 'any',
            'numberposts' => 1,
        )
    );
    if ($posts) {
        wp_delete_post($posts[0]->ID, true);
    }
}

$legacy = get_posts(
    array(
        'post_type' => 'de_thi',
        'post_status' => 'any',
        'numberposts' => -1,
        'fields' => 'ids',
    )
);
foreach ($legacy as $id) {
    wp_delete_post((int) $id, true);
}

echo "Foundation seed complete.\n";
