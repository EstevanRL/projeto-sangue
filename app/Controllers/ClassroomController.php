<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\JsonResponse;
use App\Core\Request;
use App\Core\SessionManager;
use App\Services\ClassroomService;

final class ClassroomController
{
    public function __construct(private ClassroomService $service)
    {
    }

    public function create(): void
    {
        $user = SessionManager::currentUser();
        if (!$user) JsonResponse::error('Entre na sua conta para continuar.', 401);
        $result = $this->service->createRoom($user);
        if (!$result['success']) JsonResponse::error($result['message'], (int) $result['status']);
        JsonResponse::success($result['data'], 'Sala criada com sucesso.');
    }

    public function join(): void
    {
        $user = SessionManager::currentUser();
        if (!$user) JsonResponse::error('Entre na sua conta para continuar.', 401);
        $input = Request::json();
        $result = $this->service->joinRoom($user, (string) ($input['codigo'] ?? ''));
        if (!$result['success']) JsonResponse::error($result['message'], (int) $result['status']);
        JsonResponse::success($result['data'], 'Você entrou na sala.');
    }

    public function start(): void
    {
        $user = SessionManager::currentUser();
        if (!$user) JsonResponse::error('Entre na sua conta para continuar.', 401);
        $input = Request::json();
        $result = $this->service->startRoom(
            $user,
            (int) ($input['sala_id'] ?? 0),
            (int) ($input['tempo_minutos'] ?? 15)
        );
        if (!$result['success']) JsonResponse::error($result['message'], (int) $result['status']);
        JsonResponse::success([], $result['message']);
    }

    public function pause(): void
    {
        $user = SessionManager::currentUser();
        if (!$user) JsonResponse::error('Entre na sua conta para continuar.', 401);
        $input = Request::json();
        $result = $this->service->pauseRoom($user, (int) ($input['sala_id'] ?? 0));
        if (!$result['success']) JsonResponse::error($result['message'], (int) $result['status']);
        JsonResponse::success([], $result['message']);
    }

    public function resume(): void
    {
        $user = SessionManager::currentUser();
        if (!$user) JsonResponse::error('Entre na sua conta para continuar.', 401);
        $input = Request::json();
        $result = $this->service->resumeRoom($user, (int) ($input['sala_id'] ?? 0));
        if (!$result['success']) JsonResponse::error($result['message'], (int) $result['status']);
        JsonResponse::success([], $result['message']);
    }

    public function end(): void
    {
        $user = SessionManager::currentUser();
        if (!$user) JsonResponse::error('Entre na sua conta para continuar.', 401);
        $input = Request::json();
        $result = $this->service->endRoom($user, (int) ($input['sala_id'] ?? 0));
        if (!$result['success']) JsonResponse::error($result['message'], (int) $result['status']);
        JsonResponse::success([], $result['message']);
    }

    public function answer(): void
    {
        $user = SessionManager::currentUser();
        if (!$user) JsonResponse::error('Entre na sua conta para continuar.', 401);
        $input = Request::json();
        $result = $this->service->submitAnswer(
            $user,
            (int) ($input['sala_id'] ?? 0),
            (int) ($input['pergunta'] ?? 0),
            (int) ($input['resposta'] ?? -1)
        );
        if (!$result['success']) JsonResponse::error($result['message'], (int) $result['status']);
        JsonResponse::success($result['data']);
    }

    public function state(): void
    {
        $user = SessionManager::currentUser();
        if (!$user) JsonResponse::error('Entre na sua conta para continuar.', 401);
        $result = $this->service->state($user);
        if (!$result['success']) JsonResponse::error($result['message'], (int) $result['status']);
        JsonResponse::success($result['data']);
    }
}
