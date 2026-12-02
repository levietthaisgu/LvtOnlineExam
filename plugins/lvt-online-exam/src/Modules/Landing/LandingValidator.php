<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Landing;

/**
 * Sanitize / validate landing page payloads before save.
 */
final class LandingValidator
{
    private const SECTION_KEYS = array('header', 'hero', 'benefits', 'features', 'workflow', 'library', 'cta', 'footer');

    /**
     * @param array<string, mixed> $payload
     * @return array{general: array<string, mixed>, sections: list<array<string, mixed>>}| \WP_Error
     */
    public function sanitizePayload(array $payload)
    {
        $defaults = LandingDefaults::payload();
        $generalIn = isset($payload['general']) && is_array($payload['general']) ? $payload['general'] : array();
        $general = $this->sanitizeGeneral($generalIn, $defaults['general']);

        $sectionsIn = isset($payload['sections']) && is_array($payload['sections']) ? $payload['sections'] : array();
        $byKey = array();
        foreach ($sectionsIn as $row) {
            if (!is_array($row) || empty($row['key']) || !is_string($row['key'])) {
                continue;
            }
            $key = sanitize_key($row['key']);
            if (!in_array($key, self::SECTION_KEYS, true)) {
                continue;
            }
            $byKey[$key] = $row;
        }

        $sections = array();
        foreach ($defaults['sections'] as $def) {
            $key = (string) $def['key'];
            $row = $byKey[$key] ?? $def;
            $required = !empty($def['required']);
            $enabled = $required ? true : !empty($row['enabled']);
            $order = isset($row['order']) ? (int) $row['order'] : (int) $def['order'];
            $contentIn = isset($row['content']) && is_array($row['content']) ? $row['content'] : array();
            $contentDef = is_array($def['content']) ? $def['content'] : array();
            $sections[] = array(
                'key' => $key,
                'title' => sanitize_text_field((string) ($row['title'] ?? $def['title'])),
                'enabled' => $enabled,
                'order' => $order,
                'required' => $required,
                'content' => $this->sanitizeSectionContent($key, $contentIn, $contentDef),
            );
        }

        usort($sections, static function (array $a, array $b): int {
            return ((int) $a['order']) <=> ((int) $b['order']);
        });

        // Normalize order steps 10,20,...
        $i = 1;
        foreach ($sections as &$section) {
            $section['order'] = $i * 10;
            ++$i;
        }
        unset($section);

        return array(
            'general' => $general,
            'sections' => $sections,
        );
    }

    /**
     * @param array<string, mixed> $in
     * @param array<string, mixed> $defaults
     * @return array<string, mixed>
     */
    private function sanitizeGeneral(array $in, array $defaults): array
    {
        $out = $defaults;
        $out['site_name'] = sanitize_text_field((string) ($in['site_name'] ?? $defaults['site_name']));
        $out['logo_id'] = $this->attachmentId($in['logo_id'] ?? 0);
        $out['favicon_id'] = $this->attachmentId($in['favicon_id'] ?? 0);
        $out['tagline'] = sanitize_text_field((string) ($in['tagline'] ?? $defaults['tagline']));
        $out['contact_email'] = sanitize_email((string) ($in['contact_email'] ?? $defaults['contact_email']));
        $out['contact_phone'] = sanitize_text_field((string) ($in['contact_phone'] ?? ''));
        $out['contact_address'] = sanitize_text_field((string) ($in['contact_address'] ?? ''));
        $out['seo_title'] = sanitize_text_field((string) ($in['seo_title'] ?? $defaults['seo_title']));
        $out['seo_description'] = sanitize_textarea_field((string) ($in['seo_description'] ?? $defaults['seo_description']));
        $out['og_image_id'] = $this->attachmentId($in['og_image_id'] ?? 0);
        $out['primary_color'] = $this->color((string) ($in['primary_color'] ?? $defaults['primary_color']), $defaults['primary_color']);
        $out['secondary_color'] = $this->color((string) ($in['secondary_color'] ?? $defaults['secondary_color']), $defaults['secondary_color']);
        $out['font_family'] = $this->fontFamily((string) ($in['font_family'] ?? $defaults['font_family']));
        $out['container_width'] = $this->cssSize((string) ($in['container_width'] ?? $defaults['container_width']), $defaults['container_width']);
        $out['header_bg'] = $this->color((string) ($in['header_bg'] ?? $defaults['header_bg']), $defaults['header_bg']);
        $out['footer_bg'] = $this->color((string) ($in['footer_bg'] ?? $defaults['footer_bg']), $defaults['footer_bg']);
        $out['login_url'] = $this->url((string) ($in['login_url'] ?? $defaults['login_url']), $defaults['login_url']);
        $out['register_url'] = $this->url((string) ($in['register_url'] ?? $defaults['register_url']), $defaults['register_url']);
        $out['replace_front_page'] = !empty($in['replace_front_page']);

        return $out;
    }

