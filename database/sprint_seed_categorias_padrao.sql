SET NAMES utf8mb4;

START TRANSACTION;

UPDATE categorias_procedimentos
SET
    ordem = CASE nome
        WHEN 'Cabelo' THEN 1
        WHEN 'Manicure' THEN 2
        WHEN 'Pedicure' THEN 3
        WHEN 'Depilação' THEN 4
    END,
    ativo = 1
WHERE nome IN ('Cabelo', 'Manicure', 'Pedicure', 'Depilação');

INSERT INTO categorias_procedimentos (nome, ordem, ativo)
SELECT seed.nome, seed.ordem, 1
FROM (
    SELECT 'Cabelo' AS nome, 1 AS ordem
    UNION ALL SELECT 'Manicure', 2
    UNION ALL SELECT 'Pedicure', 3
    UNION ALL SELECT 'Depilação', 4
) AS seed
WHERE NOT EXISTS (
    SELECT 1
    FROM categorias_procedimentos AS categoria
    WHERE categoria.nome = seed.nome
);

COMMIT;
