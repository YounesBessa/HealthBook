<?php
/**
 * Actions on the logged-in user's vaccines (POST only, CSRF protected):
 * add (with an optional injection date), date (set the injection date), remove.
 */
require __DIR__ . '/inc/app.php';

$user = require_login();
csrf_check();

$action = input('action');
$id     = filter_var(input('id'), FILTER_VALIDATE_INT);
$date   = input('date_vaccin');

if (!in_array($action, ['add', 'date', 'remove'], true) || $id === false) {
    abort(400);
}

$query = $pdo->prepare("SELECT id, name FROM vaccins WHERE id = :id AND status = 'actif'");
$query->execute([':id' => $id]);
$vaccine = $query->fetch();
if (!$vaccine) {
    abort(404, 'Vaccin introuvable', "Ce vaccin n'existe pas ou n'est plus disponible.");
}

$query = $pdo->prepare('SELECT id FROM user_vaccin WHERE id_vaccin = :vaccin AND id_user = :user');
$query->execute([':vaccin' => $id, ':user' => $user['id']]);
$link = $query->fetch();

if ($action !== 'remove' && ($dateError = validate_injection_date($date))) {
    flash('error', $vaccine['name'] . ' : ' . $dateError . '.');
    redirect('profil.php');
}

switch ($action) {
    case 'add':
        if ($link) {
            flash('info', $vaccine['name'] . ' est déjà dans votre carnet.');
            break;
        }
        $pdo->prepare('INSERT INTO user_vaccin (id_vaccin, id_user, date_vaccin) VALUES (:vaccin, :user, :date)')
            ->execute([':vaccin' => $id, ':user' => $user['id'], ':date' => $date !== '' ? $date : null]);
        flash('success', $vaccine['name'] . ' a été ajouté à votre carnet.');
        break;

    case 'date':
        if (!$link) {
            abort(404);
        }
        if ($date === '') {
            flash('error', "Veuillez choisir une date d'injection.");
            break;
        }
        $pdo->prepare('UPDATE user_vaccin SET date_vaccin = :date WHERE id = :id')
            ->execute([':date' => $date, ':id' => $link['id']]);
        flash('success', "Date d'injection enregistrée pour " . $vaccine['name'] . '.');
        break;

    case 'remove':
        if ($link) {
            $pdo->prepare('DELETE FROM user_vaccin WHERE id = :id')->execute([':id' => $link['id']]);
            flash('success', $vaccine['name'] . ' a été retiré de votre carnet.');
        }
        break;
}

redirect('profil.php');
