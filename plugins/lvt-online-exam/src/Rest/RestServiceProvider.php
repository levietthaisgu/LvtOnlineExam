<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest;

use LVT\OnlineExam\Core\Registerable;
use LVT\OnlineExam\Rest\Controllers\ClassesController;
use LVT\OnlineExam\Rest\Controllers\ConnectionsController;
use LVT\OnlineExam\Rest\Controllers\HealthController;
use LVT\OnlineExam\Rest\Controllers\MeController;
use LVT\OnlineExam\Rest\Controllers\StudentsController;
use LVT\OnlineExam\Rest\Controllers\AnalyticsController;
use LVT\OnlineExam\Rest\Controllers\AttemptsController;
use LVT\OnlineExam\Rest\Controllers\ExamsController;
use LVT\OnlineExam\Rest\Controllers\GradingController;
use LVT\OnlineExam\Rest\Controllers\ImportExportController;
use LVT\OnlineExam\Rest\Controllers\LandingController;
use LVT\OnlineExam\Rest\Controllers\LibraryController;
use LVT\OnlineExam\Rest\Controllers\QuestionsController;
use LVT\OnlineExam\Rest\Controllers\SubjectsController;
use LVT\OnlineExam\Rest\Controllers\SuperAdminController;
use LVT\OnlineExam\Rest\Controllers\TopicsController;

final class RestServiceProvider implements Registerable
{
    public function register(): void
    {
        add_action('rest_api_init', array($this, 'routes'));
    }

    public function routes(): void
    {
        (new HealthController())->register();
        (new MeController())->register();
        (new ClassesController())->register();
        (new StudentsController())->register();
        (new SubjectsController())->register();
        (new TopicsController())->register();
        (new QuestionsController())->register();
        (new ExamsController())->register();
        (new AttemptsController())->register();
        (new GradingController())->register();
        (new AnalyticsController())->register();
        (new ImportExportController())->register();
        (new LibraryController())->register();
        (new SuperAdminController())->register();
        (new LandingController())->register();
        (new ConnectionsController())->register();
    }
}
