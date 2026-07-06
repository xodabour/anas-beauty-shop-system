SET NAMES utf8mb4;
SET character_set_client = utf8mb4;

SET @column_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'profissionais'
      AND COLUMN_NAME = 'usuario_id'
);

SET @sql := IF(
    @column_exists = 0,
    'ALTER TABLE profissionais ADD COLUMN usuario_id INT NULL AFTER email',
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
      AND INDEX_NAME = 'idx_profissionais_usuario_id'
);

SET @sql := IF(
    @idx_exists = 0,
    'ALTER TABLE profissionais ADD INDEX idx_profissionais_usuario_id (usuario_id)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE profissionais p
INNER JOIN usuarios u ON u.email = p.email
INNER JOIN (
    SELECT email
    FROM profissionais
    WHERE email IS NOT NULL AND email <> ''
    GROUP BY email
    HAVING COUNT(*) = 1
) emails_unicos ON emails_unicos.email = p.email
SET p.usuario_id = u.id
WHERE p.usuario_id IS NULL;

SET @fk_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'profissionais'
      AND CONSTRAINT_NAME = 'fk_profissionais_usuario'
);

SET @sql := IF(
    @fk_exists = 0,
    'ALTER TABLE profissionais ADD CONSTRAINT fk_profissionais_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON UPDATE CASCADE ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
