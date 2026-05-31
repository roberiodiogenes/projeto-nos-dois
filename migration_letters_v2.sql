-- ============================================================
-- MIGRATION: Sistema de Cartas v2 + Fila de E-mail
-- Execute no phpMyAdmin: banco > aba SQL
-- ============================================================

-- 1. Renomear tabela antiga (backup)
ALTER TABLE letters RENAME TO letters_backup_v1;

-- 2. Criar nova tabela de cartas
CREATE TABLE letters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    couple_id    INT NOT NULL,
    author_id    INT NOT NULL,
    recipient_id INT NOT NULL,
    title        VARCHAR(200) NOT NULL,
    content      TEXT NOT NULL,
    attachment   VARCHAR(255) DEFAULT NULL,
    letter_type  ENUM('free','together','dated','special') NOT NULL DEFAULT 'free',
    deliver_at   DATETIME     DEFAULT NULL,
    delivered    TINYINT(1)   DEFAULT 0,
    special_trigger  VARCHAR(80)  DEFAULT NULL,
    special_label    VARCHAR(120) DEFAULT NULL,
    editable_until   DATETIME     DEFAULT NULL,
    is_locked        TINYINT(1)   DEFAULT 0,
    triggered_at     DATETIME     DEFAULT NULL,
    released_at      DATETIME     DEFAULT NULL,
    author_confirmed     TINYINT(1) DEFAULT 0,
    recipient_confirmed  TINYINT(1) DEFAULT 0,
    opened_together_at   DATETIME   DEFAULT NULL,
    is_rejected  TINYINT(1) DEFAULT 0,
    rejected_at  DATETIME   DEFAULT NULL,
    is_read      TINYINT(1) DEFAULT 0,
    read_at      DATETIME   DEFAULT NULL,
    notif_sent   JSON       DEFAULT NULL,
    created_at   TIMESTAMP  DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP  DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (couple_id)    REFERENCES couples(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id)    REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(id)   ON DELETE CASCADE
);

-- 3. Criar tabela de eventos do casal
CREATE TABLE IF NOT EXISTS couple_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    couple_id   INT NOT NULL,
    reported_by INT NOT NULL,
    event_type  ENUM('fight','breakup','makeup','other') NOT NULL,
    note        TEXT DEFAULT NULL,
    confirmed_by_partner TINYINT(1) DEFAULT 0,
    confirmed_at  DATETIME DEFAULT NULL,
    resolved      TINYINT(1) DEFAULT 0,
    resolved_at   DATETIME DEFAULT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (couple_id)   REFERENCES couples(id) ON DELETE CASCADE,
    FOREIGN KEY (reported_by) REFERENCES users(id)   ON DELETE CASCADE
);

-- 4. Criar fila de e-mail
CREATE TABLE IF NOT EXISTS email_queue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    to_email     VARCHAR(150) NOT NULL,
    to_name      VARCHAR(100) NOT NULL,
    subject      VARCHAR(250) NOT NULL,
    body_html    TEXT NOT NULL,
    related_type VARCHAR(50)  DEFAULT NULL,
    related_id   INT          DEFAULT NULL,
    status       ENUM('pending','sent','failed') DEFAULT 'pending',
    attempts     TINYINT      DEFAULT 0,
    scheduled_at DATETIME     DEFAULT NULL,
    sent_at      DATETIME     DEFAULT NULL,
    created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- 5. Adicionar configurações de e-mail (ignora se já existir)
INSERT IGNORE INTO site_settings (setting_key, setting_value, setting_group, label) VALUES
('mail_from',      'noreply@projetonosdois.com', 'email',  'E-mail Remetente'),
('mail_from_name', 'Projeto Nós Dois',           'email',  'Nome do Remetente'),
('mail_enabled',   '1',                          'email',  'E-mail Habilitado'),
('cron_key',       'TROQUE_ESTA_CHAVE_CRON',      'system', 'Chave do Cron Job');

-- 6. Confirmar
SELECT 'Migration letters v2 concluída!' as resultado;
SELECT COUNT(*) as backup_registros FROM letters_backup_v1;
