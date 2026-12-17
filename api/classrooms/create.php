<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

$controller = new \App\Controllers\ClassroomController(new \App\Services\ClassroomService());
\App\Core\ApiKernel::post([$controller, 'create']);