    /**
     * @param array<string, mixed> $in
     * @param array<string, mixed> $defaults
     * @return array<string, mixed>
     */
    private function sanitizeSectionContent(string $key, array $in, array $defaults): array
    {
        return match ($key) {
            'header' => $this->sanitizeHeader($in, $defaults),
            'hero' => $this->sanitizeHero($in, $defaults),
            'benefits', 'features', 'workflow' => $this->sanitizeItemsSection($key, $in, $defaults),
            'library' => $this->sanitizeLibrary($in, $defaults),
            'cta' => $this->sanitizeCta($in, $defaults),
            'footer' => $this->sanitizeFooter($in, $defaults),
            default => $defaults,
        };
    }

    /**
     * @param array<string, mixed> $in
     * @param array<string, mixed> $defaults
     * @return array<string, mixed>
     */
    private function sanitizeHeader(array $in, array $defaults): array
    {
        $menu = array();
        $rawMenu = isset($in['menu']) && is_array($in['menu']) ? $in['menu'] : ($defaults['menu'] ?? array());
        foreach ($rawMenu as $item) {
            if (!is_array($item)) {
                continue;
            }
            $menu[] = array(
                'label' => sanitize_text_field((string) ($item['label'] ?? '')),
                'href' => $this->href((string) ($item['href'] ?? '#')),
                'enabled' => !empty($item['enabled']),
            );
        }

        return array(
            'logo_id' => $this->attachmentId($in['logo_id'] ?? 0),
            'site_name' => sanitize_text_field((string) ($in['site_name'] ?? $defaults['site_name'])),
            'menu' => $menu,
            'login_text' => sanitize_text_field((string) ($in['login_text'] ?? $defaults['login_text'])),
            'login_url' => $this->url((string) ($in['login_url'] ?? $defaults['login_url']), (string) $defaults['login_url']),
            'register_text' => sanitize_text_field((string) ($in['register_text'] ?? $defaults['register_text'])),
            'register_url' => $this->url((string) ($in['register_url'] ?? $defaults['register_url']), (string) $defaults['register_url']),
            'bg_color' => $this->color((string) ($in['bg_color'] ?? $defaults['bg_color']), (string) $defaults['bg_color']),
            'text_color' => $this->color((string) ($in['text_color'] ?? $defaults['text_color']), (string) $defaults['text_color']),
        );
    }

