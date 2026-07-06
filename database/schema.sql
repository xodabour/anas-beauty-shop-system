CREATE DATABASE IF NOT EXISTS anas_sistema;
USE anas_sistema;

SET NAMES utf8mb4;
SET character_set_client = utf8mb4;

CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL UNIQUE,
    descricao VARCHAR(255) NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    role_id INT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuarios_role
        FOREIGN KEY (role_id) REFERENCES roles(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profissionais (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    telefone VARCHAR(20) NULL,
    email VARCHAR(150) NULL,
    usuario_id INT NULL,
    cor_agenda VARCHAR(20) NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_profissionais_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,
    INDEX idx_profissionais_usuario_id (usuario_id),
    INDEX idx_profissionais_telefone (telefone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    telefone VARCHAR(20) NULL,
    whatsapp VARCHAR(20) NULL,
    instagram VARCHAR(100) NULL,
    aniversario DATE NULL,
    observacoes TEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_clientes_telefone (telefone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categorias_procedimentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    ordem INT NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS procedimentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categoria_id INT NOT NULL,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT NULL,
    duracao_minutos INT NOT NULL DEFAULT 60,
    valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    cor_agenda VARCHAR(20) NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_procedimentos_categoria
        FOREIGN KEY (categoria_id) REFERENCES categorias_procedimentos(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS status_agendamento (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS agendamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    profissional_id INT NOT NULL,
    procedimento_id INT NOT NULL,
    status_id INT NOT NULL,
    data DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fim TIME NOT NULL,
    valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    observacoes TEXT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_agendamentos_cliente
        FOREIGN KEY (cliente_id) REFERENCES clientes(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_agendamentos_profissional
        FOREIGN KEY (profissional_id) REFERENCES profissionais(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_agendamentos_procedimento
        FOREIGN KEY (procedimento_id) REFERENCES procedimentos(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_agendamentos_status
        FOREIGN KEY (status_id) REFERENCES status_agendamento(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    INDEX idx_agendamentos_data (data),
    INDEX idx_agendamentos_hora_inicio (hora_inicio),
    INDEX idx_agendamentos_status_id (status_id),
    INDEX idx_agendamentos_cliente_id (cliente_id),
    INDEX idx_agendamentos_profissional_id (profissional_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS formas_pagamento (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    slug VARCHAR(50) NOT NULL UNIQUE,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pagamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agendamento_id INT NOT NULL,
    forma_pagamento_id INT NOT NULL,
    valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status VARCHAR(20) NOT NULL DEFAULT 'recebido',
    data_pagamento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    observacoes TEXT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_pagamentos_agendamento
        FOREIGN KEY (agendamento_id) REFERENCES agendamentos(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_pagamentos_forma
        FOREIGN KEY (forma_pagamento_id) REFERENCES formas_pagamento(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    INDEX idx_pagamentos_agendamento_id (agendamento_id),
    INDEX idx_pagamentos_forma_pagamento_id (forma_pagamento_id),
    INDEX idx_pagamentos_status (status),
    INDEX idx_pagamentos_data_pagamento (data_pagamento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS arquivos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo VARCHAR(50) NOT NULL,
    entidade VARCHAR(50) NOT NULL,
    entidade_id INT NOT NULL,
    nome_original VARCHAR(255) NOT NULL,
    nome_arquivo VARCHAR(255) NOT NULL,
    caminho VARCHAR(500) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    tamanho INT NOT NULL DEFAULT 0,
    criado_por INT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_arquivos_usuario
        FOREIGN KEY (criado_por) REFERENCES usuarios(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,
    INDEX idx_arquivos_entidade (entidade, entidade_id),
    INDEX idx_arquivos_tipo (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL,
    modulo VARCHAR(50) NOT NULL,
    acao VARCHAR(50) NOT NULL,
    entidade VARCHAR(50) NULL,
    entidade_id INT NULL,
    descricao TEXT NULL,
    ip VARCHAR(45) NULL,
    user_agent VARCHAR(500) NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_logs_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,
    INDEX idx_logs_usuario_id (usuario_id),
    INDEX idx_logs_modulo (modulo),
    INDEX idx_logs_acao (acao),
    INDEX idx_logs_criado_em (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS configuracoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome_salao VARCHAR(150) NOT NULL,
    telefone VARCHAR(20) NULL,
    whatsapp VARCHAR(20) NULL,
    email VARCHAR(150) NULL,
    site VARCHAR(150) NULL,
    endereco VARCHAR(255) NULL,
    cidade VARCHAR(100) NULL,
    estado VARCHAR(100) NULL,
    cep VARCHAR(10) NULL,
    cnpj VARCHAR(20) NULL,
    instagram VARCHAR(100) NULL,
    facebook VARCHAR(100) NULL,
    logo VARCHAR(255) NULL,
    favicon VARCHAR(255) NULL,
    logo_horizontal VARCHAR(255) NULL,
    logo_quadrada VARCHAR(255) NULL,
    cor_primaria VARCHAR(20) NULL,
    cor_secundaria VARCHAR(20) NULL,
    cor_destaque VARCHAR(20) NULL,
    intervalo_padrao INT NOT NULL DEFAULT 30,
    duracao_padrao INT NOT NULL DEFAULT 60,
    tempo_minimo_atendimentos INT NOT NULL DEFAULT 0,
    tempo_limpeza INT NOT NULL DEFAULT 0,
    antecedencia_minima_horas INT NOT NULL DEFAULT 0,
    antecedencia_maxima_dias INT NOT NULL DEFAULT 90,
    permitir_encaixe TINYINT(1) NOT NULL DEFAULT 0,
    permitir_sobrepostos TINYINT(1) NOT NULL DEFAULT 0,
    inicio_expediente TIME NULL,
    fim_expediente TIME NULL,
    almoco_inicio TIME NULL,
    almoco_fim TIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS configuracoes_horarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dia_semana TINYINT NOT NULL,
    aberto TINYINT(1) NOT NULL DEFAULT 1,
    hora_inicio TIME NULL,
    hora_fim TIME NULL,
    almoco_inicio TIME NULL,
    almoco_fim TIME NULL,
    intervalo_agendamentos INT NOT NULL DEFAULT 30,
    tempo_limpeza INT NOT NULL DEFAULT 0,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_configuracoes_horarios_dia (dia_semana)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS feriados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    data DATE NOT NULL,
    descricao VARCHAR(150) NOT NULL,
    recorrente TINYINT(1) NOT NULL DEFAULT 0,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_feriados_data (data)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS notificacoes_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lembrar_cliente TINYINT(1) NOT NULL DEFAULT 1,
    horas_antes INT NOT NULL DEFAULT 24,
    lembrar_profissional TINYINT(1) NOT NULL DEFAULT 1,
    email_ativo TINYINT(1) NOT NULL DEFAULT 0,
    whatsapp_ativo TINYINT(1) NOT NULL DEFAULT 0,
    lembrete_automatico TINYINT(1) NOT NULL DEFAULT 0,
    confirmacao_automatica TINYINT(1) NOT NULL DEFAULT 0,
    mensagem_personalizada TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO roles (nome, descricao) VALUES
('Administrador', 'Acesso total ao sistema.'),
('Recepcionista', 'Acesso operacional ao dashboard, agenda, clientes e procedimentos.'),
('Profissional', 'Acesso restrito a dashboard, agenda própria e clientes.')
ON DUPLICATE KEY UPDATE
    descricao = VALUES(descricao);

-- Usuario administrador inicial deve ser criado manualmente no ambiente.
-- Evita manter credenciais de bootstrap/producao no schema consolidado.

INSERT INTO status_agendamento (nome) VALUES
('Agendado'),
('Confirmado'),
('Em atendimento'),
('Concluído'),
('Cancelado'),
('Faltou')
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome);

INSERT INTO formas_pagamento (nome, slug, ativo) VALUES
('Dinheiro', 'dinheiro', 1),
('PIX', 'pix', 1),
('Cartão crédito', 'cartao_credito', 1),
('Cartão débito', 'cartao_debito', 1)
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome),
    ativo = VALUES(ativo);

INSERT INTO configuracoes (
    id,
    nome_salao,
    telefone,
    whatsapp,
    email,
    site,
    endereco,
    cidade,
    estado,
    cep,
    cnpj,
    instagram,
    facebook,
    logo,
    favicon,
    logo_horizontal,
    logo_quadrada,
    cor_primaria,
    cor_secundaria,
    cor_destaque,
    intervalo_padrao,
    duracao_padrao,
    tempo_minimo_atendimentos,
    tempo_limpeza,
    antecedencia_minima_horas,
    antecedencia_maxima_dias,
    permitir_encaixe,
    permitir_sobrepostos,
    inicio_expediente,
    fim_expediente,
    almoco_inicio,
    almoco_fim
) VALUES (
    1,
    'Ana\'s Beauty Shop',
    '(11) 99999-9999',
    '(11) 99999-9999',
    'contato@anasbeautyshop.com',
    'https://anasbeautyshop.com',
    'Rua Exemplo, 123',
    'São Paulo',
    'SP',
    '01234-567',
    '',
    '@anasbeautyshop',
    'Ana\'s Beauty Shop',
    '',
    '',
    '',
    '',
    '#EC4899',
    '#F5C2D3',
    '#F59E0B',
    30,
    60,
    0,
    0,
    0,
    90,
    0,
    0,
    '09:00:00',
    '19:00:00',
    '12:00:00',
    '13:00:00'
)
ON DUPLICATE KEY UPDATE id = VALUES(id);

INSERT INTO configuracoes_horarios (
    dia_semana,
    aberto,
    hora_inicio,
    hora_fim,
    almoco_inicio,
    almoco_fim,
    intervalo_agendamentos,
    tempo_limpeza
) VALUES
(0, 0, NULL, NULL, NULL, NULL, 30, 0),
(1, 1, '08:00:00', '18:00:00', '12:00:00', '13:00:00', 30, 0),
(2, 1, '08:00:00', '18:00:00', '12:00:00', '13:00:00', 30, 0),
(3, 1, '08:00:00', '18:00:00', '12:00:00', '13:00:00', 30, 0),
(4, 1, '08:00:00', '18:00:00', '12:00:00', '13:00:00', 30, 0),
(5, 1, '08:00:00', '18:00:00', '12:00:00', '13:00:00', 30, 0),
(6, 1, '08:00:00', '12:00:00', NULL, NULL, 30, 0)
ON DUPLICATE KEY UPDATE dia_semana = VALUES(dia_semana);

INSERT INTO notificacoes_config (
    id,
    lembrar_cliente,
    horas_antes,
    lembrar_profissional,
    email_ativo,
    whatsapp_ativo,
    lembrete_automatico,
    confirmacao_automatica,
    mensagem_personalizada
) VALUES (
    1,
    1,
    24,
    1,
    0,
    0,
    0,
    0,
    'Ola, {cliente}! Seu atendimento esta agendado para {data} as {hora}.'
)
ON DUPLICATE KEY UPDATE id = VALUES(id);
