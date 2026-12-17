<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

$controller = new \App\Controllers\QuizController(new \App\Services\QuizScoringService());
\App\Core\ApiKernel::post([$controller, 'answer']);
