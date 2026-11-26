<?php

class Product extends Model
{
    protected string $table = 'products';
    protected string $select = 't.*, CONCAT_WS(\' › \', cp.nom, c.nom) AS category_nom';
    protected string $joins = 'LEFT JOIN categories c ON c.id = t.category_id LEFT JOIN categories cp ON cp.id = c.parent_id';
    protected string $defaultOrder = 't.nom ASC';
}
