-- Sauvegarder la base et mettre l'application en maintenance avant l'exécution.
-- Les conflits sont laissés inchangés et affichés par la requête finale.
UPDATE factures AS f
LEFT JOIN recurring_invoice_occurrences AS o ON o.facture_id = f.id
LEFT JOIN factures AS utilisee ON utilisee.communication_paiement = CONCAT(
    '+++', LEFT(LPAD(5000000000 + f.id, 10, '0'), 3), '/',
    SUBSTRING(LPAD(5000000000 + f.id, 10, '0'), 4, 4), '/',
    RIGHT(LPAD(5000000000 + f.id, 10, '0'), 3),
    LPAD(IF(MOD(5000000000 + f.id, 97) = 0, 97, MOD(5000000000 + f.id, 97)), 2, '0'), '+++'
)
LEFT JOIN recurring_invoices AS abonnement ON abonnement.communication_paiement = CONCAT(
    '+++', LEFT(LPAD(5000000000 + f.id, 10, '0'), 3), '/',
    SUBSTRING(LPAD(5000000000 + f.id, 10, '0'), 4, 4), '/',
    RIGHT(LPAD(5000000000 + f.id, 10, '0'), 3),
    LPAD(IF(MOD(5000000000 + f.id, 97) = 0, 97, MOD(5000000000 + f.id, 97)), 2, '0'), '+++'
)
SET f.communication_type = 'structuree',
    f.communication_paiement = CONCAT(
        '+++', LEFT(LPAD(5000000000 + f.id, 10, '0'), 3), '/',
        SUBSTRING(LPAD(5000000000 + f.id, 10, '0'), 4, 4), '/',
        RIGHT(LPAD(5000000000 + f.id, 10, '0'), 3),
        LPAD(IF(MOD(5000000000 + f.id, 97) = 0, 97, MOD(5000000000 + f.id, 97)), 2, '0'), '+++'
    )
WHERE f.statut = 'brouillon' AND f.deleted_at IS NULL
  AND f.communication_paiement IS NULL AND o.id IS NULL
  AND utilisee.id IS NULL AND abonnement.id IS NULL;

SELECT f.id AS facture_id, f.numero,
    CONCAT(
        '+++', LEFT(LPAD(5000000000 + f.id, 10, '0'), 3), '/',
        SUBSTRING(LPAD(5000000000 + f.id, 10, '0'), 4, 4), '/',
        RIGHT(LPAD(5000000000 + f.id, 10, '0'), 3),
        LPAD(IF(MOD(5000000000 + f.id, 97) = 0, 97, MOD(5000000000 + f.id, 97)), 2, '0'), '+++'
    ) AS reference_en_conflit
FROM factures AS f
LEFT JOIN recurring_invoice_occurrences AS o ON o.facture_id = f.id
WHERE f.statut = 'brouillon' AND f.deleted_at IS NULL
  AND f.communication_paiement IS NULL AND o.id IS NULL;
