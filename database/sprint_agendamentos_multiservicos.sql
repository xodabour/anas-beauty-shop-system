SET NAMES utf8mb4;
SET character_set_client = utf8mb4;

CREATE TABLE IF NOT EXISTS agendamentos_itens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agendamento_id INT NOT NULL,
    profissional_id INT NOT NULL,
    procedimento_id INT NOT NULL,
    status_id INT NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fim TIME NOT NULL,
    duracao_minutos INT NOT NULL,
    valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    ordem INT NOT NULL DEFAULT 1,
    observacoes TEXT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_agendamentos_itens_agendamento
        FOREIGN KEY (agendamento_id) REFERENCES agendamentos(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_agendamentos_itens_profissional
        FOREIGN KEY (profissional_id) REFERENCES profissionais(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_agendamentos_itens_procedimento
        FOREIGN KEY (procedimento_id) REFERENCES procedimentos(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_agendamentos_itens_status
        FOREIGN KEY (status_id) REFERENCES status_agendamento(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    INDEX idx_agendamentos_itens_agendamento_id (agendamento_id),
    INDEX idx_agendamentos_itens_profissional_horas (profissional_id, hora_inicio, hora_fim),
    INDEX idx_agendamentos_itens_profissional_status (profissional_id, status_id),
    INDEX idx_agendamentos_itens_procedimento_id (procedimento_id),
    INDEX idx_agendamentos_itens_status_id (status_id),
    INDEX idx_agendamentos_itens_profissional_inicio (profissional_id, hora_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE agendamentos
    ADD COLUMN IF NOT EXISTS valor_total DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER valor;

INSERT INTO agendamentos_itens (
    agendamento_id,
    profissional_id,
    procedimento_id,
    status_id,
    hora_inicio,
    hora_fim,
    duracao_minutos,
    valor,
    ordem,
    observacoes
)
SELECT
    a.id,
    a.profissional_id,
    a.procedimento_id,
    a.status_id,
    a.hora_inicio,
    a.hora_fim,
    COALESCE(
        CASE
            WHEN TIMESTAMPDIFF(MINUTE, TIMESTAMP(CURDATE(), a.hora_inicio), TIMESTAMP(CURDATE(), a.hora_fim)) > 0
            THEN TIMESTAMPDIFF(MINUTE, TIMESTAMP(CURDATE(), a.hora_inicio), TIMESTAMP(CURDATE(), a.hora_fim))
            ELSE NULL
        END,
        NULLIF(pr.duracao_minutos, 0),
        60
    ) AS duracao_minutos,
    a.valor,
    1,
    a.observacoes
FROM agendamentos a
LEFT JOIN procedimentos pr ON pr.id = a.procedimento_id
WHERE NOT EXISTS (
    SELECT 1
    FROM agendamentos_itens ai
    WHERE ai.agendamento_id = a.id
);

UPDATE agendamentos a
LEFT JOIN (
    SELECT agendamento_id, COALESCE(SUM(valor), 0) AS total
    FROM agendamentos_itens
    GROUP BY agendamento_id
) itens ON itens.agendamento_id = a.id
SET a.valor_total = COALESCE(itens.total, a.valor, 0);
