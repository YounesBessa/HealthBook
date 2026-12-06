<?php
/**
 * Admin dashboard: statistics, charts and the vaccine catalogue (add, edit,
 * activate/deactivate). State changes are POST requests with a CSRF token.
 */
require __DIR__ . '/../inc/app.php';

$admin = require_admin();
$errors = [];
$form = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = input('action');
    $id = (int) input('id');

    if ($action === 'toggle') {
        $query = $pdo->prepare('SELECT id, name, status FROM vaccins WHERE id = :id');
        $query->execute([':id' => $id]);
        $vaccine = $query->fetch() ?: abort(404, 'Vaccin introuvable');
        $newStatus = $vaccine['status'] === 'actif' ? 'desactive' : 'actif';
        $pdo->prepare('UPDATE vaccins SET status = :status, updated_at = NOW() WHERE id = :id')
            ->execute([':status' => $newStatus, ':id' => $id]);
        flash('success', $vaccine['name'] . ($newStatus === 'actif' ? ' est de nouveau disponible.' : ' a été désactivé.'));
        redirect('admin/index.php#vaccins');
    }

    if ($action === 'save') {
        $form = [
            'id'          => $id,
            'name'        => input('name'),
            'description' => input('description'),
            'delay'       => input('delay'),
        ];
        $errors = ValidationText($errors, $form['name'], 'name', 2, 50);
        $errors = ValidationText($errors, $form['description'], 'description', 10, 2000);
        $delay = filter_var($form['delay'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 600]]);
        if ($delay === false) {
            $errors['delay'] = 'Nombre de mois entre 0 et 600 (0 = pas de rappel)';
        }
        if (!isset($errors['name'])) {
            $query = $pdo->prepare('SELECT id FROM vaccins WHERE name = :name AND id <> :id');
            $query->execute([':name' => $form['name'], ':id' => $id]);
            if ($query->fetch()) {
                $errors['name'] = 'Un vaccin porte déjà ce nom';
            }
        }

        if (!$errors) {
            $params = [':name' => $form['name'], ':description' => $form['description'], ':delay' => $delay];
            if ($id > 0) {
                $query = $pdo->prepare('UPDATE vaccins SET name = :name, description = :description, delay = :delay, updated_at = NOW() WHERE id = :id');
                $query->execute($params + [':id' => $id]);
                flash('success', 'Vaccin « ' . $form['name'] . ' » modifié.');
            } else {
                $pdo->prepare("INSERT INTO vaccins (name, description, delay, created_at, updated_at, status) VALUES (:name, :description, :delay, NOW(), NOW(), 'actif')")
                    ->execute($params);
                flash('success', 'Vaccin « ' . $form['name'] . ' » ajouté au catalogue.');
            }
            redirect('admin/index.php#vaccins');
        }
    }
}

// Form: vaccine selected with ?edit=ID, or a blank "add" form
if ($form === null) {
    $editId = filter_var($_GET['edit'] ?? '', FILTER_VALIDATE_INT) ?: 0;
    $form = ['id' => 0, 'name' => '', 'description' => '', 'delay' => '0'];
    if ($editId) {
        $query = $pdo->prepare('SELECT id, name, description, delay FROM vaccins WHERE id = :id');
        $query->execute([':id' => $editId]);
        $form = $query->fetch() ?: abort(404, 'Vaccin introuvable');
    }
}

// Catalogue
$vaccins = $pdo->query(
    'SELECT v.*, COUNT(uv.id) AS nb_users
       FROM vaccins v
  LEFT JOIN user_vaccin uv ON uv.id_vaccin = v.id
   GROUP BY v.id
   ORDER BY v.name'
)->fetchAll();

// Statistics
$nbUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$nbLinks = (int) $pdo->query('SELECT COUNT(*) FROM user_vaccin')->fetchColumn();
$nbVaccins = count($vaccins);
$nbActive = count(array_filter($vaccins, static fn ($v) => $v['status'] === 'actif'));
$percentActive = $nbVaccins > 0 ? (int) round($nbActive / $nbVaccins * 100) : 0;
$average = $nbUsers > 0 ? $nbLinks / $nbUsers : 0;

