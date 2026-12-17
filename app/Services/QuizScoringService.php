<?php
declare(strict_types=1);

namespace App\Services;

final class QuizScoringService
{
    // Índices das alternativas corretas (começando em zero), mantidos apenas no servidor.
    private const ANSWERS = [0, 1, 2, 2, 0, 3, 0, 2, 1, 2, 3, 2, 1, 0, 2, 1, 0, 1, 0, 2, 2, 1, 2, 0];
    private const LEVELS = [1, 1, 1, 1, 1, 1, 2, 2, 2, 2, 2, 2, 3, 3, 3, 3, 3, 3, 4, 4, 4, 4, 4, 4];

    public function evaluate(int $questionNumber, int $answerIndex, int $currentStreak): array
    {
        if ($questionNumber < 1 || $questionNumber > count(self::ANSWERS) || $answerIndex < 0 || $answerIndex > 3) {
            return ['success' => false, 'message' => 'Resposta inválida.', 'status' => 422];
        }

        $correctIndex = self::ANSWERS[$questionNumber - 1];
        $correct = $answerIndex === $correctIndex;
        $streak = $correct ? max(0, $currentStreak) + 1 : 0;
        $earned = $correct ? 50 + self::LEVELS[$questionNumber - 1] * 50 + ($streak >= 3 ? 25 : 0) : 0;

        return [
            'success' => true,
            'data' => [
                'correct' => $correct,
                'correct_index' => $correctIndex,
                'xp_earned' => $earned,
                'streak' => $streak,
            ],
        ];
    }

    public function annotateAnswers(array $answers): array
    {
        foreach ($answers as &$answer) {
            $questionNumber = (int) ($answer['pergunta_numero'] ?? 0);
            $answer['correct_index'] = ($questionNumber >= 1 && $questionNumber <= count(self::ANSWERS))
                ? self::ANSWERS[$questionNumber - 1]
                : null;
        }
        unset($answer);
        return $answers;
    }
}
