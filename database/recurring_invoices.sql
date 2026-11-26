CREATE TABLE IF NOT EXISTS recurring_invoices (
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

CREATE TABLE IF NOT EXISTS recurring_invoice_occurrences (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    recurring_invoice_id INT UNSIGNED NOT NULL,
    date_echeance DATE NOT NULL,
    facture_id INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_recurring_invoice_occurrence (recurring_invoice_id, date_echeance),
    CONSTRAINT fk_recurring_invoice_occurrence FOREIGN KEY (recurring_invoice_id) REFERENCES recurring_invoices(id),
    CONSTRAINT fk_recurring_invoice_facture FOREIGN KEY (facture_id) REFERENCES factures(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
