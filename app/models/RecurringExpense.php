<?php

class RecurringExpense extends Model
{
    public const FREQUENCIES = [
        'hebdomadaire' => 'Hebdomadaire',
        'mensuelle' => 'Mensuelle',
        'trimestrielle' => 'Trimestrielle',
        'semestrielle' => 'Semestrielle',
        'annuelle' => 'Annuelle',
    ];

    protected string $table = 'recurring_expenses';
    protected bool $soft = false;
    protected string $select = "t.*, CONCAT_WS(' › ', cp.nom, c.nom) AS category_nom, f.societe AS fournisseur_nom";
    protected string $joins = 'JOIN categories c ON c.id = t.category_id LEFT JOIN categories cp ON cp.id = c.parent_id LEFT JOIN fournisseurs f ON f.id = t.fournisseur_id';
    protected string $defaultOrder = 't.actif DESC, t.prochaine_echeance, t.nom';

    public static function nextDate(string $start, string $current, string $frequency): string
    {
        $date = new DateTimeImmutable($current);
        if ($frequency === 'hebdomadaire') {
            return $date->modify('+7 days')->format('Y-m-d');
        }
        $months = match ($frequency) {
            'mensuelle' => 1,
            'trimestrielle' => 3,
            'semestrielle' => 6,
            'annuelle' => 12,
            default => throw new InvalidArgumentException('Fréquence de récurrence invalide.'),
        };
        $month = $date->modify('first day of this month')->modify("+$months months");
        $day = min((int) substr($start, 8, 2), (int) $month->format('t'));
        return $month->setDate((int) $month->format('Y'), (int) $month->format('m'), $day)->format('Y-m-d');
    }
}
