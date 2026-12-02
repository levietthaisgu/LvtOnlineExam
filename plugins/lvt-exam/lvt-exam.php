<?php
/**
 * Plugin Name: LVT Đề thi mẫu
 * Description: Thêm bài trắc nghiệm ngắn vào bài viết WordPress thông thường qua meta.
 * Version: 1.0.0
 * Author: LVT
 * Text Domain: lvt-exam
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Append a quiz form to a normal post when question meta is present.
 */
add_filter('the_content', function ($content) {
    if (!is_singular('post') || !in_the_loop() || !is_main_query()) {
        return $content;
    }

    $post_id = get_the_ID();
    $questions = json_decode((string) get_post_meta($post_id, 'lvt_cau_hoi', true), true);
    if (!is_array($questions) || $questions === array()) {
        return $content;
    }

    $subject = (string) get_post_meta($post_id, 'lvt_mon', true);
    $minutes = (string) get_post_meta($post_id, 'lvt_thoi_gian', true);
    $submitted = false;
    $score = 0;
    $picks = array();

    if (
        isset($_SERVER['REQUEST_METHOD'])
        && 'POST' === $_SERVER['REQUEST_METHOD']
        && isset($_POST['lvt_quiz_nonce'])
        && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['lvt_quiz_nonce'])), 'lvt_quiz_' . $post_id)
    ) {
        $submitted = true;
        $raw_picks = (isset($_POST['q']) && is_array($_POST['q'])) ? wp_unslash($_POST['q']) : array();
        foreach ($questions as $index => $question) {
            $pick = isset($raw_picks[$index]) ? (int) $raw_picks[$index] : -1;
            $picks[$index] = $pick;
            $answer = isset($question['answer']) ? (int) $question['answer'] : -2;
            if ($pick === $answer) {
                $score++;
            }
        }
    }

    ob_start();
    ?>
    <div class="lvt-exam">
        <p class="lvt-exam__meta">
            <?php if ($subject !== '') : ?>
                <strong><?php echo esc_html($subject); ?></strong> ·
            <?php endif; ?>
            <?php echo esc_html($minutes); ?> phút · <?php echo esc_html((string) count($questions)); ?> câu demo
        </p>
        <?php if ($submitted) : ?>
            <p class="lvt-exam__result" id="ket-qua">
                Điểm của bạn: <strong><?php echo esc_html($score . '/' . count($questions)); ?></strong> câu đúng.
            </p>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url(get_permalink($post_id)); ?>">
            <?php wp_nonce_field('lvt_quiz_' . $post_id, 'lvt_quiz_nonce'); ?>
            <?php foreach ($questions as $index => $question) :
                $prompt = isset($question['prompt']) ? (string) $question['prompt'] : '';
                $choices = (isset($question['choices']) && is_array($question['choices'])) ? $question['choices'] : array();
                $answer = isset($question['answer']) ? (int) $question['answer'] : -2;
                $pick = isset($picks[$index]) ? (int) $picks[$index] : -1;
                ?>
                <fieldset class="lvt-exam__question">
                    <legend>
                        <strong>Câu <?php echo esc_html((string) ($index + 1)); ?>.</strong>
                        <?php echo esc_html($prompt); ?>
                    </legend>
                    <?php foreach ($choices as $choice_index => $choice) :
                        $class = 'lvt-exam__choice';
                        if ($submitted && $choice_index === $answer) {
                            $class .= ' is-right';
                        } elseif ($submitted && $choice_index === $pick) {
                            $class .= ' is-wrong';
                        }
                        ?>
                        <label class="<?php echo esc_attr($class); ?>">
                            <input
                                type="radio"
                                name="q[<?php echo esc_attr((string) $index); ?>]"
                                value="<?php echo esc_attr((string) $choice_index); ?>"
                                <?php checked($pick, $choice_index); ?>
                            >
                            <span><?php echo esc_html((string) $choice); ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>
            <p>
                <button type="submit"><?php echo $submitted ? 'Nộp lại' : 'Nộp bài'; ?></button>
            </p>
        </form>
    </div>
    <?php
    return $content . ob_get_clean();
});

add_action('wp_enqueue_scripts', function () {
    if (!is_singular('post')) {
        return;
    }
    $css = '
    .lvt-exam { margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid #dcdcde; }
    .lvt-exam__meta { color: #646970; }
    .lvt-exam__result { padding: .75rem 1rem; background: #edfaef; border-radius: 4px; }
    .lvt-exam__question { margin: 1rem 0; padding: .75rem 0 0; border: 0; border-top: 1px solid #f0f0f1; }
    .lvt-exam__choice { display: flex; gap: .5rem; align-items: flex-start; margin: .4rem 0; padding: .5rem .75rem; border: 1px solid #dcdcde; border-radius: 4px; }
    .lvt-exam__choice.is-right { border-color: #00a32a; background: #edfaef; }
    .lvt-exam__choice.is-wrong { border-color: #d63638; background: #fcf0f1; }
    ';
    wp_register_style('lvt-exam', false, array(), '1.0.0');
    wp_enqueue_style('lvt-exam');
    wp_add_inline_style('lvt-exam', $css);
});
