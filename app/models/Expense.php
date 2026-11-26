<?php

class Expense extends Model
{
    protected string $table = 'expenses';
    protected string $select = 't.*, f.societe AS fournisseur_nom, CONCAT_WS(\' › \', cp.nom, c.nom) AS category_nom';
    protected string $joins = 'LEFT JOIN fournisseurs f ON f.id = t.fournisseur_id LEFT JOIN categories c ON c.id = t.category_id LEFT JOIN categories cp ON cp.id = c.parent_id';
    protected string $defaultOrder = 't.date_depense DESC, t.id DESC';
}
