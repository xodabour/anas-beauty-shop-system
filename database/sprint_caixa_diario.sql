SET NAMES utf8mb4;
SET character_set_client = utf8mb4;

CREATE TABLE IF NOT EXISTS caixas_diarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    data_caixa DATE NOT NULL,
    status ENUM('aberto','fechado') NOT NULL DEFAULT 'aberto',
    saldo_inicial DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    saldo_final DECIMAL(10,2) NULL,
    aberto_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fechado_em DATETIME NULL,
    aberto_por INT NULL,
    fechado_por INT NULL,
    observacoes TEXT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_caixas_diarios_aberto_por
        FOREIGN KEY (aberto_por) REFERENCES usuarios(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,
    CONSTRAINT fk_caixas_diarios_fechado_por
        FOREIGN KEY (fechado_por) REFERENCES usuarios(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,
    UNIQUE INDEX idx_caixas_diarios_data_caixa (data_caixa),
    INDEX idx_caixas_diarios_status (status),
    INDEX idx_caixas_diarios_aberto_por (aberto_por),
    INDEX idx_caixas_diarios_fechado_por (fechado_por)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS caixa_movimentacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    caixa_id INT NOT NULL,
    tipo ENUM('reforco','sangria','ajuste') NOT NULL,
    valor DECIMAL(10,2) NOT NULL,
    observacoes TEXT NULL,
    criado_por INT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_caixa_movimentacoes_caixa
        FOREIGN KEY (caixa_id) REFERENCES caixas_diarios(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_caixa_movimentacoes_criado_por
        FOREIGN KEY (criado_por) REFERENCES usuarios(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,
    INDEX idx_caixa_movimentacoes_caixa_id (caixa_id),
    INDEX idx_caixa_movimentacoes_tipo (tipo),
    INDEX idx_caixa_movimentacoes_criado_por (criado_por),
    INDEX idx_caixa_movimentacoes_criado_em (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