$popular = $vaccins;
usort($popular, static fn ($a, $b) => $b['nb_users'] <=> $a['nb_users']);
$popular = array_slice($popular, 0, 8);

$reminderLabels = [
    'overdue' => ['En retard', '#e74a3b'],
    'soon'    => ['Dans les ' . REMINDER_SOON_DAYS . ' jours', '#f6c23e'],
    'ok'      => ['À jour', '#1cc88a'],
    'none'    => ['Sans rappel', '#36b9cc'],
    'missing' => ['Date manquante', '#d1d3e2'],
];
$reminderCounts = array_fill_keys(array_keys($reminderLabels), 0);
$rows = $pdo->query("SELECT uv.date_vaccin, v.delay FROM user_vaccin uv JOIN vaccins v ON v.id = uv.id_vaccin WHERE v.status = 'actif'");
foreach ($rows as $row) {
    $reminderCounts[reminder_state($row['date_vaccin'], (int) $row['delay'])['status']]++;
}

$chartData = [
    'vaccines'  => [
        'labels' => array_column($popular, 'name'),
        'values' => array_map('intval', array_column($popular, 'nb_users')),
    ],
    'reminders' => [
        'labels' => array_column($reminderLabels, 0),
        'colors' => array_column($reminderLabels, 1),
        'values' => array_values($reminderCounts),
    ],
];

