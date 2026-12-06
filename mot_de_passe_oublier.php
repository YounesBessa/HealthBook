<?php
/**
 * Forgotten password: e-mails a single-use reset link valid for one hour.
 * The page never says whether the address has an account.
 */
require __DIR__ . '/inc/app.php';

const RESET_TOKEN_TTL_MINUTES = 60;

$errors = [];
$sent = false;

if (isset($_POST['submited'])) {
    csrf_check();
    $email = mb_strtolower(input('email'));

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Veuillez renseigner un e-mail valide';
    } elseif (too_many_attempts('reset-ip:' . client_ip(), 5, 3600) || too_many_attempts('reset:' . $email, 3, 3600)) {
        $errors['email'] = 'Trop de demandes. Réessayez dans une heure.';
    } else {
        hit_attempt('reset-ip:' . client_ip());
        hit_attempt('reset:' . $email);

        $query = $pdo->prepare("SELECT id, surname FROM users WHERE email = :email AND status = 'actif'");
        $query->execute([':email' => $email]);
        $account = $query->fetch();

        if ($account) {
            $token = bin2hex(random_bytes(32));
            // Only the hash is stored: a database leak does not expose usable links.
            $pdo->prepare('DELETE FROM password_resets WHERE user_id = :user')->execute([':user' => $account['id']]);
            $pdo->prepare(
                'INSERT INTO password_resets (user_id, token_hash, expires_at, created_at)
                 VALUES (:user, :hash, NOW() + INTERVAL ' . RESET_TOKEN_TTL_MINUTES . ' MINUTE, NOW())'
            )->execute([':user' => $account['id'], ':hash' => hash('sha256', $token)]);

            $link = $config['app']['url'] . '/mdp_modif.php?token=' . $token;
            $body = "Bonjour {$account['surname']},\n\n"
                . "Une réinitialisation du mot de passe de votre compte HealthBook a été demandée.\n"
                . "Pour choisir un nouveau mot de passe, ouvrez ce lien (valable " . RESET_TOKEN_TTL_MINUTES . " minutes, utilisable une seule fois) :\n\n"
                . $link . "\n\n"
                . "Si vous n'êtes pas à l'origine de cette demande, ignorez simplement cet e-mail.\n\n"
                . "L'équipe HealthBook";
            send_mail($email, 'HealthBook : réinitialisation de votre mot de passe', $body);
        }
        $sent = true;
    }
}

$pageTitle = 'Mot de passe oublié';
require __DIR__ . '/inc/header-front.php';
?>
<section class="container narrow">
  <div class="card form-card">
    <h1>Mot de passe oublié</h1>
    <?php if ($sent): ?>
      <div class="alert alert-success" role="status">
        Si un compte existe pour cette adresse, un e-mail contenant un lien de réinitialisation
        (valable <?= RESET_TOKEN_TTL_MINUTES ?> minutes) vient de lui être envoyé.
      </div>
      <?php if ($config['app']['demo']): ?>
        <div class="alert alert-info" role="status">
          E-mail désactivé en démo : le message n'a pas été envoyé, il a seulement été enregistré dans le journal du serveur.
        </div>
      <?php endif; ?>
      <p class="form-links"><a href="<?= e(url('index.php')) ?>">Retour à la connexion</a></p>
    <?php else: ?>
      <p class="muted">Indiquez l'adresse e-mail de votre compte : nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>
      <form action="" method="post" novalidate>
        <?= csrf_field() ?>
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" autocomplete="email" value="<?= e(input('email')) ?>" required>
        <?php if (!empty($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
        <button type="submit" class="btn btn-block" name="submited" value="1">Envoyer le lien</button>
      </form>
      <p class="form-links"><a href="<?= e(url('index.php')) ?>">Retour à la connexion</a></p>
    <?php endif; ?>
  </div>
</section>
<?php
require __DIR__ . '/inc/footer-front.php';
