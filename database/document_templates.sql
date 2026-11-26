CREATE TABLE IF NOT EXISTS document_templates (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    type VARCHAR(20) NOT NULL,
    couleur CHAR(7) NOT NULL,
    disposition VARCHAR(20) NOT NULL,
    logo BOOLEAN NOT NULL DEFAULT TRUE,
    introduction TEXT NOT NULL,
    pied TEXT NOT NULL,
    sujet VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    actif BOOLEAN NOT NULL DEFAULT TRUE,
    INDEX idx_template_type (type, actif)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reminder_archive (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    facture_id INT UNSIGNED NOT NULL,
    destinataires TEXT NOT NULL,
    sujet VARCHAR(255) NOT NULL,
    contenu LONGTEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reminder_facture (facture_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
