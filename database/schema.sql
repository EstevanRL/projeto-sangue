-- COMPATIBILIDADE SANGUÍNEA — BANCO COMPLETO DA VERSÃO FINAL
-- MySQL 5.7+ / MariaDB compatível com InnoDB e utf8mb4.
--
-- IMPORTACAO AUTOMATICA — COMPATIBILIDADE SANGUINEA
-- Este arquivo cria e seleciona o banco de dados, depois recria todas as tabelas
-- utilizadas pela versao final do site.
-- Banco esperado pelo projeto: administrador_compatibilidade_sanguinea
-- ATENCAO: o usuario MySQL usado para importar precisa ter permissao CREATE DATABASE.
-- Em hospedagens compartilhadas, essa permissao pode ser restrita ao painel da hospedagem.

CREATE DATABASE IF NOT EXISTS administrador_compatibilidade_sanguinea
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE administrador_compatibilidade_sanguinea;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS quiz_sala_respostas;
DROP TABLE IF EXISTS quiz_sala_alunos;
DROP TABLE IF EXISTS quiz_salas;
DROP TABLE IF EXISTS consultas;
DROP TABLE IF EXISTS tentativas_login;
DROP TABLE IF EXISTS usuarios;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Contas de alunos e professores.
CREATE TABLE usuarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    senha VARCHAR(255) NOT NULL,
    perfil ENUM('aluno', 'professor') NOT NULL DEFAULT 'aluno',
    tipo_sanguineo ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') DEFAULT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_email (email),
    KEY idx_usuarios_perfil (perfil)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Histórico de consultas de compatibilidade/exploração.
CREATE TABLE consultas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id INT UNSIGNED NOT NULL,
    tipo1 ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    tipo2 ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    gestante ENUM('usuario', 'outra', 'tipo1', 'tipo2') NOT NULL,
    origem ENUM('consulta', 'explorar') NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_consultas_usuario_data (usuario_id, criado_em),
    CONSTRAINT fk_consultas_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Controle de tentativas de login para limitar tentativas inválidas.
CREATE TABLE tentativas_login (
    chave CHAR(64) NOT NULL,
    tentativas INT UNSIGNED NOT NULL DEFAULT 0,
    primeira_tentativa DATETIME NOT NULL,
    atualizado_em DATETIME NOT NULL,
    PRIMARY KEY (chave),
    KEY idx_tentativas_atualizado (atualizado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Salas criadas por professores.
CREATE TABLE quiz_salas (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    professor_id INT UNSIGNED NOT NULL,
    codigo CHAR(6) NOT NULL,
    status ENUM('aguardando', 'em_andamento', 'pausada', 'encerrada') NOT NULL DEFAULT 'aguardando',
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    iniciado_em DATETIME DEFAULT NULL,
    tempo_minutos SMALLINT UNSIGNED DEFAULT NULL,
    termina_em DATETIME DEFAULT NULL,
    segundos_pausados INT UNSIGNED DEFAULT NULL,
    motivo_encerramento ENUM('tempo', 'professor', 'todos_concluiram') DEFAULT NULL,
    encerrado_em DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_quiz_salas_codigo (codigo),
    KEY idx_quiz_salas_professor_status (professor_id, status),
    KEY idx_quiz_salas_status_prazo (status, termina_em),
    CONSTRAINT fk_quiz_salas_professor
        FOREIGN KEY (professor_id) REFERENCES usuarios (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Alunos participantes e seus resultados acumulados em cada sala.
CREATE TABLE quiz_sala_alunos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sala_id INT UNSIGNED NOT NULL,
    aluno_id INT UNSIGNED NOT NULL,
    status ENUM('aguardando', 'respondendo', 'concluido', 'tempo_esgotado') NOT NULL DEFAULT 'aguardando',
    respostas TINYINT UNSIGNED NOT NULL DEFAULT 0,
    pontuacao_xp INT UNSIGNED NOT NULL DEFAULT 0,
    acertos TINYINT UNSIGNED NOT NULL DEFAULT 0,
    sequencia_atual TINYINT UNSIGNED NOT NULL DEFAULT 0,
    entrou_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    finalizado_em DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_quiz_sala_aluno (sala_id, aluno_id),
    KEY idx_quiz_sala_alunos_aluno (aluno_id),
    KEY idx_quiz_sala_alunos_ranking (sala_id, pontuacao_xp, acertos),
    CONSTRAINT fk_quiz_sala_alunos_sala
        FOREIGN KEY (sala_id) REFERENCES quiz_salas (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_quiz_sala_alunos_usuario
        FOREIGN KEY (aluno_id) REFERENCES usuarios (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Respostas individuais enviadas pelos alunos nas salas.
CREATE TABLE quiz_sala_respostas (
    participante_id BIGINT UNSIGNED NOT NULL,
    pergunta_numero TINYINT UNSIGNED NOT NULL,
    resposta TINYINT UNSIGNED NOT NULL,
    correta TINYINT UNSIGNED NOT NULL DEFAULT 0,
    xp_ganho SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    respondida_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (participante_id, pergunta_numero),
    CONSTRAINT fk_quiz_sala_respostas_participante
        FOREIGN KEY (participante_id) REFERENCES quiz_sala_alunos (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fim da estrutura completa do banco da versão final.
