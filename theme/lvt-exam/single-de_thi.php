<?php
get_header();
while (have_posts()) :
    the_post();
    $questions = json_decode((string) get_post_meta(get_the_ID(), 'cau_hoi', true), true);
    if (!is_array($questions)) {
        $questions = array();
    }
    $subject = (string) get_post_meta(get_the_ID(), 'mon', true);
    $minutes = (string) get_post_meta(get_the_ID(), 'thoi_gian', true);
    $submitted = false;
    $score = 0;
    $picks = array();

    if (
        isset($_SERVER['REQUEST_METHOD'])
        && 'POST' === $_SERVER['REQUEST_METHOD']
        && isset($_POST['lvt_quiz_nonce'])
        && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['lvt_quiz_nonce'])), 'lvt_quiz_' . get_the_ID())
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
    ?>
    <article class="sheet">
        <?php if ($subject !== '') : ?>
            <p class="chip"><?php echo esc_html($subject); ?></p>
        <?php endif; ?>
        <h1><?php the_title(); ?></h1>
        <p class="meta"><?php echo esc_html($minutes); ?> phút · <?php echo esc_html((string) count($questions)); ?> câu demo</p>
        <?php if ($submitted) : ?>
            <p class="result" id="ket-qua">Điểm của bạn: <strong><?php echo esc_html($score . '/' . count($questions)); ?></strong> câu đúng.</p>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url(get_permalink()); ?>">
            <?php wp_nonce_field('lvt_quiz_' . get_the_ID(), 'lvt_quiz_nonce'); ?>
            <?php foreach ($questions as $index => $question) :
                $prompt = isset($question['prompt']) ? (string) $question['prompt'] : '';
                $choices = (isset($question['choices']) && is_array($question['choices'])) ? $question['choices'] : array();
                $answer = isset($question['answer']) ? (int) $question['answer'] : -2;
                $pick = isset($picks[$index]) ? (int) $picks[$index] : -1;
                ?>
                <fieldset class="question">
                    <legend><h2>Câu <?php echo esc_html((string) ($index + 1)); ?>. <?php echo esc_html($prompt); ?></h2></legend>
                    <?php foreach ($choices as $choice_index => $choice) :
                        $class = 'choice';
                        if ($submitted && $choice_index === $answer) {
                            $class .= ' right';
                        } elseif ($submitted && $choice_index === $pick) {
                            $class .= ' wrong';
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
            <button class="submit" type="submit"><?php echo $submitted ? 'Nộp lại' : 'Nộp bài'; ?></button>
        </form>
    </article>
    <?php
endwhile;
get_footer();
