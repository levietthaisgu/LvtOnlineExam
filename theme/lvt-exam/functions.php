<?php
/**
 * LVT exam demo theme.
 */

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('excerpt');
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('lvt-exam', get_stylesheet_uri(), array(), '1.0.1');
});

add_action('init', function () {
    register_post_type('de_thi', array(
        'labels' => array(
            'name' => 'Đề thi',
            'singular_name' => 'Đề thi',
            'add_new_item' => 'Thêm đề thi',
        ),
        'public' => true,
        'has_archive' => true,
        'menu_icon' => 'dashicons-welcome-learn-more',
        'rewrite' => array('slug' => 'de-thi'),
        'supports' => array('title', 'editor', 'excerpt'),
        'show_in_rest' => true,
    ));
});

add_action('after_switch_theme', function () {
    flush_rewrite_rules();
});