    /**
     * @param array<string, mixed> $in
     * @param array<string, mixed> $defaults
     * @return array<string, mixed>
     */
    private function sanitizeHero(array $in, array $defaults): array
    {
        return array(
            'badge' => sanitize_text_field((string) ($in['badge'] ?? '')),
            'heading' => sanitize_text_field((string) ($in['heading'] ?? $defaults['heading'])),
            'description' => $this->kses((string) ($in['description'] ?? $defaults['description'])),
            'cta1_text' => sanitize_text_field((string) ($in['cta1_text'] ?? '')),
            'cta1_url' => $this->url((string) ($in['cta1_url'] ?? ''), (string) ($defaults['cta1_url'] ?? '')),
            'cta2_text' => sanitize_text_field((string) ($in['cta2_text'] ?? '')),
            'cta2_url' => $this->url((string) ($in['cta2_url'] ?? ''), (string) ($defaults['cta2_url'] ?? '')),
            'image_id' => $this->attachmentId($in['image_id'] ?? 0),
            'image_secondary_id' => $this->attachmentId($in['image_secondary_id'] ?? 0),
            'bg_color' => $this->color((string) ($in['bg_color'] ?? ''), ''),
            'bg_image_id' => $this->attachmentId($in['bg_image_id'] ?? 0),
            'content_position' => in_array(($in['content_position'] ?? 'left'), array('left', 'right', 'center'), true)
                ? (string) $in['content_position'] : 'left',
            'image_position' => in_array(($in['image_position'] ?? 'right'), array('left', 'right', 'none'), true)
                ? (string) $in['image_position'] : 'right',
        );
    }

    /**
     * @param array<string, mixed> $in
     * @param array<string, mixed> $defaults
     * @return array<string, mixed>
     */
    private function sanitizeItemsSection(string $key, array $in, array $defaults): array
    {
        $items = array();
        $raw = isset($in['items']) && is_array($in['items']) ? $in['items'] : ($defaults['items'] ?? array());
        foreach ($raw as $item) {
            if (!is_array($item)) {
                continue;
            }
            $row = array(
                'id' => sanitize_key((string) ($item['id'] ?? uniqid('i', false))),
                'icon' => sanitize_key((string) ($item['icon'] ?? '')),
                'title' => sanitize_text_field((string) ($item['title'] ?? '')),
                'description' => $this->kses((string) ($item['description'] ?? '')),
                'enabled' => !empty($item['enabled']),
            );
            if ($key === 'features' || $key === 'workflow') {
                $row['image_id'] = $this->attachmentId($item['image_id'] ?? 0);
            }
            if ($key === 'features') {
                $row['link'] = $this->href((string) ($item['link'] ?? ''));
            }
            $items[] = $row;
        }

        return array(
            'heading' => sanitize_text_field((string) ($in['heading'] ?? $defaults['heading'] ?? '')),
            'description' => $this->kses((string) ($in['description'] ?? $defaults['description'] ?? '')),
            'items' => $items,
        );
    }

    /**
     * @param array<string, mixed> $in
     * @param array<string, mixed> $defaults
     * @return array<string, mixed>
     */
    private function sanitizeLibrary(array $in, array $defaults): array
    {
        $ids = array();
        $rawIds = isset($in['featured_question_ids']) && is_array($in['featured_question_ids'])
            ? $in['featured_question_ids'] : array();
        foreach ($rawIds as $id) {
            $n = (int) $id;
            if ($n > 0) {
                $ids[] = $n;
            }
        }

        return array(
            'heading' => sanitize_text_field((string) ($in['heading'] ?? $defaults['heading'])),
            'description' => $this->kses((string) ($in['description'] ?? $defaults['description'])),
            'image_id' => $this->attachmentId($in['image_id'] ?? 0),
            'cta_text' => sanitize_text_field((string) ($in['cta_text'] ?? '')),
            'cta_url' => $this->url((string) ($in['cta_url'] ?? ''), (string) ($defaults['cta_url'] ?? '')),
            'show_featured' => !empty($in['show_featured']),
            'featured_question_ids' => array_values(array_unique($ids)),
        );
    }

    /**
     * @param array<string, mixed> $in
     * @param array<string, mixed> $defaults
     * @return array<string, mixed>
     */
    private function sanitizeCta(array $in, array $defaults): array
    {
        return array(
            'heading' => sanitize_text_field((string) ($in['heading'] ?? $defaults['heading'])),
            'description' => $this->kses((string) ($in['description'] ?? $defaults['description'])),
            'button_text' => sanitize_text_field((string) ($in['button_text'] ?? '')),
            'button_url' => $this->url((string) ($in['button_url'] ?? ''), (string) ($defaults['button_url'] ?? '#loe-cta')),
            'bg_color' => $this->color((string) ($in['bg_color'] ?? $defaults['bg_color']), (string) $defaults['bg_color']),
            'bg_image_id' => $this->attachmentId($in['bg_image_id'] ?? 0),
            'form_enabled' => !isset($in['form_enabled']) ? !empty($defaults['form_enabled'] ?? true) : !empty($in['form_enabled']),
            'form_title' => sanitize_text_field((string) ($in['form_title'] ?? ($defaults['form_title'] ?? 'Đăng ký giáo viên'))),
        );
    }

