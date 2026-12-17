<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DatabaseConnection;
use App\Core\JsonResponse;
use App\Core\Request;
use App\Core\SessionManager;
use App\Repositories\ClassroomRepository;
use App\Services\QuizScoringService;

final class QuizController
{
    public function __construct(private QuizScoringService $service)
    {
    }

    public function answer(): void
    {
        $user = SessionManager::currentUser();
        if ($user && ($user['perfil'] ?? '') === 'aluno') {
            $pdo = DatabaseConnection::get();
            if (!$pdo) {
                JsonResponse::error('Não foi possível verificar sua participação em uma sala. Tente novamente.', 503);
            }

            $classrooms = new ClassroomRepository($pdo);
            $room = $classrooms->findLatestRoomForStudent((int) $user['id']);
            if ($room) {
                $classrooms->finalizeExpiredRoom((int) $room['id']);
                $room = $classrooms->findRoomById((int) $room['id']) ?? $room;
                if (in_array($room['status'], ['aguardando', 'em_andamento', 'pausada'], true)) {
                    JsonResponse::error('Você está participando de um quiz em sala. Aguarde o professor liberar ou encerrar a atividade.', 409);
                }
            }
        }

        $input = Request::json();
        $result = $this->service->evaluate(
            (int) ($input['pergunta'] ?? 0),
            (int) ($input['resposta'] ?? -1),
            (int) ($input['sequencia'] ?? 0)
        );
        if (!$result['success']) {
            JsonResponse::error($result['message'], (int) $result['status']);
        }
        JsonResponse::success($result['data']);
    }
}
