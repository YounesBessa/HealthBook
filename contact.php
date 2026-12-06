<?php
require __DIR__ . '/inc/app.php';

$team = [
    ['name' => 'Younès Bessa',  'role' => 'Intégration et design du site', 'photo' => 'imgcontact1.jpg'],
    ['name' => 'Cyril Bationo', 'role' => 'En-tête, logo et page équipe',  'photo' => 'imgcontact2.jpg'],
    ['name' => 'Clément Blin',  'role' => 'Base de données et carnet',     'photo' => 'imgcontact3.jpg'],
    ['name' => 'Julien Morel',  'role' => 'Comptes et back-office',        'photo' => 'imgcontact4.jpg'],
];

$pageTitle = "L'équipe";
require __DIR__ . '/inc/header-front.php';
?>
<div class="container contact">
  <div class="contact-visual">
    <img src="<?= e(url('asset/img/pagecontact.jpg')) ?>" alt="Développeur devant ses écrans" width="900" height="1349" loading="lazy">
  </div>
  <section class="contact-team">
    <h1>L'équipe</h1>
    <p class="muted">HealthBook a été conçu et développé en deux semaines par quatre étudiants en développement web.</p>
    <div class="team-grid">
      <?php foreach ($team as $member): ?>
        <figure class="card team-member">
          <img src="<?= e(url('asset/img/' . $member['photo'])) ?>" alt="" width="720" height="480" loading="lazy">
          <figcaption>
            <h2><?= e($member['name']) ?></h2>
            <p><?= e($member['role']) ?></p>
          </figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </section>
</div>
<?php
require __DIR__ . '/inc/footer-front.php';
