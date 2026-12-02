<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest;

use LVT\OnlineExam\Core\Registerable;
use LVT\OnlineExam\Rest\Controllers\ClassesController;
use LVT\OnlineExam\Rest\Controllers\HealthController;
use LVT\OnlineExam\Rest\Controllers\MeController;
use LVT\OnlineExam\Rest\Controllers\StudentsController;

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
    }
}
