SET NAMES utf8mb4;
SET character_set_client = utf8mb4;

CREATE TABLE IF NOT EXISTS profissionais_procedimentos (
    profissional_id INT NOT NULL,
    procedimento_id INT NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (profissional_id, procedimento_id),
    CONSTRAINT fk_profissionais_procedimentos_profissional
        FOREIGN KEY (profissional_id) REFERENCES profissionais(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_profissionais_procedimentos_procedimento
        FOREIGN KEY (procedimento_id) REFERENCES procedimentos(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    INDEX idx_profissionais_procedimentos_procedimento_id (procedimento_id),
    INDEX idx_profissionais_procedimentos_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO profissionais_procedimentos (profissional_id, procedimento_id, ativo)
SELECT p.id, pr.id, 1
FROM profissionais p
CROSS JOIN procedimentos pr
WHERE p.ativo = 1
  AND pr.ativo = 1;
