<?php

class AgendaController extends Controller
{
    public function indexAction(): void
    {
        $ym = preg_match('/^\d{4}-\d{2}$/', (string) $this->get('m')) ? $this->get('m') : date('Y-m');
        $first = strtotime($ym . '-01');
        $start = date('Y-m-d', $first);
        $end = date('Y-m-t', $first);

        $events = [];
        $add = function (string $date, string $label, string $cls, string $link) use (&$events) {
            $events[$date][] = ['label' => $label, 'cls' => $cls, 'link' => $link];
        };
        foreach (Database::all("SELECT id, titre, date_echeance, statut FROM tasks WHERE deleted_at IS NULL AND date_echeance BETWEEN ? AND ?", [$start, $end]) as $r) {
            $add($r['date_echeance'], '☑ ' . $r['titre'], $r['statut'] === 'termine' ? 'success' : 'primary', url('tasks/edit', ['id' => $r['id']]));
        }
        foreach (Database::all("SELECT id, numero, date_echeance, statut FROM factures WHERE deleted_at IS NULL AND statut IN ('envoyee','partielle','impayee') AND date_echeance BETWEEN ? AND ?", [$start, $end]) as $r) {
            $add($r['date_echeance'], '€ Échéance ' . $r['numero'], 'danger', url('factures/show', ['id' => $r['id']]));
        }
        foreach (Database::all("SELECT id, numero, date_validite FROM devis WHERE deleted_at IS NULL AND statut = 'envoye' AND date_validite BETWEEN ? AND ?", [$start, $end]) as $r) {
            $add($r['date_validite'], '✎ Validité ' . $r['numero'], 'warning', url('devis/show', ['id' => $r['id']]));
        }
        $this->render('suivi/agenda', [
            'first' => $first, 'events' => $events, 'ym' => $ym,
            'prev' => date('Y-m', strtotime('-1 month', $first)), 'next' => date('Y-m', strtotime('+1 month', $first)),
            'googleCalendarConnected' => is_role('admin') && GoogleCalendarService::isConnected(),
        ]);
    }
}
