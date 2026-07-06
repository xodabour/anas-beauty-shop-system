SET NAMES utf8mb4;
SET character_set_client = utf8mb4;

SET @idx_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'agendamentos'
      AND INDEX_NAME = 'idx_agendamentos_profissional_data_hora'
);
SET @sql := IF(
    @idx_exists = 0,
    'ALTER TABLE agendamentos ADD INDEX idx_agendamentos_profissional_data_hora (profissional_id, data, hora_inicio)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'agendamentos'
      AND INDEX_NAME = 'idx_agendamentos_data_hora'
);
SET @sql := IF(
    @idx_exists = 0,
    'ALTER TABLE agendamentos ADD INDEX idx_agendamentos_data_hora (data, hora_inicio)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'agendamentos'
      AND INDEX_NAME = 'idx_agendamentos_data_status'
);
SET @sql := IF(
    @idx_exists = 0,
    'ALTER TABLE agendamentos ADD INDEX idx_agendamentos_data_status (data, status_id)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'agendamentos'
      AND INDEX_NAME = 'idx_agendamentos_cliente_data_hora'
);
SET @sql := IF(
    @idx_exists = 0,
    'ALTER TABLE agendamentos ADD INDEX idx_agendamentos_cliente_data_hora (cliente_id, data, hora_inicio)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'agendamentos'
      AND INDEX_NAME = 'idx_agendamentos_procedimento_data_hora'
);
SET @sql := IF(
    @idx_exists = 0,
    'ALTER TABLE agendamentos ADD INDEX idx_agendamentos_procedimento_data_hora (procedimento_id, data, hora_inicio)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'pagamentos'
      AND INDEX_NAME = 'idx_pagamentos_agendamento_status'
);
SET @sql := IF(
    @idx_exists = 0,
    'ALTER TABLE pagamentos ADD INDEX idx_pagamentos_agendamento_status (agendamento_id, status)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'agenda_bloqueios'
      AND INDEX_NAME = 'idx_agenda_bloqueios_ativo_data_prof_hora'
);
SET @sql := IF(
    @idx_exists = 0,
    'ALTER TABLE agenda_bloqueios ADD INDEX idx_agenda_bloqueios_ativo_data_prof_hora (ativo, data, profissional_id, hora_inicio, hora_fim)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'clientes'
      AND INDEX_NAME = 'idx_clientes_ativo_nome'
);
SET @sql := IF(
    @idx_exists = 0,
    'ALTER TABLE clientes ADD INDEX idx_clientes_ativo_nome (ativo, nome)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'profissionais'
      AND INDEX_NAME = 'idx_profissionais_ativo_nome'
);
SET @sql := IF(
    @idx_exists = 0,
    'ALTER TABLE profissionais ADD INDEX idx_profissionais_ativo_nome (ativo, nome)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'procedimentos'
      AND INDEX_NAME = 'idx_procedimentos_ativo_nome'
);
SET @sql := IF(
    @idx_exists = 0,
    'ALTER TABLE procedimentos ADD INDEX idx_procedimentos_ativo_nome (ativo, nome)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'caixa_movimentacoes'
      AND INDEX_NAME = 'idx_caixa_movimentacoes_caixa_tipo'
);
SET @sql := IF(
    @idx_exists = 0,
    'ALTER TABLE caixa_movimentacoes ADD INDEX idx_caixa_movimentacoes_caixa_tipo (caixa_id, tipo)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
