<?php
/**
 * @var array<string, mixed> $content
 */
if (!defined('ABSPATH')) {
    exit;
}
$img = (string) ($content['image_url'] ?? '');
?>
<section class="loe-lp-section loe-lp-library" id="loe-library" data-loe-reveal>
    <div class="loe-lp-container loe-lp-library__grid">
        <div class="loe-lp-library__copy">
            <h2><?php echo esc_html((string) ($content['heading'] ?? '')); ?></h2>
            <div class="loe-lp-library__desc"><?php echo wp_kses_post((string) ($content['description'] ?? '')); ?></div>
            <?php if (!empty($content['cta_text'])) : ?>
                <a class="loe-lp-btn loe-lp-btn--primary" href="<?php echo esc_url((string) ($content['cta_url'] ?? '#')); ?>">
                    <?php echo esc_html((string) $content['cta_text']); ?>
                </a>
            <?php endif; ?>
        </div>
        <div class="loe-lp-library__media">
            <?php if ($img !== '') : ?>
                <img src="<?php echo esc_url($img); ?>" alt="" />
            <?php else : ?>
                <div class="loe-lp-library__card">
                    <p class="loe-lp-library__eyebrow"><?php echo esc_html__('Public · Approved', 'lvt-online-exam'); ?></p>
                    <h3><?php echo esc_html__('Câu hỏi được duyệt sẵn sàng để sao chép', 'lvt-online-exam'); ?></h3>
                    <p><?php echo esc_html__('Giáo viên duyệt thư viện, xem trước và dùng lại trong ngân hàng riêng — không lộ đáp án trong danh sách công khai.', 'lvt-online-exam'); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
