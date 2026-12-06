<?php
/**
 * Error page body, rendered by abort(). Expects $errorCode, $errorTitle, $errorMessage.
 */
$pageTitle = $errorTitle;
require __DIR__ . '/header-front.php';
?>
<section class="container narrow">
  <div class="card error-card">
    <p class="error-code"><?= e($errorCode) ?></p>
    <h1><?= e($errorTitle) ?></h1>
    <p class="muted"><?= e($errorMessage) ?></p>
    <a class="btn" href="<?= e(url('index.php')) ?>">Retour à l'accueil</a>
  </div>
</section>
<?php
require __DIR__ . '/footer-front.php';
