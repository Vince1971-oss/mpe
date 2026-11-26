<?php

class NotificationsController extends Controller
{
    public function indexAction(): void
    {
        $uid = current_user()['id'];
        $res = Database::all('SELECT * FROM notifications WHERE user_id = ? ORDER BY lu ASC, id DESC LIMIT 100', [$uid]);
        $this->render('suivi/notifications', ['items' => $res]);
    }

    public function readAction(): void
    {
        $uid = current_user()['id'];
        if ($id = (int) $this->post('id')) {
            Database::query('UPDATE notifications SET lu = 1 WHERE id = ? AND user_id = ?', [$id, $uid]);
        } else {
            Database::query('UPDATE notifications SET lu = 1 WHERE user_id = ?', [$uid]);
        }
        $this->redirect('notifications');
    }

    public function clearAction(): void
    {
        Database::query('DELETE FROM notifications WHERE user_id = ? AND lu = 1', [current_user()['id']]);
        flash('success', 'Notifications lues supprimées.');
        $this->redirect('notifications');
    }
}
