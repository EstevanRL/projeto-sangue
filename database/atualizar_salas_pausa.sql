-- Execute uma única vez no banco compatibilidade_sanguinea já existente.
-- Esta atualização preserva usuários, histórico, salas e respostas.
ALTER TABLE quiz_salas
    MODIFY status ENUM('aguardando', 'em_andamento', 'pausada', 'encerrada') NOT NULL DEFAULT 'aguardando',
    ADD COLUMN segundos_pausados INT UNSIGNED DEFAULT NULL AFTER termina_em,
    ADD COLUMN motivo_encerramento ENUM('tempo', 'professor', 'todos_concluiram') DEFAULT NULL AFTER segundos_pausados;
