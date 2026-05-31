-- ============================================================
-- PROJETO NÓS DOIS — Banco de Dados
-- ============================================================

CREATE DATABASE IF NOT EXISTS projeto_nos_dois CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE projeto_nos_dois;

-- ============================================================
-- USUÁRIOS
-- ============================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    gender ENUM('male','female','other') DEFAULT 'other',
    preferred_theme ENUM('classic','masculine','feminine') DEFAULT NULL COMMENT 'NULL = usar tema global do site',
    birthdate DATE DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    couple_id INT DEFAULT NULL,
    couple_status ENUM('single','pending','coupled') DEFAULT 'single',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- CASAIS
-- ============================================================
CREATE TABLE couples (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user1_id INT NOT NULL,
    user2_id INT NOT NULL,
    relationship_start DATE DEFAULT NULL,
    anniversary DATE DEFAULT NULL,
    couple_name VARCHAR(100) DEFAULT NULL,
    couple_avatar VARCHAR(255) DEFAULT NULL,
    status ENUM('active','separated') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user1_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (user2_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Convites de parceria
CREATE TABLE couple_invites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_email VARCHAR(150) NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    status ENUM('pending','accepted','rejected','expired') DEFAULT 'pending',
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================
-- LINHA DO TEMPO
-- ============================================================
CREATE TABLE timeline_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    couple_id INT NOT NULL,
    created_by INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    event_date DATE NOT NULL,
    event_type ENUM('first_date','anniversary','travel','milestone','special','other') DEFAULT 'other',
    cover_image VARCHAR(255) DEFAULT NULL,
    is_pinned TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (couple_id) REFERENCES couples(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================
-- ÁLBUNS E FOTOS
-- ============================================================
CREATE TABLE albums (
    id INT AUTO_INCREMENT PRIMARY KEY,
    couple_id INT NOT NULL,
    created_by INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    cover_image VARCHAR(255) DEFAULT NULL,
    event_date DATE DEFAULT NULL,
    is_private TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (couple_id) REFERENCES couples(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE photos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    album_id INT NOT NULL,
    couple_id INT NOT NULL,
    uploaded_by INT NOT NULL,
    filename VARCHAR(255) NOT NULL,
    caption TEXT DEFAULT NULL,
    taken_at DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE CASCADE,
    FOREIGN KEY (couple_id) REFERENCES couples(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================
-- CÁPSULA DO TEMPO
-- ============================================================
CREATE TABLE time_capsules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    couple_id INT NOT NULL,
    created_by INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    unlock_date DATETIME NOT NULL,
    is_locked TINYINT(1) DEFAULT 1,
    is_opened TINYINT(1) DEFAULT 0,
    opened_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (couple_id) REFERENCES couples(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE capsule_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    capsule_id INT NOT NULL,
    added_by INT NOT NULL,
    item_type ENUM('text','photo','audio','video') NOT NULL,
    content TEXT DEFAULT NULL,
    filename VARCHAR(255) DEFAULT NULL,
    title VARCHAR(200) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (capsule_id) REFERENCES time_capsules(id) ON DELETE CASCADE,
    FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================
-- CARTAS
-- ============================================================
-- ============================================================
-- CARTAS (v2)
-- ============================================================
CREATE TABLE letters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    couple_id    INT NOT NULL,
    author_id    INT NOT NULL,
    recipient_id INT NOT NULL,

    -- Conteúdo
    title        VARCHAR(200) NOT NULL,
    content      TEXT NOT NULL,
    attachment   VARCHAR(255)  DEFAULT NULL COMMENT 'Foto anexada (cartas juntos/especiais)',

    -- Tipo: free=aberta | together=juntos | dated=datada | special=especial
    letter_type  ENUM('free','together','dated','special') NOT NULL DEFAULT 'free',

    -- Carta Datada
    deliver_at   DATETIME      DEFAULT NULL COMMENT 'Data/hora de entrega automática',
    delivered    TINYINT(1)    DEFAULT 0    COMMENT '1 quando entregue',

    -- Carta Especial (silenciosa, liberada por evento)
    special_trigger  VARCHAR(80)  DEFAULT NULL COMMENT 'fight|breakup|anniversary|birthday|any|custom',
    special_label    VARCHAR(120) DEFAULT NULL COMMENT 'Texto visível ao destinatário após liberação',
    editable_until   DATETIME     DEFAULT NULL COMMENT 'Fim da janela de edição (1-7 dias)',
    is_locked        TINYINT(1)   DEFAULT 0    COMMENT '1 = fora da janela, não editável',
    triggered_at     DATETIME     DEFAULT NULL,
    released_at      DATETIME     DEFAULT NULL COMMENT 'Quando ficou disponível ao destinatário',

    -- Carta Juntos
    author_confirmed     TINYINT(1) DEFAULT 0,
    recipient_confirmed  TINYINT(1) DEFAULT 0,
    opened_together_at   DATETIME   DEFAULT NULL,

    -- Status geral
    is_rejected  TINYINT(1) DEFAULT 0,
    rejected_at  DATETIME   DEFAULT NULL,
    is_read      TINYINT(1) DEFAULT 0,
    read_at      DATETIME   DEFAULT NULL,

    notif_sent   JSON DEFAULT NULL COMMENT 'Controle de notificações já enviadas',

    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (couple_id)    REFERENCES couples(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id)    REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(id)   ON DELETE CASCADE
);

-- ============================================================
-- EVENTOS DO CASAL (gatilhos para cartas especiais)
-- ============================================================
CREATE TABLE couple_events (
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

-- ============================================================
-- FILA DE E-MAIL
-- ============================================================
CREATE TABLE email_queue (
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

-- ============================================================
-- VALES / CUPONS
-- ============================================================
CREATE TABLE vouchers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    couple_id INT NOT NULL,
    created_by INT NOT NULL,
    for_user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    voucher_type ENUM('massage','cinema','dinner','day_off','custom','adventure') DEFAULT 'custom',
    icon VARCHAR(50) DEFAULT 'gift',
    color VARCHAR(7) DEFAULT '#e8a4b8',
    is_redeemed TINYINT(1) DEFAULT 0,
    redeemed_at DATETIME DEFAULT NULL,
    expires_at DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (couple_id) REFERENCES couples(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (for_user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================
-- MENU DE NAVEGAÇÃO (controlado pelo admin)
-- ============================================================
CREATE TABLE nav_menu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(100) NOT NULL,
    url VARCHAR(255) NOT NULL,
    icon VARCHAR(50) DEFAULT NULL,
    parent_id INT DEFAULT NULL,
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    requires_auth TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES nav_menu(id) ON DELETE SET NULL
);

-- ============================================================
-- CONFIGURAÇÕES E TEMAS
-- ============================================================
CREATE TABLE site_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT DEFAULT NULL,
    setting_group VARCHAR(50) DEFAULT 'general',
    label VARCHAR(150) DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE themes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(50) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    is_default TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE theme_variables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    theme_id INT NOT NULL,
    var_name VARCHAR(100) NOT NULL,
    var_value VARCHAR(255) NOT NULL,
    var_label VARCHAR(150) DEFAULT NULL,
    var_group VARCHAR(50) DEFAULT 'colors',
    FOREIGN KEY (theme_id) REFERENCES themes(id) ON DELETE CASCADE
);

-- Agendamento de tema (ex: natal)
CREATE TABLE theme_schedule (
    id INT AUTO_INCREMENT PRIMARY KEY,
    theme_id INT NOT NULL,
    label VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (theme_id) REFERENCES themes(id) ON DELETE CASCADE
);

-- ============================================================
-- ADMIN USERS
-- ============================================================
CREATE TABLE admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('superadmin','admin','moderator') DEFAULT 'admin',
    is_active TINYINT(1) DEFAULT 1,
    last_login DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- DADOS INICIAIS
-- ============================================================

-- Menu de navegação padrão
INSERT INTO nav_menu (label, url, icon, sort_order, requires_auth) VALUES
('Início', '/pages/dashboard.php', 'home', 1, 1),
('Linha do Tempo', '/pages/timeline.php', 'clock', 2, 1),
('Álbum de Fotos', '/pages/albums.php', 'image', 3, 1),
('Cápsula do Tempo', '/pages/capsule.php', 'archive', 4, 1),
('Cartas', '/pages/letters.php', 'mail', 5, 1),
('Vales & Cupons', '/pages/vouchers.php', 'gift', 6, 1),
('Perfil do Casal', '/pages/couple-profile.php', 'heart', 7, 1);

-- Temas
INSERT INTO themes (name, slug, description, is_active, is_default) VALUES
('Clássico', 'classic', 'Elegante, neutro e com bom contraste', 1, 1),
('Masculino', 'masculine', 'Tons suaves e elegantes para ele', 1, 0),
('Feminino', 'feminine', 'Tons suaves e elegantes para ela', 1, 0);

-- Variáveis do tema Clássico (neutro elegante — cremes, ouros suaves, sem cor dominante)
INSERT INTO theme_variables (theme_id, var_name, var_value, var_label, var_group) VALUES
(1, '--color-primary',    '#3D3530', 'Cor Primária',       'colors'),
(1, '--color-secondary',  '#8B7355', 'Cor Secundária',     'colors'),
(1, '--color-accent',     '#A0522D', 'Cor de Destaque',    'colors'),
(1, '--color-bg',         '#F5F0E8', 'Fundo Principal',    'colors'),
(1, '--color-bg-card',    '#FDFAF5', 'Fundo do Card',      'colors'),
(1, '--color-text',       '#2E2824', 'Texto Principal',    'colors'),
(1, '--color-text-muted', '#8A7F74', 'Texto Secundário',   'colors'),
(1, '--color-border',     '#DED5C4', 'Bordas',             'colors'),
(1, '--color-nav-bg',     '#2E2824', 'Fundo da Nav',       'colors'),
(1, '--color-nav-text',   '#F0EBE1', 'Texto da Nav',       'colors'),
(1, '--font-heading',     '"Cormorant Garamond", serif', 'Fonte de Título', 'typography'),
(1, '--font-body',        '"Lato", sans-serif',           'Fonte do Corpo',  'typography');

-- Variáveis do tema Masculino (azul petróleo, verde musgo, couro — sóbrio e refinado)
INSERT INTO theme_variables (theme_id, var_name, var_value, var_label, var_group) VALUES
(2, '--color-primary',    '#1C3A4A', 'Cor Primária',       'colors'),
(2, '--color-secondary',  '#2E5E4E', 'Cor Secundária',     'colors'),
(2, '--color-accent',     '#4A90A4', 'Cor de Destaque',    'colors'),
(2, '--color-bg',         '#EEF1F3', 'Fundo Principal',    'colors'),
(2, '--color-bg-card',    '#F8FAFB', 'Fundo do Card',      'colors'),
(2, '--color-text',       '#1A2B35', 'Texto Principal',    'colors'),
(2, '--color-text-muted', '#5A7080', 'Texto Secundário',   'colors'),
(2, '--color-border',     '#C8D4DA', 'Bordas',             'colors'),
(2, '--color-nav-bg',     '#1C3A4A', 'Fundo da Nav',       'colors'),
(2, '--color-nav-text',   '#E8F0F4', 'Texto da Nav',       'colors'),
(2, '--font-heading',     '"Playfair Display", serif',    'Fonte de Título', 'typography'),
(2, '--font-body',        '"Source Sans 3", sans-serif',  'Fonte do Corpo',  'typography');

-- Variáveis do tema Feminino (rose, ameixa, pêssego — delicado e elegante)
INSERT INTO theme_variables (theme_id, var_name, var_value, var_label, var_group) VALUES
(3, '--color-primary',    '#6B3E5E', 'Cor Primária',       'colors'),
(3, '--color-secondary',  '#C4826E', 'Cor Secundária',     'colors'),
(3, '--color-accent',     '#D4829C', 'Cor de Destaque',    'colors'),
(3, '--color-bg',         '#FDF5F0', 'Fundo Principal',    'colors'),
(3, '--color-bg-card',    '#FFFBF9', 'Fundo do Card',      'colors'),
(3, '--color-text',       '#3A2030', 'Texto Principal',    'colors'),
(3, '--color-text-muted', '#A07890', 'Texto Secundário',   'colors'),
(3, '--color-border',     '#EDD8D8', 'Bordas',             'colors'),
(3, '--color-nav-bg',     '#6B3E5E', 'Fundo da Nav',       'colors'),
(3, '--color-nav-text',   '#FDF5F0', 'Texto da Nav',       'colors'),
(3, '--font-heading',     '"Cormorant Garamond", serif',  'Fonte de Título', 'typography'),
(3, '--font-body',        '"Nunito", sans-serif',          'Fonte do Corpo',  'typography');

-- Configurações gerais
INSERT INTO site_settings (setting_key, setting_value, setting_group, label) VALUES
('site_name',        'Projeto Nós Dois',                   'general', 'Nome do Site'),
('site_tagline',     'A história de vocês dois, guardada com carinho', 'general', 'Slogan'),
('active_theme',     'classic',                            'theme',   'Tema Ativo'),
('allow_registration','1',                                 'general', 'Permitir Cadastro'),
('max_file_size_mb', '10',                                 'uploads', 'Tamanho Máx. de Arquivo (MB)'),
('allowed_file_types','jpg,jpeg,png,gif,webp,mp3,mp4,pdf', 'uploads', 'Tipos de Arquivo Permitidos'),
('maintenance_mode', '0',                                  'general', 'Modo de Manutenção'),
('mail_from',        'noreply@projetonosdois.com',          'email',   'E-mail Remetente'),
('mail_from_name',   'Projeto Nós Dois',                   'email',   'Nome do Remetente'),
('mail_enabled',     '1',                                  'email',   'E-mail Habilitado'),
('cron_key',         'TROQUE_ESTA_CHAVE_CRON',              'system',  'Chave do Cron Job');

-- Admin padrão (senha: Admin@123 — TROQUE IMEDIATAMENTE)
INSERT INTO admin_users (name, email, password, role) VALUES
('Administrador', 'admin@projetonosdois.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin');
