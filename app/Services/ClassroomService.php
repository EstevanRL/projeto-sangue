<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DatabaseConnection;
use App\Repositories\ClassroomRepository;
use Throwable;

final class ClassroomService
{
    private function repository(): ?ClassroomRepository
    {
        $pdo = DatabaseConnection::get();
        return $pdo ? new ClassroomRepository($pdo) : null;
    }

    public function createRoom(array $user): array
    {
        if (($user['perfil'] ?? '') !== 'professor') {
            return $this->error('Somente contas de professor podem criar salas.', 403);
        }

        $repo = $this->repository();
        if (!$repo) {
            return $this->error('O banco de dados está indisponível.', 503);
        }

        $activeRoom = $repo->findActiveRoomForTeacher((int) $user['id']);
        if ($activeRoom) {
            $repo->finalizeExpiredRoom((int) $activeRoom['id']);
            if ($repo->findActiveRoomForTeacher((int) $user['id'])) {
                return $this->error('Você já possui uma sala aguardando alunos ou com quiz em andamento/pausado.', 409);
            }
        }

        try {
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $code = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
                if (!$repo->findRoomByCode($code)) {
                    $room = $repo->createRoom((int) $user['id'], $code);
                    return ['success' => true, 'data' => $this->roomSummary($repo, $room, true)];
                }
            }
        } catch (Throwable $exception) {
            return $this->error('Não foi possível criar a sala. Tente novamente.', 503);
        }

