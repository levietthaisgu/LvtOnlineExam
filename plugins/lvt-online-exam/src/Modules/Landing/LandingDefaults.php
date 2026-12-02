<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Landing;

/**
 * Default published/draft payload for first install.
 */
final class LandingDefaults
{
    /**
     * @return array{general: array<string, mixed>, sections: list<array<string, mixed>>}
     */
    public static function payload(): array
    {
        $login = function_exists('wp_login_url') ? wp_login_url(admin_url()) : '/wp-login.php';
        $register = '#loe-cta';

        return array(
            'general' => array(
                'site_name' => 'LVT Online Exam',
                'logo_id' => 0,
                'favicon_id' => 0,
                'tagline' => 'Tổ chức kiểm tra trực tuyến cho giáo viên và học sinh.',
                'contact_email' => 'contact@example.com',
                'contact_phone' => '',
                'contact_address' => '',
                'seo_title' => 'LVT Online Exam — Thi trực tuyến thông minh',
                'seo_description' => 'Tạo đề thi, ngân hàng câu hỏi, chấm điểm tự động và theo dõi kết quả trên một nền tảng.',
                'og_image_id' => 0,
                'primary_color' => '#0B6BCB',
                'secondary_color' => '#0A4F8A',
                'font_family' => 'Manrope',
                'container_width' => '1280px',
                'header_bg' => '#ffffff',
                'footer_bg' => '#0B1F33',
                'login_url' => $login,
                'register_url' => $register,
                'replace_front_page' => true,
            ),
            'sections' => array(
                self::section('header', 'Header', 10, true, array(
                    'logo_id' => 0,
                    'site_name' => 'LVT Online Exam',
                    'menu' => array(
                        array('label' => 'Trang chủ', 'href' => '#loe-hero', 'enabled' => true),
                        array('label' => 'Tính năng', 'href' => '#loe-features', 'enabled' => true),
                        array('label' => 'Quy trình', 'href' => '#loe-workflow', 'enabled' => true),
                        array('label' => 'Thư viện câu hỏi', 'href' => '#loe-library', 'enabled' => true),
                    ),
                    'login_text' => 'Đăng nhập',
                    'login_url' => $login,
                    'register_text' => 'Đăng ký',
                    'register_url' => $register,
                    'bg_color' => '#ffffff',
                    'text_color' => '#0B1F33',
                ), true),
                self::section('hero', 'Hero Banner', 20, true, array(
                    'badge' => 'Dành cho giáo viên hiện đại',
                    'heading' => 'Tạo đề thi trực tuyến dễ dàng – Quản lý kết quả thông minh.',
                    'description' => 'Nền tảng giúp giáo viên xây dựng ngân hàng câu hỏi, tạo đề thi, giao bài kiểm tra và theo dõi kết quả học sinh chỉ trên một hệ thống.',
                    'cta1_text' => 'Bắt đầu miễn phí',
                    'cta1_url' => $register,
                    'cta2_text' => 'Đăng nhập',
                    'cta2_url' => $login,
                    'image_id' => 0,
                    'image_secondary_id' => 0,
                    'bg_color' => '',
                    'bg_image_id' => 0,
                    'content_position' => 'left',
                    'image_position' => 'right',
                )),
                self::section('benefits', 'Benefits', 30, true, array(
                    'heading' => 'Lợi ích nổi bật',
                    'description' => 'Giúp giáo viên tiết kiệm thời gian và nắm bắt tiến độ học tập rõ ràng.',
                    'items' => array(
                        array('id' => 'b1', 'icon' => 'bolt', 'title' => 'Tạo đề thi nhanh chóng', 'description' => 'Soạn đề từ ngân hàng câu hỏi chỉ trong vài phút.', 'enabled' => true),
                        array('id' => 'b2', 'icon' => 'check', 'title' => 'Chấm điểm tự động', 'description' => 'Tự động chấm trắc nghiệm, multi-select và điền khuyết.', 'enabled' => true),
                        array('id' => 'b3', 'icon' => 'users', 'title' => 'Quản lý học sinh', 'description' => 'Tổ chức lớp học, danh sách học sinh và giao đề theo lớp.', 'enabled' => true),
                        array('id' => 'b4', 'icon' => 'chart', 'title' => 'Theo dõi kết quả', 'description' => 'Xem điểm, thống kê và phân tích nhanh sau mỗi kỳ thi.', 'enabled' => true),
                    ),
                )),
                self::section('features', 'Features', 40, true, array(
                    'heading' => 'Tính năng chính',
                    'description' => 'Đầy đủ công cụ để tổ chức kỳ thi trực tuyến chuyên nghiệp.',
                    'items' => array(
                        array('id' => 'f1', 'icon' => 'bank', 'image_id' => 0, 'title' => 'Ngân hàng câu hỏi', 'description' => 'Nhiều loại câu hỏi, phân môn và chủ đề.', 'link' => '', 'enabled' => true),
                        array('id' => 'f2', 'icon' => 'file', 'image_id' => 0, 'title' => 'Tạo đề thi', 'description' => 'Cấu hình thời gian, điểm và xuất bản đề dễ dàng.', 'link' => '', 'enabled' => true),
                        array('id' => 'f3', 'icon' => 'class', 'image_id' => 0, 'title' => 'Quản lý lớp học', 'description' => 'Gắn học sinh vào lớp và giao bài theo nhóm.', 'link' => '', 'enabled' => true),
                        array('id' => 'f4', 'icon' => 'shuffle', 'image_id' => 0, 'title' => 'Trộn câu hỏi và đáp án', 'description' => 'Giảm gian lận với đề được xáo trộn thông minh.', 'link' => '', 'enabled' => true),
                        array('id' => 'f5', 'icon' => 'stats', 'image_id' => 0, 'title' => 'Thống kê kết quả', 'description' => 'Biểu đồ và báo cáo theo đề, lớp, học sinh.', 'link' => '', 'enabled' => true),
                        array('id' => 'f6', 'icon' => 'table', 'image_id' => 0, 'title' => 'Import/Export CSV', 'description' => 'Nhập xuất CSV cho học sinh, câu hỏi và kết quả.', 'link' => '', 'enabled' => true),
                    ),
                )),
                self::section('workflow', 'Workflow', 50, true, array(
                    'heading' => 'Quy trình sử dụng',
                    'description' => 'Bốn bước để bắt đầu tổ chức thi trực tuyến.',
                    'items' => array(
                        array('id' => 'w1', 'icon' => 'user-plus', 'image_id' => 0, 'title' => 'Đăng ký tài khoản giáo viên', 'description' => 'Tạo tài khoản và đăng nhập vào bảng điều khiển.', 'enabled' => true),
                        array('id' => 'w2', 'icon' => 'edit', 'image_id' => 0, 'title' => 'Xây dựng ngân hàng câu hỏi', 'description' => 'Thêm câu hỏi theo môn, chủ đề và mức độ.', 'enabled' => true),
                        array('id' => 'w3', 'icon' => 'share', 'image_id' => 0, 'title' => 'Tạo đề thi và chia sẻ link', 'description' => 'Xuất bản đề và gửi đường dẫn làm bài cho học sinh.', 'enabled' => true),
                        array('id' => 'w4', 'icon' => 'eye', 'image_id' => 0, 'title' => 'Theo dõi kết quả học sinh', 'description' => 'Chấm bài, xem điểm và phân tích kết quả.', 'enabled' => true),
                    ),
                )),
                self::section('library', 'Question Library', 60, true, array(
                    'heading' => 'Thư viện câu hỏi công khai',
                    'description' => 'Chia sẻ và tái sử dụng câu hỏi đã được duyệt giữa các giáo viên — tiết kiệm thời gian soạn đề.',
                    'image_id' => 0,
                    'cta_text' => 'Khám phá thư viện',
                    'cta_url' => $login,
                    'show_featured' => false,
                    'featured_question_ids' => array(),
                )),
                self::section('cta', 'CTA', 70, true, array(
                    'heading' => 'Sẵn sàng tổ chức kỳ thi tiếp theo?',
                    'description' => 'Đăng ký ngay để tạo ngân hàng câu hỏi và giao đề thi chỉ trong vài phút.',
                    'button_text' => 'Đăng ký giáo viên',
                    'button_url' => '#loe-cta',
                    'bg_color' => '#0B6BCB',
                    'bg_image_id' => 0,
                    'form_enabled' => true,
                    'form_title' => 'Đăng ký giáo viên',
                )),
                self::section('footer', 'Footer', 80, true, array(
                    'logo_id' => 0,
                    'description' => 'LVT Online Exam — nền tảng thi trực tuyến cho nhà trường và giáo viên.',
                    'email' => 'contact@example.com',
                    'phone' => '',
                    'address' => '',
                    'links' => array(
                        array('label' => 'Đăng nhập', 'href' => $login, 'enabled' => true),
                        array('label' => 'Tính năng', 'href' => '#loe-features', 'enabled' => true),
                    ),
                    'copyright' => '© LVT Online Exam. All rights reserved.',
                    'social' => array(
                        array('label' => 'Facebook', 'href' => '', 'enabled' => false),
                        array('label' => 'YouTube', 'href' => '', 'enabled' => false),
                    ),
                ), true),
            ),
        );
    }

    /**
     * @param array<string, mixed> $content
     * @return array<string, mixed>
     */
    private static function section(string $key, string $title, int $order, bool $enabled, array $content, bool $required = false): array
    {
        return array(
            'key' => $key,
            'title' => $title,
            'enabled' => $enabled,
            'order' => $order,
            'required' => $required,
            'content' => $content,
        );
    }
}