$pageTitle = 'Tableau de bord';
$withCharts = true;
require __DIR__ . '/inc/header-back.php';
require __DIR__ . '/inc/navbar.php';
?>
        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <?php require __DIR__ . '/inc/topbar.php'; ?>

                <div class="container-fluid">

                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <h1 class="h3 mb-0 text-gray-800">Tableau de bord</h1>
                    </div>

                    <!-- Stat cards -->
                    <div class="row">
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-primary shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row g-0 align-items-center">
                                        <div class="col me-2">
                                            <div class="text-xs fw-bold text-primary text-uppercase mb-1">Utilisateurs</div>
                                            <div class="h5 mb-0 fw-bold text-gray-800"><?= $nbUsers ?></div>
                                        </div>
                                        <div class="col-auto"><i class="fa-solid fa-users fa-2x text-gray-300"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-success shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row g-0 align-items-center">
                                        <div class="col me-2">
                                            <div class="text-xs fw-bold text-success text-uppercase mb-1">Vaccins au catalogue</div>
                                            <div class="h5 mb-0 fw-bold text-gray-800"><?= $nbVaccins ?></div>
                                        </div>
                                        <div class="col-auto"><i class="fa-solid fa-droplet fa-2x text-gray-300"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-info shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row g-0 align-items-center">
                                        <div class="col me-2">
                                            <div class="text-xs fw-bold text-info text-uppercase mb-1">Vaccins disponibles</div>
                                            <div class="row g-0 align-items-center">
                                                <div class="col-auto">
                                                    <div class="h5 mb-0 me-3 fw-bold text-gray-800"><?= $percentActive ?> %</div>
                                                </div>
                                                <div class="col">
                                                    <div class="progress progress-sm me-2">
                                                        <div class="progress-bar bg-info" role="progressbar" style="width: <?= $percentActive ?>%"
                                                            aria-valuenow="<?= $percentActive ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-auto"><i class="fa-solid fa-clipboard-list fa-2x text-gray-300"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-warning shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row g-0 align-items-center">
                                        <div class="col me-2">
                                            <div class="text-xs fw-bold text-warning text-uppercase mb-1">Vaccins par utilisateur (moyenne)</div>
                                            <div class="h5 mb-0 fw-bold text-gray-800"><?= e(number_format($average, 1, ',', ' ')) ?></div>
                                        </div>
                                        <div class="col-auto"><i class="fa-solid fa-kit-medical fa-2x text-gray-300"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Charts -->
                    <div class="row">
                        <div class="col-xl-8 col-lg-7">
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 fw-bold text-primary">Vaccins les plus suivis (nombre d'utilisateurs)</h6>
                                </div>
                                <div class="card-body">
                                    <div class="chart-bar"><canvas id="chartVaccines" aria-label="Utilisateurs par vaccin" role="img"></canvas></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-4 col-lg-5">
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 fw-bold text-primary">État des rappels</h6>
                                </div>
                                <div class="card-body">
                                    <div class="chart-pie"><canvas id="chartReminders" aria-label="Répartition des rappels" role="img"></canvas></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <script type="application/json" id="dashboard-data"><?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

                    <!-- Vaccine catalogue -->
                    <div class="card shadow mb-4" id="vaccins">
                        <div class="card-header py-3">
                            <h6 class="m-0 fw-bold text-primary">Catalogue des vaccins</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle js-datatable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>Nom</th>
                                            <th>Description</th>
                                            <th>Rappel</th>
                                            <th>Utilisateurs</th>
                                            <th>Modifié le</th>
                                            <th>Statut</th>
                                            <th class="no-sort">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($vaccins as $vaccin): ?>
                                            <tr>
                                                <td class="fw-bold text-gray-800"><?= e($vaccin['name']) ?></td>
                                                <td class="description-cell small"><?= e(mb_strimwidth((string) $vaccin['description'], 0, 140, '…')) ?></td>
                                                <td data-order="<?= (int) $vaccin['delay'] ?>"><?= e(delay_label((int) $vaccin['delay'])) ?></td>
                                                <td><?= (int) $vaccin['nb_users'] ?></td>
                                                <td data-order="<?= e($vaccin['updated_at'] ?? $vaccin['created_at']) ?>"><?= e(date_fr($vaccin['updated_at'] ?? $vaccin['created_at'])) ?></td>
                                                <td>
                                                    <?php if ($vaccin['status'] === 'actif'): ?>
                                                        <span class="badge text-bg-success">Actif</span>
                                                    <?php else: ?>
                                                        <span class="badge text-bg-secondary">Désactivé</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="actions">
                                                    <a class="btn btn-sm btn-outline-primary" href="index.php?edit=<?= (int) $vaccin['id'] ?>#vaccin-form">Modifier</a>
                                                    <form method="post" action="index.php">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="toggle">
                                                        <input type="hidden" name="id" value="<?= (int) $vaccin['id'] ?>">
                                                        <?php if ($vaccin['status'] === 'actif'): ?>
                                                            <button type="submit" class="btn btn-sm btn-outline-danger">Désactiver</button>
                                                        <?php else: ?>
                                                            <button type="submit" class="btn btn-sm btn-outline-success">Activer</button>
                                                        <?php endif; ?>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Add / edit form -->
                    <div class="card shadow mb-4" id="vaccin-form">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 fw-bold text-primary"><?= $form['id'] ? 'Modifier « ' . e($form['name']) . ' »' : 'Ajouter un vaccin' ?></h6>
                            <?php if ($form['id']): ?>
                                <a href="index.php#vaccin-form" class="small">Annuler / ajouter un vaccin</a>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <form method="post" action="index.php#vaccin-form" novalidate>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="save">
                                <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
                                <div class="row g-3">
                                    <div class="col-md-8">
                                        <label class="form-label" for="name">Nom</label>
                                        <input class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" id="name" name="name" maxlength="50" value="<?= e($form['name']) ?>">
                                        <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="delay">Rappel (en mois, 0 = aucun)</label>
                                        <input class="form-control<?= isset($errors['delay']) ? ' is-invalid' : '' ?>" id="delay" name="delay" type="number" min="0" max="600" value="<?= e($form['delay']) ?>">
                                        <?php if (isset($errors['delay'])): ?><div class="invalid-feedback"><?= e($errors['delay']) ?></div><?php endif; ?>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="description">Description</label>
                                        <textarea class="form-control<?= isset($errors['description']) ? ' is-invalid' : '' ?>" id="description" name="description" rows="4"><?= e($form['description']) ?></textarea>
                                        <?php if (isset($errors['description'])): ?><div class="invalid-feedback"><?= e($errors['description']) ?></div><?php endif; ?>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary"><?= $form['id'] ? 'Enregistrer les modifications' : 'Ajouter le vaccin' ?></button>
                                    </div>
                                </div>
                            </form>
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
