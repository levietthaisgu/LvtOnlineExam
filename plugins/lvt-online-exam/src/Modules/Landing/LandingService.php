<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Landing;

use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Modules\Activity\ActivityLogService;
use WP_Error;

/**
 * Draft / published landing page content (WP options).
 */
final class LandingService
{
    public const OPTION_DRAFT = 'loe_landing_draft';

    public const OPTION_PUBLISHED = 'loe_landing_published';

    public const OPTION_META = 'loe_landing_meta';

    private LandingValidator $validator;

    private TeacherAuth $auth;

    private ActivityLogService $logs;

    public function __construct(
        ?LandingValidator $validator = null,
        ?TeacherAuth $auth = null,
        ?ActivityLogService $logs = null
    ) {
        $this->validator = $validator ?? new LandingValidator();
        $this->auth = $auth ?? new TeacherAuth();
        $this->logs = $logs ?? new ActivityLogService();
    }

    /**
     * Seed defaults once if neither draft nor published exists.
     */
    public function ensureDefaults(): void
    {
        $published = get_option(self::OPTION_PUBLISHED, null);
        $draft = get_option(self::OPTION_DRAFT, null);
        if (is_array($published) && is_array($draft)) {
            return;
        }

        $payload = LandingDefaults::payload();
        if (!is_array($published)) {
            add_option(self::OPTION_PUBLISHED, $payload, '', false);
        }
        if (!is_array($draft)) {
            add_option(self::OPTION_DRAFT, is_array($published) ? $published : $payload, '', false);
        }
        if (!is_array(get_option(self::OPTION_META, null))) {
            add_option(self::OPTION_META, array(
                'version' => 1,
                'published_at' => gmdate('c'),
                'published_by' => 0,
                'draft_updated_at' => gmdate('c'),
                'draft_updated_by' => 0,
            ), '', false);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getPublished(): array
    {
        $this->ensureDefaults();
        $data = get_option(self::OPTION_PUBLISHED, array());
        if (!is_array($data)) {
            $data = LandingDefaults::payload();
        }

        return $this->enrichMedia($data);
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function getDraft()
    {
        if (!$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Super Admin only.', 'lvt-online-exam'), array('status' => 403));
        }
        $this->ensureDefaults();
        $data = get_option(self::OPTION_DRAFT, array());
        if (!is_array($data)) {
            $data = LandingDefaults::payload();
        }

        return $this->enrichMedia($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function getMeta(): array
    {
        $this->ensureDefaults();
        $meta = get_option(self::OPTION_META, array());
        if (!is_array($meta)) {
            $meta = array();
        }

        return array_merge(array(
            'version' => 1,
            'published_at' => null,
            'published_by' => 0,
            'draft_updated_at' => null,
            'draft_updated_by' => 0,
        ), $meta);
    }

    /**
     * Public view: published unless SA preview with valid nonce.
     *
     * @return array{payload: array<string, mixed>, is_preview: bool}
     */
    public function resolvePublicView(bool $wantPreview, string $nonce): array
    {
        $this->ensureDefaults();
        if ($wantPreview && $this->auth->isSuperAdmin() && wp_verify_nonce($nonce, 'loe_landing_preview')) {
            $draft = get_option(self::OPTION_DRAFT, array());
            if (!is_array($draft)) {
                $draft = LandingDefaults::payload();
            }

            return array(
                'payload' => $this->enrichMedia($draft),
                'is_preview' => true,
            );
        }

        return array(
            'payload' => $this->getPublished(),
            'is_preview' => false,
        );
    }

    public function previewUrl(): string
    {
        $url = home_url('/loe/');
        if ($this->auth->isSuperAdmin()) {
            $url = add_query_arg(array(
                'loe_lp_preview' => '1',
                '_wpnonce' => wp_create_nonce('loe_landing_preview'),
            ), $url);
        }

        return $url;
    }

    public function publicUrl(): string
    {
        return home_url('/loe/');
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>|WP_Error
     */
    public function saveDraft(array $payload)
    {
        if (!$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Super Admin only.', 'lvt-online-exam'), array('status' => 403));
        }

        $clean = $this->validator->sanitizePayload($payload);
        if ($clean instanceof WP_Error) {
            return $clean;
        }

        update_option(self::OPTION_DRAFT, $clean, false);
        $meta = $this->getMeta();
        $meta['draft_updated_at'] = gmdate('c');
        $meta['draft_updated_by'] = (int) get_current_user_id();
        update_option(self::OPTION_META, $meta, false);

        $this->logs->record('landing.draft_saved', null, array(
            'sections' => count($clean['sections']),
        ));

        return $this->enrichMedia($clean);
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function publish()
    {
        if (!$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Super Admin only.', 'lvt-online-exam'), array('status' => 403));
        }

        $this->ensureDefaults();
        $draft = get_option(self::OPTION_DRAFT, array());
        if (!is_array($draft)) {
            return new WP_Error('loe_invalid', __('Draft missing.', 'lvt-online-exam'), array('status' => 400));
        }

        $clean = $this->validator->sanitizePayload($draft);
        if ($clean instanceof WP_Error) {
            return $clean;
        }

        update_option(self::OPTION_PUBLISHED, $clean, false);
        update_option(self::OPTION_DRAFT, $clean, false);
        $meta = $this->getMeta();
        $meta['version'] = (int) ($meta['version'] ?? 1) + 1;
        $meta['published_at'] = gmdate('c');
        $meta['published_by'] = (int) get_current_user_id();
        $meta['draft_updated_at'] = $meta['published_at'];
        $meta['draft_updated_by'] = $meta['published_by'];
        update_option(self::OPTION_META, $meta, false);

        $this->logs->record('landing.published', null, array('version' => $meta['version']));

        return array(
            'payload' => $this->enrichMedia($clean),
            'meta' => $meta,
        );
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function resetToDefaults()
    {
        if (!$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Super Admin only.', 'lvt-online-exam'), array('status' => 403));
        }

        $payload = LandingDefaults::payload();
        update_option(self::OPTION_DRAFT, $payload, false);
        $meta = $this->getMeta();
        $meta['draft_updated_at'] = gmdate('c');
        $meta['draft_updated_by'] = (int) get_current_user_id();
        update_option(self::OPTION_META, $meta, false);

        $this->logs->record('landing.reset_defaults', null, array());

        return $this->enrichMedia($payload);
    }

    /**
     * @param array{enabled?: bool, order?: int} $patch
     * @return array<string, mixed>|WP_Error
     */
    public function patchSection(string $key, array $patch)
    {
        if (!$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Super Admin only.', 'lvt-online-exam'), array('status' => 403));
        }

        $draft = $this->getDraft();
        if ($draft instanceof WP_Error) {
            return $draft;
        }

        $key = sanitize_key($key);
        $found = false;
        foreach ($draft['sections'] as &$section) {
            if (($section['key'] ?? '') !== $key) {
                continue;
            }
            $found = true;
            if (array_key_exists('enabled', $patch) && empty($section['required'])) {
                $section['enabled'] = !empty($patch['enabled']);
            }
            if (array_key_exists('order', $patch)) {
                $section['order'] = (int) $patch['order'];
            }
            if (isset($patch['content']) && is_array($patch['content'])) {
                $section['content'] = array_merge(
                    is_array($section['content'] ?? null) ? $section['content'] : array(),
                    $patch['content']
                );
            }
            if (isset($patch['title'])) {
                $section['title'] = sanitize_text_field((string) $patch['title']);
            }
        }
        unset($section);

        if (!$found) {
            return new WP_Error('loe_not_found', __('Section not found.', 'lvt-online-exam'), array('status' => 404));
        }

        return $this->saveDraft($draft);
    }

    /**
     * @param list<string> $orderedKeys
     * @return array<string, mixed>|WP_Error
     */
    public function reorderSections(array $orderedKeys)
    {
        if (!$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Super Admin only.', 'lvt-online-exam'), array('status' => 403));
        }

        $draft = $this->getDraft();
        if ($draft instanceof WP_Error) {
            return $draft;
        }

        $map = array();
        foreach ($draft['sections'] as $section) {
            $map[(string) $section['key']] = $section;
        }

        $sections = array();
        $order = 10;
        foreach ($orderedKeys as $key) {
            $key = sanitize_key((string) $key);
            if (!isset($map[$key])) {
                continue;
            }
            $row = $map[$key];
            $row['order'] = $order;
            $sections[] = $row;
            unset($map[$key]);
            $order += 10;
        }
        foreach ($map as $row) {
            $row['order'] = $order;
            $sections[] = $row;
            $order += 10;
        }

        $draft['sections'] = $sections;

        return $this->saveDraft($draft);
    }

    public function shouldReplaceFrontPage(): bool
    {
        $published = $this->getPublished();
        $general = is_array($published['general'] ?? null) ? $published['general'] : array();

        return !empty($general['replace_front_page']);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function enrichMedia(array $payload): array
    {
        $payload['general'] = $this->enrichGeneralMedia(
            is_array($payload['general'] ?? null) ? $payload['general'] : array()
        );

        if (!isset($payload['sections']) || !is_array($payload['sections'])) {
            $payload['sections'] = array();
        }

        foreach ($payload['sections'] as &$section) {
            if (!is_array($section)) {
                continue;
            }
            $content = is_array($section['content'] ?? null) ? $section['content'] : array();
            $section['content'] = $this->enrichContentMedia($content);
        }
        unset($section);

        return $payload;
    }

    /**
     * @param array<string, mixed> $general
     * @return array<string, mixed>
     */
    private function enrichGeneralMedia(array $general): array
    {
        foreach (array('logo_id', 'favicon_id', 'og_image_id') as $field) {
            $id = (int) ($general[$field] ?? 0);
            $urlKey = str_replace('_id', '_url', $field);
            $general[$urlKey] = $id > 0 ? (string) wp_get_attachment_image_url($id, 'full') : '';
        }

        return $general;
    }

    /**
     * @param array<string, mixed> $content
     * @return array<string, mixed>
     */
    private function enrichContentMedia(array $content): array
    {
        foreach (array('logo_id', 'image_id', 'image_secondary_id', 'bg_image_id') as $field) {
            if (!array_key_exists($field, $content)) {
                continue;
            }
            $id = (int) $content[$field];
            $urlKey = str_replace('_id', '_url', $field);
            $content[$urlKey] = $id > 0 ? (string) wp_get_attachment_image_url($id, 'full') : '';
        }

        if (isset($content['items']) && is_array($content['items'])) {
            foreach ($content['items'] as &$item) {
                if (!is_array($item) || !array_key_exists('image_id', $item)) {
                    continue;
                }
                $id = (int) $item['image_id'];
                $item['image_url'] = $id > 0 ? (string) wp_get_attachment_image_url($id, 'medium') : '';
            }
            unset($item);
        }

        return $content;
    }
}
