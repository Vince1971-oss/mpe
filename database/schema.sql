CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100),

    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,

    role ENUM('admin','manager','user') NOT NULL DEFAULT 'user',

    actif BOOLEAN NOT NULL DEFAULT TRUE,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,

    INDEX idx_user_email(email),
    INDEX idx_user_deleted(deleted_at)

) ENGINE=InnoDB;

CREATE TABLE clients (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    societe VARCHAR(150),
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100),

    email VARCHAR(150),
    telephone VARCHAR(50),
    numero_tva VARCHAR(30),
    assujetti_tva BOOLEAN NOT NULL DEFAULT TRUE,

    adresse TEXT,
    code_postal VARCHAR(20),
    ville VARCHAR(100),
    pays VARCHAR(100) DEFAULT 'Belgique',

    notes TEXT,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,

    INDEX idx_client_nom(nom),
    INDEX idx_client_societe(societe),
    INDEX idx_client_email(email),
    INDEX idx_client_deleted(deleted_at)

) ENGINE=InnoDB;

CREATE TABLE fournisseurs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    societe VARCHAR(150) NOT NULL,

    contact VARCHAR(150),
    email VARCHAR(150),
    telephone VARCHAR(50),
    numero_tva VARCHAR(30),
    pays VARCHAR(100) DEFAULT 'Belgique',

    adresse TEXT,
    notes TEXT,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,

    INDEX idx_fournisseur_societe(societe),
    INDEX idx_fournisseur_email(email),
    INDEX idx_fournisseur_deleted(deleted_at)

) ENGINE=InnoDB;

CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    type ENUM(
        'expense',
        'document',
        'product',
        'task',
        'client',
        'project'
    ) NOT NULL,

    parent_id INT UNSIGNED NULL,

    nom VARCHAR(100) NOT NULL,
    description TEXT NULL,

    couleur VARCHAR(20) NULL,
    icone VARCHAR(100) NULL,

    actif BOOLEAN DEFAULT TRUE,

    ordre_affichage INT DEFAULT 0,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_categories_parent
        FOREIGN KEY (parent_id)
        REFERENCES categories(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    UNIQUE KEY uq_type_nom (type, nom),

    INDEX idx_type (type),
    INDEX idx_parent (parent_id),
    INDEX idx_actif (actif),
    INDEX idx_ordre (ordre_affichage)
) ENGINE=InnoDB;

CREATE TABLE products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    reference VARCHAR(50) UNIQUE,
    nom VARCHAR(150) NOT NULL,

    description TEXT,
	
	category_id INT UNSIGNED NULL,

    prix_ht DECIMAL(10,2) NOT NULL,

    taux_tva DECIMAL(5,2) NOT NULL DEFAULT 21.00,

    stock INT NOT NULL DEFAULT 0,
    unite VARCHAR(50),

    actif BOOLEAN DEFAULT TRUE,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
	
	CONSTRAINT fk_product_category
		FOREIGN KEY (category_id)
		REFERENCES categories(id)
		ON DELETE SET NULL
		ON UPDATE CASCADE,

    INDEX idx_product_nom(nom),
    INDEX idx_product_stock(stock),
    INDEX idx_product_deleted(deleted_at)

) ENGINE=InnoDB;

