<?php
/**
 * Admin: users (edit name, activate/deactivate). POST + CSRF for every change.
 */
require __DIR__ . '/../inc/app.php';

$admin = require_admin();
$errors = [];
$form = null;

/** Load a user or stop with a 404. */
function find_user(PDO $pdo, int $id): array
{
    $query = $pdo->prepare('SELECT id, name, surname, email, role, status FROM users WHERE id = :id');
    $query->execute([':id' => $id]);
    return $query->fetch() ?: abort(404, 'Utilisateur introuvable');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = input('action');
    $target = find_user($pdo, (int) input('id'));

    if ($action === 'toggle') {
        if ((int) $target['id'] === (int) $admin['id']) {
            flash('error', 'Vous ne pouvez pas désactiver votre propre compte.');
        } elseif (is_protected_demo_account($target)) {
            flash('error', 'Les comptes de démonstration ne peuvent pas être désactivés.');
        } else {
            $newStatus = $target['status'] === 'actif' ? 'desactive' : 'actif';
            $pdo->prepare('UPDATE users SET status = :status WHERE id = :id')
                ->execute([':status' => $newStatus, ':id' => $target['id']]);
            flash('success', 'Compte de ' . $target['surname'] . ' ' . $target['name'] . ($newStatus === 'actif' ? ' réactivé.' : ' désactivé.'));
        }
        redirect('admin/user.php');
    }

    if ($action === 'save') {
        $form = $target;
        $form['name'] = input('name');
        $form['surname'] = input('surname');
        $errors = ValidationText($errors, $form['name'], 'name', 2, 50);
        $errors = ValidationText($errors, $form['surname'], 'surname', 2, 50);
        if (is_protected_demo_account($target)) {
            $errors['name'] = 'Les comptes de démonstration ne peuvent pas être modifiés.';
        }
        if (!$errors) {
            $pdo->prepare('UPDATE users SET name = :name, surname = :surname WHERE id = :id')
                ->execute([':name' => $form['name'], ':surname' => $form['surname'], ':id' => $target['id']]);
            flash('success', 'Utilisateur ' . $form['surname'] . ' ' . $form['name'] . ' modifié.');
            redirect('admin/user.php');
        }
    }
}

if ($form === null && ($editId = filter_var($_GET['edit'] ?? '', FILTER_VALIDATE_INT))) {
    $form = find_user($pdo, $editId);
}

$users = $pdo->query(
    'SELECT u.id, u.name, u.surname, u.email, u.created_at, u.role, u.status, COUNT(uv.id) AS nb_vaccins
       FROM users u
  LEFT JOIN user_vaccin uv ON uv.id_user = u.id
   GROUP BY u.id
   ORDER BY u.created_at DESC'
)->fetchAll();

$pageTitle = 'Utilisateurs';
require __DIR__ . '/inc/header-back.php';
require __DIR__ . '/inc/navbar.php';
?>
        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <?php require __DIR__ . '/inc/topbar.php'; ?>

                <div class="container-fluid">

                    <h1 class="h3 mb-4 text-gray-800">Utilisateurs</h1>

                    <?php if ($form): ?>
                        <div class="card shadow mb-4" id="user-form">
                            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                                <h6 class="m-0 fw-bold text-primary">Modifier <?= e($form['email']) ?></h6>
                                <a href="user.php" class="small">Annuler</a>
                            </div>
                            <div class="card-body">
                                <form method="post" action="user.php?edit=<?= (int) $form['id'] ?>" novalidate>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="save">
                                    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
                                    <div class="row g-3 align-items-start">
                                        <div class="col-md-5">
                                            <label class="form-label" for="surname">Prénom</label>
                                            <input class="form-control<?= isset($errors['surname']) ? ' is-invalid' : '' ?>" id="surname" name="surname" maxlength="50" value="<?= e($form['surname']) ?>">
                                            <?php if (isset($errors['surname'])): ?><div class="invalid-feedback"><?= e($errors['surname']) ?></div><?php endif; ?>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label" for="name">Nom</label>
                                            <input class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" id="name" name="name" maxlength="50" value="<?= e($form['name']) ?>">
                                            <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
                                        </div>
                                        <div class="col-md-2 d-grid">
                                            <label class="form-label invisible" aria-hidden="true">Enregistrer</label>
                                            <button type="submit" class="btn btn-primary">Enregistrer</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 fw-bold text-primary">Comptes (<?= count($users) ?>)</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle js-datatable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>Nom</th>
                                            <th>Prénom</th>
                                            <th>E-mail</th>
                                            <th>Inscrit le</th>
                                            <th>Vaccins</th>
                                            <th>Rôle</th>
                                            <th>Statut</th>
                                            <th class="no-sort">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $user): ?>
                                            <tr>
                                                <td class="fw-bold text-gray-800"><?= e($user['name']) ?></td>
                                                <td><?= e($user['surname']) ?></td>
                                                <td><?= e($user['email']) ?></td>
                                                <td data-order="<?= e($user['created_at']) ?>"><?= e(date_fr($user['created_at'])) ?></td>
                                                <td><?= (int) $user['nb_vaccins'] ?></td>
                                                <td><?= $user['role'] === 'admin' ? '<span class="badge text-bg-primary">Admin</span>' : 'Utilisateur' ?></td>
                                                <td>
                                                    <?php if ($user['status'] === 'actif'): ?>
                                                        <span class="badge text-bg-success">Actif</span>
                                                    <?php else: ?>
                                                        <span class="badge text-bg-secondary">Désactivé</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="actions">
                                                    <a class="btn btn-sm btn-outline-primary" href="user.php?edit=<?= (int) $user['id'] ?>">Modifier</a>
                                                    <?php if ((int) $user['id'] !== (int) $admin['id']): ?>
                                                        <form method="post" action="user.php">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="action" value="toggle">
                                                            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                                            <?php if ($user['status'] === 'actif'): ?>
                                                                <button type="submit" class="btn btn-sm btn-outline-danger">Désactiver</button>
                                                            <?php else: ?>
                                                                <button type="submit" class="btn btn-sm btn-outline-success">Activer</button>
                                                            <?php endif; ?>
                                                        </form>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
                <!-- /.container-fluid -->

            </div>
            <!-- End of Main Content -->
            <?php require __DIR__ . '/inc/footer-back.php'; ?>

    </div>
    <!-- End of Page Wrapper -->
    <?php require __DIR__ . '/inc/scripts.php'; ?>
</body>
</html>
