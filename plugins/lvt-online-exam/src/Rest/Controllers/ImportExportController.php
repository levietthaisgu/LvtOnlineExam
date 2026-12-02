<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Controllers;

use LVT\OnlineExam\Modules\ImportExport\ImportExportService;
use LVT\OnlineExam\Rest\Middleware\TeacherAuthMiddleware;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class ImportExportController
{
    private ImportExportService $io;

    private TeacherAuthMiddleware $middleware;

    public function __construct(
        ?ImportExportService $io = null,
        ?TeacherAuthMiddleware $middleware = null
    ) {
        $this->io = $io ?? new ImportExportService();
        $this->middleware = $middleware ?? new TeacherAuthMiddleware();
    }

    public function register(): void
    {
        register_rest_route(
            'loe/v1',
            '/import/templates/students',
            array(
                'methods' => 'GET',
                'callback' => array($this, 'studentsTemplate'),
                'permission_callback' => array($this->middleware, 'canImportExport'),
            )
        );

        register_rest_route(
            'loe/v1',
            '/import/templates/questions',
            array(
                'methods' => 'GET',
                'callback' => array($this, 'questionsTemplate'),
                'permission_callback' => array($this->middleware, 'canImportExport'),
            )
        );

        register_rest_route(
            'loe/v1',
            '/students/import',
            array(
                'methods' => 'POST',
                'callback' => array($this, 'importStudents'),
                'permission_callback' => array($this->middleware, 'canImportExport'),
            )
        );

        register_rest_route(
            'loe/v1',
            '/questions/import',
            array(
                'methods' => 'POST',
                'callback' => array($this, 'importQuestions'),
                'permission_callback' => array($this->middleware, 'canImportExport'),
            )
        );

        register_rest_route(
            'loe/v1',
            '/exams/(?P<id>\d+)/export',
            array(
                'methods' => 'GET',
                'callback' => array($this, 'exportExam'),
                'permission_callback' => array($this->middleware, 'canImportExport'),
            )
        );

        register_rest_route(
            'loe/v1',
            '/import/logs',
            array(
                'methods' => 'GET',
                'callback' => array($this, 'logs'),
                'permission_callback' => array($this->middleware, 'canImportExport'),
            )
        );
    }

    public function studentsTemplate(): WP_REST_Response
    {
        return new WP_REST_Response($this->io->studentsTemplate(), 200);
    }

    public function questionsTemplate(): WP_REST_Response
    {
        return new WP_REST_Response($this->io->questionsTemplate(), 200);
    }

    public function importStudents(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $csv = $this->extractCsv($request);
        if ($csv instanceof WP_Error) {
            return $csv;
        }
        $result = $this->io->importStudents($csv['content'], $csv['filename']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function importQuestions(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $csv = $this->extractCsv($request);
        if ($csv instanceof WP_Error) {
            return $csv;
        }
        $result = $this->io->importQuestions($csv['content'], $csv['filename']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function exportExam(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->io->exportExamResults((int) $request['id']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function logs(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->io->listLogs(
            (int) $request->get_param('page') ?: 1,
            (int) $request->get_param('per_page') ?: 20
        );

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    /**
     * @return array{content: string, filename: string}|WP_Error
     */
    private function extractCsv(WP_REST_Request $request): array|WP_Error
    {
        $files = $request->get_file_params();
        if (!empty($files['file']) && is_array($files['file']) && ($files['file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $tmp = (string) ($files['file']['tmp_name'] ?? '');
            $name = (string) ($files['file']['name'] ?? 'upload.csv');
            if ($tmp === '' || !is_readable($tmp)) {
                return new WP_Error('loe_invalid', __('Could not read uploaded file.', 'lvt-online-exam'), array('status' => 400));
            }
            $content = file_get_contents($tmp);
            if ($content === false || trim($content) === '') {
                return new WP_Error('loe_invalid', __('Uploaded CSV is empty.', 'lvt-online-exam'), array('status' => 400));
            }

            return array(
                'content' => $content,
                'filename' => $name !== '' ? $name : 'upload.csv',
            );
        }

        $params = $request->get_json_params();
        if (!is_array($params)) {
            $params = $request->get_params();
        }
        $content = (string) ($params['csv'] ?? '');
        if (trim($content) === '') {
            return new WP_Error(
                'loe_invalid',
                __('Provide a CSV file upload (file) or csv text body.', 'lvt-online-exam'),
                array('status' => 400)
            );
        }

        return array(
            'content' => $content,
            'filename' => (string) ($params['filename'] ?? 'import.csv'),
        );
    }
}