CREATE TABLE devis (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    numero VARCHAR(50) NOT NULL UNIQUE,

    client_id INT UNSIGNED NOT NULL,

    date_devis DATE NOT NULL,
    date_validite DATE,

    montant_ht DECIMAL(12,2) DEFAULT 0,
    montant_tva DECIMAL(12,2) DEFAULT 0,
    montant_ttc DECIMAL(12,2) DEFAULT 0,
    remise_taux DECIMAL(5,2) NOT NULL DEFAULT 0,
    remise_montant DECIMAL(12,2) NOT NULL DEFAULT 0,
    type_operation VARCHAR(30) NOT NULL DEFAULT 'national',
    template_snapshot LONGTEXT NULL,

    statut ENUM(
        'brouillon',
        'envoye',
        'accepte',
        'refuse',
        'expire'
    ) DEFAULT 'brouillon',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,

    CONSTRAINT fk_devis_client
        FOREIGN KEY (client_id)
        REFERENCES clients(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    INDEX idx_devis_client(client_id),
    INDEX idx_devis_statut(statut),
    INDEX idx_devis_date(date_devis),
    INDEX idx_devis_deleted(deleted_at)

) ENGINE=InnoDB;

CREATE TABLE devis_lignes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    devis_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,

    description TEXT,

    quantite DECIMAL(12,2) NOT NULL,
    prix_unitaire DECIMAL(12,2) NOT NULL,

    taux_tva DECIMAL(5,2) NOT NULL,

    montant_ht DECIMAL(12,2) NOT NULL,
    remise_taux DECIMAL(5,2) NOT NULL DEFAULT 0,
    remise_montant DECIMAL(12,2) NOT NULL DEFAULT 0,

    CONSTRAINT fk_dl_devis
        FOREIGN KEY (devis_id)
        REFERENCES devis(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_dl_product
        FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE

) ENGINE=InnoDB;

CREATE TABLE factures (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    numero VARCHAR(50) NOT NULL UNIQUE,

    client_id INT UNSIGNED NOT NULL,
    devis_id INT UNSIGNED NULL,

    date_facture DATE NOT NULL,
    date_echeance DATE,

    montant_ht DECIMAL(12,2) DEFAULT 0,
    montant_tva DECIMAL(12,2) DEFAULT 0,
    montant_ttc DECIMAL(12,2) DEFAULT 0,
    remise_taux DECIMAL(5,2) NOT NULL DEFAULT 0,
    remise_montant DECIMAL(12,2) NOT NULL DEFAULT 0,
    type_operation VARCHAR(30) NOT NULL DEFAULT 'national',
    communication_type VARCHAR(20) NULL,
    communication_paiement VARCHAR(140) NULL,
    template_snapshot LONGTEXT NULL,

    statut ENUM(
        'brouillon',
        'envoyee',
        'payee',
        'partielle',
        'impayee'
    ) DEFAULT 'brouillon',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,

    CONSTRAINT fk_facture_client
        FOREIGN KEY (client_id)
        REFERENCES clients(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT fk_facture_devis
        FOREIGN KEY (devis_id)
        REFERENCES devis(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    INDEX idx_facture_client(client_id),
    INDEX idx_facture_date(date_facture),
    INDEX idx_facture_statut(statut),
    INDEX idx_facture_deleted(deleted_at)

) ENGINE=InnoDB;

CREATE TABLE factures_lignes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    facture_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,

    description TEXT,

    quantite DECIMAL(12,2) NOT NULL,
    prix_unitaire DECIMAL(12,2) NOT NULL,

    taux_tva DECIMAL(5,2) NOT NULL,

    montant_ht DECIMAL(12,2) NOT NULL,
    remise_taux DECIMAL(5,2) NOT NULL DEFAULT 0,
    remise_montant DECIMAL(12,2) NOT NULL DEFAULT 0,

    CONSTRAINT fk_fl_facture
        FOREIGN KEY (facture_id)
        REFERENCES factures(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_fl_product
        FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE

) ENGINE=InnoDB;

CREATE TABLE paiements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    facture_id INT UNSIGNED NOT NULL,

    date_paiement DATE NOT NULL,

    montant DECIMAL(12,2) NOT NULL,

    mode_paiement ENUM(
        'especes',
        'virement',
        'carte',
        'cheque',
        'paypal'
    ),

    reference_paiement VARCHAR(255),

    commentaire TEXT,

    CONSTRAINT fk_paiement_facture
        FOREIGN KEY (facture_id)
        REFERENCES factures(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    INDEX idx_paiement_facture(facture_id),
    INDEX idx_paiement_date(date_paiement)

) ENGINE=InnoDB;

CREATE TABLE expenses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    fournisseur_id INT UNSIGNED NULL,

    category_id INT UNSIGNED NOT NULL,

    date_depense DATE NOT NULL,

    montant DECIMAL(12,2) NOT NULL,

    commentaire TEXT,
    taux_tva DECIMAL(5,2) NOT NULL DEFAULT 21.00,
    montant_tva DECIMAL(12,2) NOT NULL DEFAULT 0,
    grille_tva VARCHAR(2) NOT NULL DEFAULT '82',
    tva_deductibilite DECIMAL(5,2) NOT NULL DEFAULT 100.00,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_expense_fournisseur
        FOREIGN KEY (fournisseur_id)
        REFERENCES fournisseurs(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT fk_expense_category
        FOREIGN KEY (category_id)
        REFERENCES categories(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    INDEX idx_expense_date(date_depense),
    INDEX idx_expense_fournisseur(fournisseur_id)

) ENGINE=InnoDB;

CREATE TABLE tasks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    titre VARCHAR(255) NOT NULL,

    description TEXT,
	
	category_id INT UNSIGNED NULL,
	
    priorite ENUM(
        'basse',
        'normale',
        'haute',
        'urgente'
    ) DEFAULT 'normale',

    statut ENUM(
        'a_faire',
        'en_cours',
        'termine'
    ) DEFAULT 'a_faire',

    date_echeance DATE,

    assigned_to INT UNSIGNED NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_task_user
        FOREIGN KEY (assigned_to)
        REFERENCES users(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
		
	CONSTRAINT fk_task_category
		FOREIGN KEY (category_id)
		REFERENCES categories(id)
		ON DELETE SET NULL
		ON UPDATE CASCADE,

    INDEX idx_task_statut(statut),
    INDEX idx_task_echeance(date_echeance),
    INDEX idx_task_assigned(assigned_to)

) ENGINE=InnoDB;

-- Keep links after task purge so the matching Google event can be cancelled rather than re-imported.
CREATE TABLE google_calendar_task_links (
    task_id INT UNSIGNED PRIMARY KEY,
    calendar_id VARCHAR(255) NOT NULL,
    google_event_id VARCHAR(255) NOT NULL,
    last_task_hash CHAR(64) NOT NULL,
    last_google_hash CHAR(64) NOT NULL,
    google_etag VARCHAR(255) NULL,
    google_updated_at DATETIME NULL,
    event_deleted BOOLEAN NOT NULL DEFAULT FALSE,
    UNIQUE KEY uq_google_calendar_event (calendar_id, google_event_id)
) ENGINE=InnoDB;

CREATE TABLE documents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    client_id INT UNSIGNED NULL,
    fournisseur_id INT UNSIGNED NULL,

    uploaded_by INT UNSIGNED NULL,

    category_id INT UNSIGNED NULL,

    nom_fichier VARCHAR(255) NOT NULL,
    chemin VARCHAR(255) NOT NULL,

    taille BIGINT,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_doc_client
        FOREIGN KEY (client_id)
        REFERENCES clients(id)
        ON DELETE SET NULL,

    CONSTRAINT fk_doc_fournisseur
        FOREIGN KEY (fournisseur_id)
        REFERENCES fournisseurs(id)
        ON DELETE SET NULL,

    CONSTRAINT fk_doc_user
        FOREIGN KEY (uploaded_by)
        REFERENCES users(id)
        ON DELETE SET NULL,
		
	CONSTRAINT fk_document_category
		FOREIGN KEY (category_id)
		REFERENCES categories(id)
		ON DELETE SET NULL
		ON UPDATE CASCADE

) ENGINE=InnoDB;

CREATE TABLE notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id INT UNSIGNED NOT NULL,

    titre VARCHAR(255),
    message TEXT,

    lu BOOLEAN DEFAULT FALSE,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_notification_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE

) ENGINE=InnoDB;

CREATE TABLE logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id INT UNSIGNED NULL,

    module VARCHAR(100),
    action VARCHAR(255),

    details TEXT,

    adresse_ip VARCHAR(50),

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_log_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    INDEX idx_log_user(user_id),
    INDEX idx_log_module(module),
    INDEX idx_log_date(created_at)

) ENGINE=InnoDB;

CREATE TABLE historique_statuts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    type_objet ENUM(
        'devis',
        'facture',
        'task'
    ) NOT NULL,

    objet_id INT UNSIGNED NOT NULL,

    ancien_statut VARCHAR(50) NULL,
    nouveau_statut VARCHAR(50) NOT NULL,

    commentaire TEXT NULL,

    user_id INT UNSIGNED NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_historique_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    INDEX idx_type_objet(type_objet),
    INDEX idx_objet(objet_id),
    INDEX idx_created(created_at),

    INDEX idx_recherche(type_objet, objet_id)

) ENGINE=InnoDB;

