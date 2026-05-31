-- ============================================================
-- MIGRATION: Preferência de tema por usuário + novas cores
-- Execute no phpMyAdmin: Selecione o banco > aba SQL > cole e execute
-- ============================================================

-- 1. Adicionar coluna de tema preferido por usuário
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS preferred_theme 
    ENUM('classic','masculine','feminine') DEFAULT NULL 
    COMMENT 'NULL = usar tema global definido pelo admin'
AFTER gender;

-- 2. Atualizar cores do tema CLÁSSICO (neutro elegante — cremes e ouros)
UPDATE theme_variables tv
JOIN themes t ON tv.theme_id = t.id AND t.slug = 'classic'
SET tv.var_value = CASE tv.var_name
    WHEN '--color-primary'    THEN '#3D3530'
    WHEN '--color-secondary'  THEN '#8B7355'
    WHEN '--color-accent'     THEN '#A0522D'
    WHEN '--color-bg'         THEN '#F5F0E8'
    WHEN '--color-bg-card'    THEN '#FDFAF5'
    WHEN '--color-text'       THEN '#2E2824'
    WHEN '--color-text-muted' THEN '#8A7F74'
    WHEN '--color-border'     THEN '#DED5C4'
    WHEN '--color-nav-bg'     THEN '#2E2824'
    WHEN '--color-nav-text'   THEN '#F0EBE1'
    ELSE tv.var_value
END;

-- 3. Atualizar cores do tema MASCULINO (azul petróleo + verde musgo)
UPDATE theme_variables tv
JOIN themes t ON tv.theme_id = t.id AND t.slug = 'masculine'
SET tv.var_value = CASE tv.var_name
    WHEN '--color-primary'    THEN '#1C3A4A'
    WHEN '--color-secondary'  THEN '#2E5E4E'
    WHEN '--color-accent'     THEN '#4A90A4'
    WHEN '--color-bg'         THEN '#EEF1F3'
    WHEN '--color-bg-card'    THEN '#F8FAFB'
    WHEN '--color-text'       THEN '#1A2B35'
    WHEN '--color-text-muted' THEN '#5A7080'
    WHEN '--color-border'     THEN '#C8D4DA'
    WHEN '--color-nav-bg'     THEN '#1C3A4A'
    WHEN '--color-nav-text'   THEN '#E8F0F4'
    ELSE tv.var_value
END;

-- 4. Atualizar cores do tema FEMININO (rose, ameixa, pêssego)
UPDATE theme_variables tv
JOIN themes t ON tv.theme_id = t.id AND t.slug = 'feminine'
SET tv.var_value = CASE tv.var_name
    WHEN '--color-primary'    THEN '#6B3E5E'
    WHEN '--color-secondary'  THEN '#C4826E'
    WHEN '--color-accent'     THEN '#D4829C'
    WHEN '--color-bg'         THEN '#FDF5F0'
    WHEN '--color-bg-card'    THEN '#FFFBF9'
    WHEN '--color-text'       THEN '#3A2030'
    WHEN '--color-text-muted' THEN '#A07890'
    WHEN '--color-border'     THEN '#EDD8D8'
    WHEN '--color-nav-bg'     THEN '#6B3E5E'
    WHEN '--color-nav-text'   THEN '#FDF5F0'
    ELSE tv.var_value
END;

-- Confirmar
SELECT t.name, tv.var_name, tv.var_value 
FROM theme_variables tv
JOIN themes t ON tv.theme_id = t.id
WHERE tv.var_group = 'colors'
ORDER BY t.id, tv.var_name;
