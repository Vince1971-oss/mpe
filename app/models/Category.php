<?php

class Category extends Model
{
    protected string $table = 'categories';
    protected bool $soft = false;
    protected string $select = "t.*, p.nom AS parent_nom, CONCAT_WS(' › ', p.nom, t.nom) AS chemin,
        (SELECT COUNT(*) FROM categories ch WHERE ch.parent_id = t.id) AS nb_sous";
    protected string $joins = 'LEFT JOIN categories p ON p.id = t.parent_id';
    protected string $defaultOrder = 't.type, COALESCE(p.ordre_affichage, t.ordre_affichage), COALESCE(p.nom, t.nom), t.parent_id IS NOT NULL, t.ordre_affichage, t.nom';

    /** id => "Parent › Enfant" (actives uniquement), triés par hiérarchie. */
    public function choices(string $type): array
    {
        return $this->options("CONCAT_WS(' › ', p.nom, t.nom)", 't.type = ? AND t.actif = 1', [$type], $this->defaultOrder);
    }

    /** Catégories racines d'un autre élément que $exceptId, pour le choix du parent. */
    public function parentChoices(?int $exceptId): array
    {
        $types = ['expense' => 'Dépense', 'document' => 'Document', 'product' => 'Produit', 'task' => 'Tâche', 'client' => 'Client', 'project' => 'Projet'];
        $where = 't.parent_id IS NULL' . ($exceptId ? ' AND t.id <> ' . (int) $exceptId : '');
        $out = [];
        foreach (Database::all("SELECT t.id, t.type, t.nom FROM categories t WHERE $where ORDER BY t.type, t.ordre_affichage, t.nom") as $r) {
            $out[$r['id']] = ($types[$r['type']] ?? $r['type']) . ' › ' . $r['nom'];
        }
        return $out;
    }
}
