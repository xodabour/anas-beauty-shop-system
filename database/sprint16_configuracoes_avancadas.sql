USE anas_sistema;

ALTER TABLE configuracoes
    ADD COLUMN IF NOT EXISTS site VARCHAR(150) NULL AFTER email,
    ADD COLUMN IF NOT EXISTS cnpj VARCHAR(20) NULL AFTER cep,
    ADD COLUMN IF NOT EXISTS favicon VARCHAR(255) NULL AFTER logo,
    ADD COLUMN IF NOT EXISTS logo_horizontal VARCHAR(255) NULL AFTER favicon,
    ADD COLUMN IF NOT EXISTS logo_quadrada VARCHAR(255) NULL AFTER logo_horizontal,
    ADD COLUMN IF NOT EXISTS cor_destaque VARCHAR(20) NULL AFTER cor_secundaria,
    ADD COLUMN IF NOT EXISTS duracao_padrao INT NOT NULL DEFAULT 60 AFTER intervalo_padrao,
    ADD COLUMN IF NOT EXISTS tempo_minimo_atendimentos INT NOT NULL DEFAULT 0 AFTER duracao_padrao,
    ADD COLUMN IF NOT EXISTS tempo_limpeza INT NOT NULL DEFAULT 0 AFTER tempo_minimo_atendimentos,
    ADD COLUMN IF NOT EXISTS antecedencia_minima_horas INT NOT NULL DEFAULT 0 AFTER tempo_limpeza,
    ADD COLUMN IF NOT EXISTS antecedencia_maxima_dias INT NOT NULL DEFAULT 90 AFTER antecedencia_minima_horas,
    ADD COLUMN IF NOT EXISTS permitir_encaixe TINYINT(1) NOT NULL DEFAULT 0 AFTER antecedencia_maxima_dias,
    ADD COLUMN IF NOT EXISTS permitir_sobrepostos TINYINT(1) NOT NULL DEFAULT 0 AFTER permitir_encaixe;

CREATE TABLE IF NOT EXISTS agenda_bloqueios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo VARCHAR(30) NOT NULL DEFAULT 'personalizado',
    descricao VARCHAR(150) NOT NULL,
    data DATE NOT NULL,
    hora_inicio TIME NULL,
    hora_fim TIME NULL,
    profissional_id INT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_agenda_bloqueios_profissional
        FOREIGN KEY (profissional_id) REFERENCES profissionais(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,
    INDEX idx_agenda_bloqueios_data (data),
    INDEX idx_agenda_bloqueios_profissional_id (profissional_id),
    INDEX idx_agenda_bloqueios_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE notificacoes_config
    ADD COLUMN IF NOT EXISTS lembrete_automatico TINYINT(1) NOT NULL DEFAULT 0 AFTER whatsapp_ativo,
    ADD COLUMN IF NOT EXISTS confirmacao_automatica TINYINT(1) NOT NULL DEFAULT 0 AFTER lembrete_automatico,
    ADD COLUMN IF NOT EXISTS mensagem_personalizada TEXT NULL AFTER confirmacao_automatica;

ALTER TABLE categorias_procedimentos
    ADD COLUMN IF NOT EXISTS ativo TINYINT(1) NOT NULL DEFAULT 1 AFTER ordem;
