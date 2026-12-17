<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;
use Throwable;

final class ClassroomRepository
{
    private const ROOM_SELECT = "SELECT s.*, u.nome AS professor_nome,
        CASE
            WHEN s.termina_em IS NULL THEN 0
            ELSE GREATEST(0, TIMESTAMPDIFF(SECOND, CURRENT_TIMESTAMP, s.termina_em))
        END AS segundos_restantes
        FROM quiz_salas s
        INNER JOIN usuarios u ON u.id = s.professor_id";

    public function __construct(private PDO $pdo)
    {
    }

    public function createRoom(int $teacherId, string $code): array
    {
        $statement = $this->pdo->prepare("INSERT INTO quiz_salas (professor_id, codigo, status) VALUES (?, ?, 'aguardando')");
        $statement->execute([$teacherId, $code]);
        return $this->findRoomById((int) $this->pdo->lastInsertId()) ?? [];
    }

    public function findRoomById(int $roomId): ?array
    {
        $statement = $this->pdo->prepare(self::ROOM_SELECT . ' WHERE s.id = ? LIMIT 1');
        $statement->execute([$roomId]);
        return $statement->fetch() ?: null;
    }

    public function findRoomByCode(string $code): ?array
    {
        $statement = $this->pdo->prepare(self::ROOM_SELECT . ' WHERE s.codigo = ? LIMIT 1');
        $statement->execute([$code]);
        return $statement->fetch() ?: null;
    }

    public function findActiveRoomForTeacher(int $teacherId): ?array
    {
        $statement = $this->pdo->prepare(self::ROOM_SELECT . " WHERE s.professor_id = ? AND s.status IN ('aguardando', 'em_andamento') ORDER BY s.id DESC LIMIT 1");
        $statement->execute([$teacherId]);
        return $statement->fetch() ?: null;
    }

    public function findLatestRoomForTeacher(int $teacherId): ?array
    {
        $statement = $this->pdo->prepare(self::ROOM_SELECT . ' WHERE s.professor_id = ? ORDER BY s.id DESC LIMIT 1');
        $statement->execute([$teacherId]);
        return $statement->fetch() ?: null;
    }

    public function findLatestRoomForStudent(int $studentId): ?array
    {
        $statement = $this->pdo->prepare(self::ROOM_SELECT . ' INNER JOIN quiz_sala_alunos a ON a.sala_id = s.id WHERE a.aluno_id = ? ORDER BY a.id DESC LIMIT 1');
        $statement->execute([$studentId]);
        return $statement->fetch() ?: null;
    }

