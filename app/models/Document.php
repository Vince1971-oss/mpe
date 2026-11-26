<?php

class Document extends Model
{
    protected string $table = 'documents';
    protected string $select = "t.*, CONCAT_WS(' › ', cp.nom, c.nom) AS category_nom, COALESCE(NULLIF(cl.societe,''), cl.nom) AS client_nom, f.societe AS fournisseur_nom, CONCAT_WS(' ', u.prenom, u.nom) AS user_label";
    protected string $joins = 'LEFT JOIN categories c ON c.id = t.category_id LEFT JOIN categories cp ON cp.id = c.parent_id LEFT JOIN clients cl ON cl.id = t.client_id LEFT JOIN fournisseurs f ON f.id = t.fournisseur_id LEFT JOIN users u ON u.id = t.uploaded_by';
}
