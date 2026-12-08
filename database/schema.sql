-- Conecta Saúde: estrutura do banco (MySQL 5.7+ / MariaDB 10.4+)
-- Rodado pelo instalar.php. Pode ser executado de novo: apaga e recria tudo.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS avaliacoes, mensagens, consultas, disponibilidades, profissionais, especialidades, usuarios;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE usuarios (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome          VARCHAR(120) NOT NULL,
    email         VARCHAR(160) NOT NULL UNIQUE,
    senha_hash    VARCHAR(255) NOT NULL,
    tipo          ENUM('paciente', 'profissional') NOT NULL,
    telefone      VARCHAR(30) NULL,
    criado_em     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE especialidades (
    id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome  VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dados profissionais de quem atende (1 para 1 com usuarios)
CREATE TABLE profissionais (
    usuario_id         INT UNSIGNED PRIMARY KEY,
    especialidade_id   INT UNSIGNED NOT NULL,
    registro           VARCHAR(40) NOT NULL,           -- CRM, CRP, CRN, CREFITO...
    cidade             VARCHAR(80) NOT NULL,
    uf                 CHAR(2) NOT NULL,
    endereco           VARCHAR(200) NULL,
    bio                TEXT NULL,
    valor_consulta     DECIMAL(10, 2) NOT NULL DEFAULT 0,
    duracao_min        SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    atende_presencial  TINYINT(1) NOT NULL DEFAULT 1,
    atende_online      TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_prof_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_prof_especialidade FOREIGN KEY (especialidade_id) REFERENCES especialidades(id),
    INDEX idx_prof_busca (especialidade_id, cidade)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Janelas de atendimento da semana (0 = domingo ... 6 = sábado)
CREATE TABLE disponibilidades (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    profissional_id  INT UNSIGNED NOT NULL,
    dia_semana       TINYINT UNSIGNED NOT NULL,
    hora_inicio      TIME NOT NULL,
    hora_fim         TIME NOT NULL,
    CONSTRAINT fk_disp_prof FOREIGN KEY (profissional_id) REFERENCES profissionais(usuario_id) ON DELETE CASCADE,
    INDEX idx_disp_prof (profissional_id, dia_semana)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE consultas (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    profissional_id  INT UNSIGNED NOT NULL,
    paciente_id      INT UNSIGNED NOT NULL,
    inicio           DATETIME NOT NULL,
    fim              DATETIME NOT NULL,
    modalidade       ENUM('presencial', 'online') NOT NULL,
    status           ENUM('agendada', 'confirmada', 'cancelada', 'realizada') NOT NULL DEFAULT 'agendada',
    motivo           VARCHAR(500) NULL,
    cancelada_por    ENUM('paciente', 'profissional') NULL,
    criado_em        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- 1 enquanto a consulta ocupa o horário; NULL quando cancelada.
    -- Com o índice único abaixo, o banco impede dois agendamentos no mesmo horário.
    ocupa            TINYINT AS (IF(status = 'cancelada', NULL, 1)) STORED,
    CONSTRAINT fk_cons_prof FOREIGN KEY (profissional_id) REFERENCES profissionais(usuario_id) ON DELETE CASCADE,
    CONSTRAINT fk_cons_pac FOREIGN KEY (paciente_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    UNIQUE KEY uq_horario_ocupado (profissional_id, inicio, ocupa),
    INDEX idx_cons_paciente (paciente_id, inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE mensagens (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    remetente_id     INT UNSIGNED NOT NULL,
    destinatario_id  INT UNSIGNED NOT NULL,
    texto            TEXT NOT NULL,
    lida             TINYINT(1) NOT NULL DEFAULT 0,
    criado_em        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_msg_rem FOREIGN KEY (remetente_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_msg_dest FOREIGN KEY (destinatario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_msg_conversa (remetente_id, destinatario_id, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- O paciente avalia depois que a consulta foi realizada (uma avaliação por consulta)
CREATE TABLE avaliacoes (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    consulta_id  INT UNSIGNED NOT NULL UNIQUE,
    nota         TINYINT UNSIGNED NOT NULL,
    comentario   VARCHAR(600) NULL,
    criado_em    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_aval_consulta FOREIGN KEY (consulta_id) REFERENCES consultas(id) ON DELETE CASCADE,
    CONSTRAINT ck_nota CHECK (nota BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