        return $this->error('Não foi possível gerar um código exclusivo. Tente novamente.', 503);
    }

    public function joinRoom(array $user, string $rawCode): array
    {
        if (($user['perfil'] ?? '') !== 'aluno') {
            return $this->error('Somente contas de aluno podem entrar em uma sala.', 403);
        }

        $code = strtoupper(preg_replace('/\s+/', '', trim($rawCode)) ?? '');
        if (!preg_match('/^[A-F0-9]{6}$/', $code)) {
            return $this->error('Digite um código de sala válido, com 6 caracteres.', 422);
        }

        $repo = $this->repository();
        if (!$repo) {
            return $this->error('O banco de dados está indisponível.', 503);
        }

        $room = $repo->findRoomByCode($code);
        if (!$room) {
            return $this->error('Não encontramos uma sala com esse código.', 404);
        }

        $repo->finalizeExpiredRoom((int) $room['id']);
        $room = $repo->findRoomById((int) $room['id']) ?? $room;
        $existing = $repo->findParticipant((int) $room['id'], (int) $user['id']);

        if (!$existing && $room['status'] !== 'aguardando') {
            return $this->error('Essa sala já começou ou foi encerrada e não aceita novas entradas.', 409);
        }
        if ($existing && $room['status'] === 'encerrada') {
            return $this->error('Essa sala já foi encerrada. Consulte o resultado no painel do quiz.', 409);
        }

        $latest = $repo->findLatestRoomForStudent((int) $user['id']);
        if ($latest) {
            $repo->finalizeExpiredRoom((int) $latest['id']);
            $latest = $repo->findRoomById((int) $latest['id']) ?? $latest;
        }
        if (!$existing && $latest && in_array($latest['status'], ['aguardando', 'em_andamento', 'pausada'], true)) {
            return $this->error('Você já está participando de outra sala. Termine essa atividade antes de entrar em outra.', 409);
        }

        try {
            $participant = $repo->joinRoom((int) $room['id'], (int) $user['id']);
            if (!$participant) {
                return $this->error('O professor acabou de liberar o quiz. Esta sala não aceita novas entradas.', 409);
            }

            return ['success' => true, 'data' => [
                'room' => $this->roomSummary($repo, $room, false),
                'participant' => $this->participantSummary($participant),
                'answers' => (new QuizScoringService())->annotateAnswers($repo->answers((int) $participant['id'])),
            ]];
        } catch (Throwable $exception) {
            return $this->error('Não foi possível entrar na sala. Tente novamente.', 503);
        }
    }

    public function startRoom(array $user, int $roomId, int $durationMinutes): array
    {
        if (($user['perfil'] ?? '') !== 'professor') {
            return $this->error('Somente o professor responsável pode iniciar a sala.', 403);
        }
        if ($durationMinutes < 1 || $durationMinutes > 180) {
            return $this->error('Escolha um tempo entre 1 e 180 minutos.', 422);
        }

        $repo = $this->repository();
        if (!$repo) {
            return $this->error('O banco de dados está indisponível.', 503);
        }

        $room = $repo->findRoomById($roomId);
        if (!$room || (int) $room['professor_id'] !== (int) $user['id']) {
            return $this->error('Sala não encontrada.', 404);
        }
        if ($room['status'] !== 'aguardando') {
            return $this->error('Essa sala não está aguardando início.', 409);
        }
        if ($repo->participantCount($roomId) < 1) {
            return $this->error('Aguarde pelo menos um aluno entrar antes de iniciar.', 409);
        }

        if (!$repo->startRoom($roomId, $durationMinutes)) {
            return $this->error('Não foi possível iniciar a sala. Atualize a página e tente novamente.', 409);
        }

        return ['success' => true, 'message' => 'Quiz liberado. O cronômetro começou a contar.'];
    }

    public function pauseRoom(array $user, int $roomId): array
    {
        if (($user['perfil'] ?? '') !== 'professor') {
            return $this->error('Somente professores podem pausar o quiz.', 403);
        }
        $repo = $this->repository();
        if (!$repo) return $this->error('O banco de dados está indisponível.', 503);
        $room = $repo->findRoomById($roomId);
        if (!$room || (int) $room['professor_id'] !== (int) $user['id']) {
            return $this->error('Sala não encontrada.', 404);
        }
        $result = $repo->pauseRoom($roomId);
        if ($result === 'expired') return $this->error('O tempo acabou antes da pausa. O ranking já foi fechado.', 409);
        if ($result !== 'paused') return $this->error('A sala não está em andamento ou já foi alterada.', 409);
        return ['success' => true, 'message' => 'Quiz pausado. O tempo restante foi preservado.'];
    }

    public function resumeRoom(array $user, int $roomId): array
    {
        if (($user['perfil'] ?? '') !== 'professor') {
            return $this->error('Somente professores podem retomar o quiz.', 403);
        }
        $repo = $this->repository();
        if (!$repo) return $this->error('O banco de dados está indisponível.', 503);
        $room = $repo->findRoomById($roomId);
        if (!$room || (int) $room['professor_id'] !== (int) $user['id']) {
            return $this->error('Sala não encontrada.', 404);
        }
        $result = $repo->resumeRoom($roomId);
        if ($result === 'expired') return $this->error('Não há tempo restante. O ranking foi fechado.', 409);
        if ($result !== 'resumed') return $this->error('A sala não está pausada ou já foi alterada.', 409);
        return ['success' => true, 'message' => 'Quiz retomado. O cronômetro voltou a contar.'];
    }

    public function endRoom(array $user, int $roomId): array
    {
        if (($user['perfil'] ?? '') !== 'professor') {
            return $this->error('Somente professores podem encerrar o quiz.', 403);
        }
        $repo = $this->repository();
        if (!$repo) return $this->error('O banco de dados está indisponível.', 503);
        $room = $repo->findRoomById($roomId);
        if (!$room || (int) $room['professor_id'] !== (int) $user['id']) {
            return $this->error('Sala não encontrada.', 404);
        }
        if (!$repo->closeRoomByTeacher($roomId)) {
            return $this->error('A sala não está em andamento ou pausada.', 409);
        }
        return ['success' => true, 'message' => 'Quiz encerrado. O ranking final está disponível.'];
    }

    public function submitAnswer(array $user, int $roomId, int $questionNumber, int $answerIndex): array
    {
        if (($user['perfil'] ?? '') !== 'aluno') {
            return $this->error('Somente alunos podem responder ao quiz da sala.', 403);
        }
        if ($questionNumber < 1 || $questionNumber > 24 || $answerIndex < 0 || $answerIndex > 3) {
            return $this->error('Resposta inválida.', 422);
        }

        $repo = $this->repository();
        if (!$repo) {
            return $this->error('O banco de dados está indisponível.', 503);
        }

        try {
            $repo->finalizeExpiredRoom($roomId);
            $room = $repo->findRoomById($roomId);
            $participant = $repo->findParticipant($roomId, (int) $user['id']);
            if (!$room || !$participant) {
                return $this->error('Você não faz parte dessa sala.', 403);
            }
            if ($room['status'] === 'pausada') {
                return $this->error('O professor pausou o quiz. Aguarde a retomada para responder.', 409);
            }
            if ($room['status'] !== 'em_andamento' || in_array($participant['status'], ['concluido', 'tempo_esgotado'], true)) {
                return $this->error('O quiz foi encerrado ou não está aceitando respostas.', 409);
            }

            $expectedQuestion = (int) $participant['respostas'] + 1;
            if ($questionNumber !== $expectedQuestion) {
                return $this->error('A sequência de perguntas não corresponde ao progresso salvo. Atualize a página para continuar.', 409);
            }

            $score = (new QuizScoringService())->evaluate($questionNumber, $answerIndex, (int) $participant['sequencia_atual']);
            if (!$score['success']) {
                return $this->error($score['message'], (int) $score['status']);
            }

            $correct = (bool) $score['data']['correct'];
            $correctIndex = (int) $score['data']['correct_index'];
            $streak = (int) $score['data']['streak'];
            $correctCount = (int) $participant['acertos'] + ($correct ? 1 : 0);
            $xpEarned = (int) $score['data']['xp_earned'];
            $totalXp = (int) $participant['pontuacao_xp'] + $xpEarned;

            $result = $repo->saveAnswer($roomId, (int) $participant['id'], $questionNumber, $answerIndex, $correct, $xpEarned, $totalXp, $correctCount, $streak);
            if (!$result['accepted']) {
                if (!empty($result['expired'])) {
                    return $this->error('O tempo definido pelo professor terminou. Suas respostas anteriores foram consideradas no ranking.', 409);
                }
                if (!empty($result['paused'])) {
                    return $this->error('O professor pausou o quiz. Aguarde a retomada para responder.', 409);
                }
                return $this->error('A sala foi encerrada ou seu progresso mudou. Atualize a página para consultar o resultado.', 409);
            }

            $updated = $repo->findParticipant($roomId, (int) $user['id']);
            return ['success' => true, 'data' => [
                'correct' => $correct,
                'correct_index' => $correctIndex,
                'xp_earned' => $xpEarned,
                'total_xp' => $totalXp,
                'correct_count' => $correctCount,
                'streak' => $streak,
                'answered_count' => (int) ($updated['respostas'] ?? $questionNumber),
                'finished' => $result['finished'],
                'room_finished' => $result['room_finished'] ?? false,
            ]];
        } catch (Throwable $exception) {
            return $this->error('Não foi possível salvar sua resposta. Tente novamente.', 503);
        }
    }

    public function state(array $user): array
    {
        $repo = $this->repository();
        if (!$repo) {
            return $this->error('O banco de dados está indisponível.', 503);
        }

        $profile = (string) ($user['perfil'] ?? '');
        if ($profile === 'professor') {
            $room = $repo->findActiveRoomForTeacher((int) $user['id']) ?? $repo->findLatestRoomForTeacher((int) $user['id']);
            if (!$room) {
                return ['success' => true, 'data' => ['room' => null]];
            }
            $repo->finalizeExpiredRoom((int) $room['id']);
            $room = $repo->findRoomById((int) $room['id']) ?? $room;

            return ['success' => true, 'data' => [
                'room' => $this->roomSummary($repo, $room, true),
                'participants' => $repo->participants((int) $room['id']),
                'ranking' => $room['status'] === 'encerrada' ? $repo->ranking((int) $room['id']) : [],
            ]];
        }

        if ($profile === 'aluno') {
            $room = $repo->findLatestRoomForStudent((int) $user['id']);
            if (!$room) {
                return ['success' => true, 'data' => ['room' => null]];
            }
            $repo->finalizeExpiredRoom((int) $room['id']);
            $room = $repo->findRoomById((int) $room['id']) ?? $room;
            $participant = $repo->findParticipant((int) $room['id'], (int) $user['id']);

            return ['success' => true, 'data' => [
                'room' => $this->roomSummary($repo, $room, false),
                'participant' => $participant ? $this->participantSummary($participant) : null,
                'answers' => $participant ? (new QuizScoringService())->annotateAnswers($repo->answers((int) $participant['id'])) : [],
            ]];
        }

        return $this->error('Esse tipo de conta não pode participar das salas.', 403);
    }

    private function roomSummary(ClassroomRepository $repo, array $room, bool $includeRoster): array
    {
        return [
            'id' => (int) $room['id'],
            'codigo' => $room['codigo'],
            'status' => $room['status'],
            'professor_nome' => $room['professor_nome'],
            'participantes' => $repo->participantCount((int) $room['id']),
            'include_roster' => $includeRoster,
            'tempo_minutos' => isset($room['tempo_minutos']) ? (int) $room['tempo_minutos'] : null,
            'segundos_restantes' => max(0, (int) ($room['segundos_restantes'] ?? 0)),
            'termina_em' => $room['termina_em'] ?? null,
            'motivo_encerramento' => $room['motivo_encerramento'] ?? null,
        ];
    }

    private function participantSummary(array $participant): array
    {
        return [
            'id' => (int) $participant['id'],
            'status' => $participant['status'],
            'answered_count' => (int) $participant['respostas'],
            'total_xp' => (int) $participant['pontuacao_xp'],
            'correct_count' => (int) $participant['acertos'],
            'streak' => (int) $participant['sequencia_atual'],
        ];
    }

    private function error(string $message, int $status): array
    {
        return ['success' => false, 'message' => $message, 'status' => $status];
    }
}
