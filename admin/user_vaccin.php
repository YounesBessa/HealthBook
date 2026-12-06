<?php
/**
 * Admin: every vaccination recorded by the users, with its reminder state.
 */
require __DIR__ . '/../inc/app.php';

$admin = require_admin();

$rows = $pdo->query(
    'SELECT uv.date_vaccin, u.surname, u.name AS user_name, u.email, v.name AS vaccine, v.delay, v.status AS vaccine_status
       FROM user_vaccin uv
       JOIN users u ON u.id = uv.id_user
       JOIN vaccins v ON v.id = uv.id_vaccin
   ORDER BY u.name, u.surname, v.name'
)->fetchAll();

$labels = [
    'overdue' => ['En retard', 'danger'],
    'soon'    => ['Bientôt', 'warning'],
    'ok'      => ['À jour', 'success'],
    'none'    => ['Sans rappel', 'info'],
    'missing' => ['Date manquante', 'secondary'],
];

$pageTitle = 'Vaccinations';
require __DIR__ . '/inc/header-back.php';
require __DIR__ . '/inc/navbar.php';
?>
        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <?php require __DIR__ . '/inc/topbar.php'; ?>

                <div class="container-fluid">

                    <h1 class="h3 mb-4 text-gray-800">Vaccinations enregistrées</h1>

                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 fw-bold text-primary">Carnets des utilisateurs (<?= count($rows) ?> vaccinations)</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle js-datatable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>Utilisateur</th>
                                            <th>E-mail</th>
                                            <th>Vaccin</th>
                                            <th>Injection</th>
                                            <th>Prochain rappel</th>
                                            <th>État</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($rows as $row): $state = reminder_state($row['date_vaccin'], (int) $row['delay']); ?>
                                            <tr>
                                                <td class="fw-bold text-gray-800"><?= e($row['user_name'] . ' ' . $row['surname']) ?></td>
                                                <td><?= e($row['email']) ?></td>
                                                <td>
                                                    <?= e($row['vaccine']) ?>
                                                    <?php if ($row['vaccine_status'] !== 'actif'): ?><span class="badge text-bg-light">désactivé</span><?php endif; ?>
                                                </td>
                                                <td data-order="<?= e($row['date_vaccin'] ?? '') ?>"><?= $row['date_vaccin'] ? e(date_fr($row['date_vaccin'])) : '—' ?></td>
                                                <td data-order="<?= $state['due'] ? $state['due']->format('Y-m-d') : '' ?>"><?= $state['due'] ? e(date_fr($state['due'])) : '—' ?></td>
                                                <td><span class="badge text-bg-<?= $labels[$state['status']][1] ?>"><?= e($labels[$state['status']][0]) ?></span></td>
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