    public function findParticipant(int $roomId, int $studentId): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM quiz_sala_alunos WHERE sala_id = ? AND aluno_id = ? LIMIT 1');
        $statement->execute([$roomId, $studentId]);
        return $statement->fetch() ?: null;
    }

    public function joinRoom(int $roomId, int $studentId): ?array
    {
        // Bloqueia a sala enquanto valida a entrada. O início do quiz atualiza
        // a mesma linha, evitando que um aluno entre depois da liberação.
        $this->pdo->beginTransaction();
        try {
            $roomStatement = $this->pdo->prepare('SELECT status FROM quiz_salas WHERE id = ? FOR UPDATE');
            $roomStatement->execute([$roomId]);
            $room = $roomStatement->fetch();

            if (!$room) {
                $this->pdo->commit();
                return null;
            }

            // Um participante já registrado pode recuperar seu progresso após
            // recarregar a página, mesmo que o professor já tenha iniciado.
            $existing = $this->findParticipant($roomId, $studentId);
            if ($existing) {
                $this->pdo->commit();
                return $existing;
            }

            if ($room['status'] !== 'aguardando') {
                $this->pdo->commit();
                return null;
            }

            $statement = $this->pdo->prepare("INSERT INTO quiz_sala_alunos (sala_id, aluno_id, status) VALUES (?, ?, 'aguardando')");
            $statement->execute([$roomId, $studentId]);
            $participant = $this->findParticipant($roomId, $studentId);
            $this->pdo->commit();
            return $participant ?: null;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function startRoom(int $roomId, int $durationMinutes): bool
    {
        $durationMinutes = max(1, min(180, $durationMinutes));
        // O valor interpolado é inteiro e limitado acima; os demais dados seguem parametrizados.
        $sql = "UPDATE quiz_salas
            SET tempo_minutos = ?,
                status = 'em_andamento',
                iniciado_em = CURRENT_TIMESTAMP,
                termina_em = DATE_ADD(CURRENT_TIMESTAMP, INTERVAL {$durationMinutes} MINUTE)
            WHERE id = ? AND status = 'aguardando'";
        $statement = $this->pdo->prepare($sql);
        $statement->execute([$durationMinutes, $roomId]);
        return $statement->rowCount() === 1;
    }

    /**
     * Fecha uma sala cujo prazo terminou, mesmo que alguns alunos tenham saído
     * ou ainda não tenham respondido às 24 perguntas.
     */
    public function finalizeExpiredRoom(int $roomId): bool
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                'SELECT status, (termina_em IS NOT NULL AND termina_em <= CURRENT_TIMESTAMP) AS expirou
                 FROM quiz_salas WHERE id = ? FOR UPDATE'
            );
            $statement->execute([$roomId]);
            $room = $statement->fetch();

            if (!$room || $room['status'] !== 'em_andamento' || (int) $room['expirou'] !== 1) {
                $this->pdo->commit();
                return false;
            }

            $this->finalizeExpiredRoomLocked($roomId);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function finalizeExpiredRoomLocked(int $roomId): void
    {
        $participants = $this->pdo->prepare(
            "UPDATE quiz_sala_alunos
             SET status = 'tempo_esgotado',
                 finalizado_em = COALESCE(finalizado_em, CURRENT_TIMESTAMP)
             WHERE sala_id = ? AND status IN ('aguardando', 'respondendo')"
        );
        $participants->execute([$roomId]);

        $room = $this->pdo->prepare(
            "UPDATE quiz_salas
             SET status = 'encerrada', encerrado_em = COALESCE(encerrado_em, CURRENT_TIMESTAMP)
             WHERE id = ? AND status = 'em_andamento'"
        );
        $room->execute([$roomId]);
    }

    public function participants(int $roomId): array
    {
        $statement = $this->pdo->prepare('SELECT a.id AS participante_id, a.aluno_id, a.status, a.respostas, a.pontuacao_xp, a.acertos, a.sequencia_atual, a.entrou_em, a.finalizado_em, u.nome FROM quiz_sala_alunos a INNER JOIN usuarios u ON u.id = a.aluno_id WHERE a.sala_id = ? ORDER BY a.entrou_em ASC');
        $statement->execute([$roomId]);
        return $statement->fetchAll();
    }

    public function answers(int $participantId): array
    {
        $statement = $this->pdo->prepare('SELECT pergunta_numero, resposta, correta, xp_ganho FROM quiz_sala_respostas WHERE participante_id = ? ORDER BY pergunta_numero ASC');
        $statement->execute([$participantId]);
        return $statement->fetchAll();
    }

    public function saveAnswer(int $roomId, int $participantId, int $questionNumber, int $answerIndex, bool $correct, int $xpEarned, int $totalXp, int $correctCount, int $streak): array
    {
        $this->pdo->beginTransaction();
        try {
            // Bloqueia a linha da sala para impedir que uma resposta entre depois do prazo.
            $roomStatement = $this->pdo->prepare(
                'SELECT status, (termina_em IS NOT NULL AND termina_em <= CURRENT_TIMESTAMP) AS expirou
                 FROM quiz_salas WHERE id = ? FOR UPDATE'
            );
            $roomStatement->execute([$roomId]);
            $room = $roomStatement->fetch();

            if (!$room || $room['status'] !== 'em_andamento') {
                $this->pdo->commit();
                return ['accepted' => false, 'expired' => false, 'finished' => false];
            }

            if ((int) $room['expirou'] === 1) {
                $this->finalizeExpiredRoomLocked($roomId);
                $this->pdo->commit();
                return ['accepted' => false, 'expired' => true, 'finished' => false];
            }

            $participantStatement = $this->pdo->prepare(
                'SELECT status, respostas FROM quiz_sala_alunos WHERE id = ? AND sala_id = ? FOR UPDATE'
            );
            $participantStatement->execute([$participantId, $roomId]);
            $participant = $participantStatement->fetch();

            if (!$participant || $participant['status'] === 'concluido' || (int) $participant['respostas'] + 1 !== $questionNumber) {
                $this->pdo->commit();
                return ['accepted' => false, 'expired' => false, 'finished' => false];
            }

            $insert = $this->pdo->prepare('INSERT INTO quiz_sala_respostas (participante_id, pergunta_numero, resposta, correta, xp_ganho) VALUES (?, ?, ?, ?, ?)');
            $insert->execute([$participantId, $questionNumber, $answerIndex, $correct ? 1 : 0, $xpEarned]);

            $finished = $questionNumber >= 24;
            $update = $this->pdo->prepare(
                "UPDATE quiz_sala_alunos
                 SET respostas = ?, pontuacao_xp = ?, acertos = ?, sequencia_atual = ?, status = ?,
                     finalizado_em = CASE WHEN ? = 1 THEN CURRENT_TIMESTAMP ELSE finalizado_em END
                 WHERE id = ? AND sala_id = ?"
            );
            $update->execute([
                $questionNumber,
                $totalXp,
                $correctCount,
                $streak,
                $finished ? 'concluido' : 'respondendo',
                $finished ? 1 : 0,
                $participantId,
                $roomId,
            ]);

            // A sala permanece aberta até o prazo definido pelo professor.
            // Assim o ranking só é fechado quando o cronômetro termina.
            $this->pdo->commit();
            return ['accepted' => true, 'expired' => false, 'finished' => $finished];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function ranking(int $roomId): array
    {
        $statement = $this->pdo->prepare('SELECT u.nome, a.status, a.respostas, a.pontuacao_xp, a.acertos, a.finalizado_em FROM quiz_sala_alunos a INNER JOIN usuarios u ON u.id = a.aluno_id WHERE a.sala_id = ? ORDER BY a.pontuacao_xp DESC, a.acertos DESC, a.finalizado_em ASC, u.nome ASC');
        $statement->execute([$roomId]);
        return $statement->fetchAll();
    }

    public function participantCount(int $roomId): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM quiz_sala_alunos WHERE sala_id = ?');
        $statement->execute([$roomId]);
        return (int) $statement->fetchColumn();
    }
}