CREATE TABLE recurring_invoices (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    communication_type VARCHAR(20) NULL,
    communication_paiement VARCHAR(140) NULL,
    client_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    description TEXT NOT NULL,
    quantite DECIMAL(12,2) NOT NULL,
    prix_unitaire DECIMAL(12,2) NOT NULL,
    taux_tva DECIMAL(5,2) NOT NULL,
    type_operation VARCHAR(30) NOT NULL DEFAULT 'national',
    delai_paiement SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    frequence ENUM('hebdomadaire','mensuelle','trimestrielle','semestrielle','annuelle') NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NULL,
    prochaine_echeance DATE NOT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_recurring_invoice_client FOREIGN KEY (client_id) REFERENCES clients(id),
    CONSTRAINT fk_recurring_invoice_product FOREIGN KEY (product_id) REFERENCES products(id),
    INDEX idx_recurring_invoice_due (actif, prochaine_echeance),
    UNIQUE KEY uq_recurring_invoice_communication (communication_paiement)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE recurring_invoice_occurrences (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    recurring_invoice_id INT UNSIGNED NOT NULL,
    date_echeance DATE NOT NULL,
    facture_id INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_recurring_invoice_occurrence (recurring_invoice_id, date_echeance),
    CONSTRAINT fk_recurring_invoice_occurrence FOREIGN KEY (recurring_invoice_id) REFERENCES recurring_invoices(id),
    CONSTRAINT fk_recurring_invoice_facture FOREIGN KEY (facture_id) REFERENCES factures(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE document_templates (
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

CREATE TABLE reminder_archive (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    facture_id INT UNSIGNED NOT NULL,
    destinataires TEXT NOT NULL,
    sujet VARCHAR(255) NOT NULL,
    contenu LONGTEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reminder_facture (facture_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    cle_parametre VARCHAR(100) NOT NULL UNIQUE,
    valeur TEXT
) ENGINE=InnoDB;

INSERT INTO settings (cle_parametre,valeur) VALUES
('societe_nom','Ma Petite Entreprise'),
('societe_email','contact@entreprise.be'),
('societe_telephone',''),
('societe_adresse',''),
('taux_tva_defaut','21'),
('logo_documents',''),
('copyright_footer','© {year} {societe_nom}'),
('version_application','1.0.0');

INSERT INTO categories
(type, nom, couleur, ordre_affichage)
VALUES

('expense','Carburant','#dc3545',10),
('expense','Téléphone','#0d6efd',20),
('expense','Internet','#198754',30),
('expense','Formation','#ffc107',40),

('document','Contrat','#0d6efd',10),
('document','Facture','#198754',20),
('document','Photo','#6f42c1',30),

('task','Administration','#fd7e14',10),
('task','Commercial','#198754',20),
('task','Support','#0dcaf0',30),

('product','Service','#20c997',10),
('product','Matériel','#6610f2',20);

-- Soft delete pour les tables qui n'en avaient pas (voir aussi database/migrate.php)
ALTER TABLE paiements ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL, ADD INDEX idx_paiements_deleted (deleted_at);
ALTER TABLE expenses  ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL, ADD INDEX idx_expenses_deleted (deleted_at);
ALTER TABLE tasks     ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL, ADD INDEX idx_tasks_deleted (deleted_at);
ALTER TABLE documents ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL, ADD INDEX idx_documents_deleted (deleted_at);

-- Categories : nom unique par type et par parent
ALTER TABLE categories
    ADD COLUMN nom_racine VARCHAR(100) GENERATED ALWAYS AS (CASE WHEN parent_id IS NULL THEN nom ELSE NULL END) VIRTUAL,
    DROP INDEX uq_type_nom,
    ADD UNIQUE KEY uq_type_racine_nom (type, nom_racine),
    ADD UNIQUE KEY uq_type_parent_nom (type, parent_id, nom);

CREATE TABLE IF NOT EXISTS recurring_expenses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    fournisseur_id INT UNSIGNED NULL,
    montant DECIMAL(12,2) NOT NULL,
    taux_tva DECIMAL(5,2) NOT NULL,
    commentaire TEXT,
    date_debut DATE NOT NULL,
    date_fin DATE NULL,
    prochaine_echeance DATE NOT NULL,
    frequence ENUM('hebdomadaire', 'mensuelle', 'trimestrielle', 'semestrielle', 'annuelle') NOT NULL DEFAULT 'mensuelle',
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_recurring_expense_category FOREIGN KEY (category_id) REFERENCES categories(id),
    CONSTRAINT fk_recurring_expense_fournisseur FOREIGN KEY (fournisseur_id) REFERENCES fournisseurs(id),
    INDEX idx_recurring_due (actif, prochaine_echeance)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS recurring_expense_occurrences (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    recurring_expense_id INT UNSIGNED NOT NULL,
    date_echeance DATE NOT NULL,
    statut ENUM('validee', 'rejetee') NOT NULL,
    expense_id INT UNSIGNED NULL,
    user_id INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_recurring_occurrence (recurring_expense_id, date_echeance),
    CONSTRAINT fk_occurrence_recurring FOREIGN KEY (recurring_expense_id) REFERENCES recurring_expenses(id),
    CONSTRAINT fk_occurrence_expense FOREIGN KEY (expense_id) REFERENCES expenses(id) ON DELETE SET NULL,
    CONSTRAINT fk_occurrence_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
