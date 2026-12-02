<?php
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="site-header">
    <a class="brand" href="<?php echo esc_url(home_url('/')); ?>">
        <strong><?php bloginfo('name'); ?></strong>
        <span><?php bloginfo('description'); ?></span>
    </a>
    <nav class="nav" aria-label="Chính">
        <a href="<?php echo esc_url(home_url('/')); ?>">Trang chủ</a>
        <a href="<?php echo esc_url(get_post_type_archive_link('de_thi')); ?>">Đề thi</a>
    </nav>
</header>
<main class="wrap">
