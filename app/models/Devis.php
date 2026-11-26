<?php

class Devis extends SalesDoc
{
    protected string $table = 'devis';
    protected string $linesTable = 'devis_lignes';
    protected string $fk = 'devis_id';
    protected string $prefix = 'DEV';
    protected string $select = "t.*, COALESCE(NULLIF(c.societe,''), CONCAT_WS(' ', c.prenom, c.nom)) AS client_label";
    protected string $defaultOrder = 't.date_devis DESC, t.id DESC';
}
