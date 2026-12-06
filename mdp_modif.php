<?php
/**
 * Choose a new password from an e-mailed reset link (?token=...).
 * The token is checked against its SHA-256 hash, must not be expired and works once.
 */
require __DIR__ . '/inc/app.php';

$token = input('token', $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET);
$reset = null;
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $query = $pdo->prepare(
        "SELECT r.id, r.user_id, u.email
           FROM password_resets r
           JOIN users u ON u.id = r.user_id
          WHERE r.token_hash = :hash AND r.used_at IS NULL AND r.expires_at > NOW() AND u.status = 'actif'"
    );
    $query->execute([':hash' => hash('sha256', $token)]);
    $reset = $query->fetch() ?: null;
}

$errors = [];
if ($reset && isset($_POST['submited'])) {
    csrf_check();
    $password1 = is_string($_POST['password1'] ?? null) ? $_POST['password1'] : '';
    $password2 = is_string($_POST['password2'] ?? null) ? $_POST['password2'] : '';

    if ($passwordError = validate_new_password($password1, $password2)) {
        $errors['password'] = $passwordError;
    } else {
        $pdo->beginTransaction();
        // Mark the token as used first; the condition makes a concurrent second use fail.
        $used = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = :id AND used_at IS NULL');
        $used->execute([':id' => $reset['id']]);
        if ($used->rowCount() === 1) {
            $pdo->prepare('UPDATE users SET password = :password WHERE id = :id')
                ->execute([':password' => password_hash($password1, PASSWORD_DEFAULT), ':id' => $reset['user_id']]);
            $pdo->prepare('DELETE FROM password_resets WHERE user_id = :user AND id <> :id')
                ->execute([':user' => $reset['user_id'], ':id' => $reset['id']]);
            $pdo->commit();
            clear_attempts('login:' . $reset['email'] . '|' . client_ip());
            flash('success', 'Votre mot de passe a été modifié. Vous pouvez vous connecter.');
            redirect('index.php#connexion');
        }
        $pdo->rollBack();
        $reset = null;
    }
}

if (!$reset) {
    http_response_code(400);
}

$pageTitle = 'Nouveau mot de passe';
require __DIR__ . '/inc/header-front.php';
?>
<section class="container narrow">
  <div class="card form-card">
    <h1>Nouveau mot de passe</h1>
    <?php if (!$reset): ?>
      <div class="alert alert-error" role="alert">Ce lien de réinitialisation est invalide, a expiré ou a déjà été utilisé.</div>
      <p><a class="btn" href="<?= e(url('mot_de_passe_oublier.php')) ?>">Demander un nouveau lien</a></p>
    <?php else: ?>
      <p class="muted">Choisissez un nouveau mot de passe pour <strong><?= e($reset['email']) ?></strong>.</p>
      <form action="<?= e(url('mdp_modif.php')) ?>" method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label for="password1">Nouveau mot de passe <small>(<?= PASSWORD_MIN_LENGTH ?> caractères min.)</small></label>
        <input type="password" id="password1" name="password1" autocomplete="new-password" required>
        <label for="password2">Confirmation</label>
        <input type="password" id="password2" name="password2" autocomplete="new-password" required>
        <?php if (!empty($errors['password'])): ?><p class="field-error"><?= e($errors['password']) ?></p><?php endif; ?>
        <button type="submit" class="btn btn-block" name="submited" value="1">Enregistrer</button>
      </form>
    <?php endif; ?>
  </div>
</section>
<?php
require __DIR__ . '/inc/footer-front.php';
