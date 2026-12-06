<?php
require __DIR__ . '/inc/app.php';

$user = require_login();
$userId = (int) $user['id'];

$myVaccines = user_vaccines($pdo, $userId);
$reminders  = pending_reminders($myVaccines);

// Active vaccines the user has not added yet
$query = $pdo->prepare(
    "SELECT v.id, v.name, v.description, v.delay
       FROM vaccins v
      WHERE v.status = 'actif'
        AND v.id NOT IN (SELECT id_vaccin FROM user_vaccin WHERE id_user = :user)
      ORDER BY v.name"
);
$query->execute([':user' => $userId]);
$catalogue = $query->fetchAll();

$counts = array_count_values(array_map(static fn ($v) => $v['reminder']['status'], $myVaccines));
$statusLabels = [
    'overdue' => 'En retard',
    'soon'    => 'Bientôt',
    'ok'      => 'À jour',
    'none'    => 'À jour',
    'missing' => 'Date manquante',
];
$today = date('Y-m-d');

$pageTitle = 'Mon carnet';
require __DIR__ . '/inc/header-front.php';
?>
<div class="container profile">
  <section class="card profile-header">
    <img src="<?= e(url('asset/img/avatar.png')) ?>" alt="" width="72" height="72" class="avatar">
    <div>
      <h1><?= e($user['surname'] . ' ' . $user['name']) ?></h1>
      <p class="muted"><?= e($user['email']) ?></p>
    </div>
    <dl class="stats">
      <div><dt>Vaccins</dt><dd><?= count($myVaccines) ?></dd></div>
      <div class="stat-overdue"><dt>En retard</dt><dd><?= $counts['overdue'] ?? 0 ?></dd></div>
      <div class="stat-soon"><dt>À venir</dt><dd><?= $counts['soon'] ?? 0 ?></dd></div>
    </dl>
  </section>

  <section class="card reminders-panel" aria-labelledby="rappels">
    <h2 id="rappels">Mes rappels</h2>
    <?php if ($reminders): ?>
      <ul class="reminder-list">
        <?php foreach ($reminders as $item): ?>
          <li class="reminder reminder-<?= e($item['reminder']['status']) ?>">
            <span class="badge badge-<?= e($item['reminder']['status']) ?>"><?= e($statusLabels[$item['reminder']['status']]) ?></span>
            <strong><?= e($item['name']) ?></strong>
            <span><?= e(reminder_text($item['reminder'])) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php elseif ($myVaccines): ?>
      <p class="empty">Aucun rappel en retard ni prévu dans les <?= REMINDER_SOON_DAYS ?> prochains jours.</p>
    <?php else: ?>
      <p class="empty">Ajoutez vos vaccins ci-dessous pour voir vos prochains rappels.</p>
    <?php endif; ?>
    <?php if (!empty($counts['missing'])): ?>
      <p class="muted small"><?= (int) $counts['missing'] ?> vaccin(s) sans date d'injection : renseignez la date pour calculer le rappel.</p>
    <?php endif; ?>
  </section>

  <section aria-labelledby="mes-vaccins">
    <h2 id="mes-vaccins" class="section-title">Mes vaccins</h2>
    <?php if (!$myVaccines): ?>
      <p class="card empty">Vous n'avez ajouté aucun vaccin pour le moment.</p>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($myVaccines as $vaccine): $state = $vaccine['reminder']['status']; ?>
          <article class="card vaccine-card status-<?= e($state) ?>">
            <header class="vaccine-head">
              <h3><?= e($vaccine['name']) ?></h3>
              <span class="badge badge-<?= e($state) ?>"><?= e($statusLabels[$state]) ?></span>
            </header>
            <p class="description"><?= e($vaccine['description']) ?></p>
            <dl class="vaccine-meta">
              <div><dt>Dernière injection</dt><dd><?= $vaccine['date_vaccin'] ? e(date_fr($vaccine['date_vaccin'])) : 'Non renseignée' ?></dd></div>
              <div><dt>Rappel</dt><dd><?= e(delay_label((int) $vaccine['delay'])) ?></dd></div>
            </dl>
            <p class="next-reminder"><?= e(reminder_text($vaccine['reminder'])) ?></p>
            <div class="vaccine-actions">
              <form action="<?= e(url('vaccins.php')) ?>" method="post" class="date-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="date">
                <input type="hidden" name="id" value="<?= (int) $vaccine['id_vaccin'] ?>">
                <label class="sr-only" for="date-<?= (int) $vaccine['id_vaccin'] ?>">Date d'injection</label>
                <input type="date" id="date-<?= (int) $vaccine['id_vaccin'] ?>" name="date_vaccin" max="<?= $today ?>" value="<?= e($vaccine['date_vaccin']) ?>" required>
                <button type="submit" class="btn btn-small">Enregistrer</button>
              </form>
              <form action="<?= e(url('vaccins.php')) ?>" method="post" onsubmit="return confirm('Retirer ce vaccin de votre carnet ?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="id" value="<?= (int) $vaccine['id_vaccin'] ?>">
                <button type="submit" class="btn btn-small btn-ghost">Retirer</button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section aria-labelledby="catalogue">
    <h2 id="catalogue" class="section-title">Ajouter un vaccin</h2>
    <?php if (!$catalogue): ?>
      <p class="card empty">Tous les vaccins disponibles sont déjà dans votre carnet.</p>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($catalogue as $vaccine): ?>
          <article class="card vaccine-card catalogue-card">
            <header class="vaccine-head">
              <h3><?= e($vaccine['name']) ?></h3>
              <span class="tag"><?= e(delay_label((int) $vaccine['delay'])) ?></span>
            </header>
            <p class="description"><?= e($vaccine['description']) ?></p>
            <form action="<?= e(url('vaccins.php')) ?>" method="post" class="date-form">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="id" value="<?= (int) $vaccine['id'] ?>">
              <label for="add-<?= (int) $vaccine['id'] ?>">Date d'injection <small>(facultatif)</small></label>
              <div class="inline-fields">
                <input type="date" id="add-<?= (int) $vaccine['id'] ?>" name="date_vaccin" max="<?= $today ?>">
                <button type="submit" class="btn btn-small">Ajouter</button>
              </div>
            </form>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php
require __DIR__ . '/inc/footer-front.php';
