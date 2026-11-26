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