    /**
     * @param array<string, mixed> $in
     * @param array<string, mixed> $defaults
     * @return array<string, mixed>
     */
    private function sanitizeFooter(array $in, array $defaults): array
    {
        $links = array();
        $rawLinks = isset($in['links']) && is_array($in['links']) ? $in['links'] : ($defaults['links'] ?? array());
        foreach ($rawLinks as $item) {
            if (!is_array($item)) {
                continue;
            }
            $links[] = array(
                'label' => sanitize_text_field((string) ($item['label'] ?? '')),
                'href' => $this->href((string) ($item['href'] ?? '')),
                'enabled' => !empty($item['enabled']),
            );
        }
        $social = array();
        $rawSocial = isset($in['social']) && is_array($in['social']) ? $in['social'] : ($defaults['social'] ?? array());
        foreach ($rawSocial as $item) {
            if (!is_array($item)) {
                continue;
            }
            $social[] = array(
                'label' => sanitize_text_field((string) ($item['label'] ?? '')),
                'href' => $this->url((string) ($item['href'] ?? ''), ''),
                'enabled' => !empty($item['enabled']),
            );
        }

        return array(
            'logo_id' => $this->attachmentId($in['logo_id'] ?? 0),
            'description' => $this->kses((string) ($in['description'] ?? $defaults['description'])),
            'email' => sanitize_email((string) ($in['email'] ?? '')),
            'phone' => sanitize_text_field((string) ($in['phone'] ?? '')),
            'address' => sanitize_text_field((string) ($in['address'] ?? '')),
            'links' => $links,
            'copyright' => sanitize_text_field((string) ($in['copyright'] ?? $defaults['copyright'])),
            'social' => $social,
        );
    }

    private function attachmentId(mixed $value): int
    {
        $id = (int) $value;
        if ($id <= 0) {
            return 0;
        }
        if (get_post_type($id) !== 'attachment') {
            return 0;
        }
        $mime = (string) get_post_mime_type($id);
        if ($mime === '' || strpos($mime, 'image/') !== 0) {
            return 0;
        }

        return $id;
    }

    private function color(string $value, string $fallback): string
    {
        $value = trim($value);
        if ($value === '') {
            return $fallback;
        }
        if (preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value)) {
            return strtoupper($value);
        }

        return $fallback;
    }

    private function fontFamily(string $value): string
    {
        $allowed = array('Manrope', 'Plus Jakarta Sans', 'Source Sans 3', 'IBM Plex Sans');
        return in_array($value, $allowed, true) ? $value : 'Manrope';
    }

    private function cssSize(string $value, string $fallback): string
    {
        $value = trim($value);
        if (preg_match('/^\d{2,4}(px|rem|%)$/', $value)) {
            return $value;
        }

        return $fallback;
    }

    private function url(string $value, string $fallback): string
    {
        $value = trim($value);
        if ($value === '') {
            return $fallback;
        }
        if (str_starts_with($value, '#')) {
            return $this->href($value);
        }
        $clean = esc_url_raw($value);
        return $clean !== '' ? $clean : $fallback;
    }

    private function href(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (str_starts_with($value, '#')) {
            return '#' . sanitize_html_class(ltrim($value, '#'));
        }

        return esc_url_raw($value);
    }

    private function kses(string $value): string
    {
        return wp_kses($value, array(
            'br' => array(),
            'strong' => array(),
            'em' => array(),
            'a' => array('href' => array(), 'title' => array(), 'rel' => array(), 'target' => array()),
            'p' => array(),
        ));
    }
}
