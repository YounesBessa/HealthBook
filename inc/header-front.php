<?php
$navUser = current_user();
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$navLinks = ['index.php' => 'Accueil'];
if ($navUser) {
    $navLinks['profil.php'] = 'Mon carnet';
}
$navLinks['contact.php'] = "L'équipe";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(isset($pageTitle) ? $pageTitle . ' · HealthBook' : 'HealthBook · Carnet de vaccination électronique') ?></title>
  <meta name="description" content="HealthBook, votre carnet de vaccination électronique : vaccins, dates d'injection et rappels.">
  <link rel="icon" type="image/png" href="<?= e(url('asset/img/favicon.png')) ?>">
  <link rel="stylesheet" href="<?= e(url('asset/css/style.css')) ?>">
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="<?= e(url('index.php')) ?>">
        <img src="<?= e(url('asset/img/logo.png')) ?>" alt="HealthBook" width="107" height="62">
      </a>
      <nav class="main-nav" aria-label="Navigation principale">
        <ul>
          <?php foreach ($navLinks as $href => $label): ?>
            <li><a href="<?= e(url($href)) ?>"<?= $currentPage === $href ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a></li>
          <?php endforeach; ?>
          <?php if ($navUser && $navUser['role'] === 'admin'): ?>
            <li><a href="<?= e(url('admin/index.php')) ?>">Admin</a></li>
          <?php endif; ?>
          <?php if ($navUser): ?>
            <li>
              <form action="<?= e(url('logout.php')) ?>" method="post" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="nav-button">Déconnexion</button>
              </form>
            </li>
          <?php else: ?>
            <li><a class="nav-cta" href="<?= e(url('index.php#connexion')) ?>">Connexion</a></li>
          <?php endif; ?>
        </ul>
      </nav>
    </div>
  </header>
  <?php if (!empty($config['app']['demo'])): ?>
    <div class="demo-banner">Version de démonstration : les données sont réinitialisées chaque nuit et aucun e-mail n'est envoyé.</div>
  <?php endif; ?>
  <main class="site-main">
    <?php $flashes = isset($pdo) ? take_flashes() : []; ?>
    <?php if ($flashes): ?>
      <div class="container flashes">
        <?php foreach ($flashes as $flashMessage): ?>
          <div class="alert alert-<?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
