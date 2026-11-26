<?php

class Task extends Model
{
    protected string $table = 'tasks';
    protected string $select = "t.*, u.nom AS user_nom, u.prenom AS user_prenom, CONCAT_WS(' › ', cp.nom, c.nom) AS category_nom, CONCAT_WS(' ', u.prenom, u.nom) AS user_label";
    protected string $joins = 'LEFT JOIN users u ON u.id = t.assigned_to LEFT JOIN categories c ON c.id = t.category_id LEFT JOIN categories cp ON cp.id = c.parent_id';
    protected string $defaultOrder = "t.statut = 'termine', t.date_echeance IS NULL, t.date_echeance ASC, t.id DESC";
}
