<?php
require __DIR__ . '/inc/app.php';

$user = current_user();
$errors = [];     // login form
$errorsIns = [];  // sign-up form

// Inscription
if (!$user && isset($_POST['submitinscription'])) {
    csrf_check();
    $surname = input('surname');
    $name    = input('name');
    $email1  = mb_strtolower(input('email1'));
    $password1 = $_POST['password1'] ?? '';
    $password2 = $_POST['password2'] ?? '';
    $password1 = is_string($password1) ? $password1 : '';
    $password2 = is_string($password2) ? $password2 : '';

    if (too_many_attempts('register:' . client_ip(), 5, 3600)) {
        $errorsIns['global'] = 'Trop de comptes créés depuis votre connexion. Réessayez dans une heure.';
    } else {
        $errorsIns = ValidationText($errorsIns, $surname, 'surname', 2, 50);
        $errorsIns = ValidationText($errorsIns, $name, 'name', 2, 50);

        if ($email1 === '') {
            $errorsIns['email1'] = 'Veuillez renseigner un e-mail';
        } elseif (!filter_var($email1, FILTER_VALIDATE_EMAIL) || mb_strlen($email1) > 200) {
            $errorsIns['email1'] = 'Veuillez renseigner un e-mail valide';
        } else {
            $query = $pdo->prepare('SELECT id FROM users WHERE email = :email');
            $query->execute([':email' => $email1]);
            if ($query->fetch()) {
                $errorsIns['email1'] = 'Cet e-mail est déjà utilisé';
            }
        }

        if ($passwordError = validate_new_password($password1, $password2)) {
            $errorsIns['password'] = $passwordError;
        }
    }

    if (count($errorsIns) === 0) {
        $query = $pdo->prepare(
            "INSERT INTO users (surname, name, email, password, created_at, role, status)
             VALUES (:surname, :name, :email, :password, NOW(), 'user', 'actif')"
        );
        $query->execute([
            ':surname'  => $surname,
            ':name'     => $name,
            ':email'    => $email1,
            ':password' => password_hash($password1, PASSWORD_DEFAULT),
        ]);
        hit_attempt('register:' . client_ip());
        login_user(['id' => $pdo->lastInsertId()]);
        flash('success', 'Bienvenue ' . $surname . ' ! Ajoutez vos vaccins et leurs dates pour recevoir vos rappels.');
        redirect('profil.php');
    }
}

// Connexion
if (!$user && isset($_POST['submitconnexion'])) {
    csrf_check();
    $email    = mb_strtolower(input('email'));
    $password = $_POST['password'] ?? '';
    $password = is_string($password) ? $password : '';
    $ipKey    = 'login-ip:' . client_ip();
    $userKey  = 'login:' . $email . '|' . client_ip();

    if ($email === '' || $password === '') {
        $errors['email'] = 'Veuillez renseigner votre e-mail et votre mot de passe';
    } elseif (too_many_attempts($userKey, 5, 900) || too_many_attempts($ipKey, 30, 900)) {
        $errors['email'] = 'Trop de tentatives de connexion. Réessayez dans 15 minutes.';
    } else {
        $query = $pdo->prepare('SELECT id, password, status FROM users WHERE email = :email');
        $query->execute([':email' => $email]);
        $found = $query->fetch();
        // Always run password_verify so response time does not reveal unknown e-mails.
        $valid = password_verify($password, $found['password'] ?? '$2y$12$VfnOoZ7VHYa0Fzuoia7EieaBLnkSvIPLZ1OZ5mePJam9BTCij6zWS');

        if ($found && $valid) {
            if ($found['status'] !== 'actif') {
                $errors['email'] = 'Ce compte a été désactivé par un administrateur.';
            } else {
                clear_attempts($userKey);
                if (password_needs_rehash($found['password'], PASSWORD_DEFAULT)) {
                    $pdo->prepare('UPDATE users SET password = :p WHERE id = :id')
                        ->execute([':p' => password_hash($password, PASSWORD_DEFAULT), ':id' => $found['id']]);
                }
                login_user($found);
                redirect('profil.php');
            }
        } else {
            hit_attempt($userKey);
            hit_attempt($ipKey);
            $errors['email'] = 'E-mail ou mot de passe incorrect';
        }
    }
}

// Logged-in visitors see a summary of their reminders instead of the forms.
$reminders = $user ? pending_reminders(user_vaccines($pdo, (int) $user['id'])) : [];

require __DIR__ . '/inc/header-front.php';
?>
<section class="hero">
  <div class="container hero-inner">
    <div class="hero-text">
      <h1>Votre carnet de vaccination, toujours à jour.</h1>
      <p class="lead">HealthBook est un carnet de vaccination électronique : notez vos vaccins et leurs dates d'injection,
        et sachez d'un coup d'œil quels rappels approchent ou sont en retard.</p>
      <ul class="hero-points">
        <li>Catalogue des vaccins courants avec leur fréquence de rappel</li>
        <li>Calcul automatique de la date du prochain rappel</li>
        <li>Alertes pour les rappels à venir et en retard</li>
      </ul>
    </div>

    <?php if ($user): ?>
      <div class="card welcome-card">
        <h2>Bonjour <?= e($user['surname']) ?></h2>
        <?php if ($reminders): ?>
          <p>Vous avez <strong><?= count($reminders) ?> rappel<?= count($reminders) > 1 ? 's' : '' ?></strong> à surveiller :</p>
          <ul class="reminder-list compact">
            <?php foreach (array_slice($reminders, 0, 4) as $item): ?>
              <li class="reminder reminder-<?= e($item['reminder']['status']) ?>">
                <strong><?= e($item['name']) ?></strong>
                <span><?= e(reminder_text($item['reminder'])) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p>Aucun rappel en retard ni à venir dans les <?= REMINDER_SOON_DAYS ?> prochains jours.</p>
        <?php endif; ?>
        <a class="btn" href="<?= e(url('profil.php')) ?>">Ouvrir mon carnet</a>
      </div>
    <?php else: ?>
      <div class="auth-forms">
        <div class="card form-card" id="connexion">
          <h2>Connexion</h2>
          <form action="<?= e(url('index.php#connexion')) ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <?php if (!empty($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" autocomplete="username" value="<?= e(input('email')) ?>" required>
            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required>
            <button type="submit" class="btn btn-block" name="submitconnexion" value="1">Se connecter</button>
          </form>
          <p class="form-links"><a href="<?= e(url('mot_de_passe_oublier.php')) ?>">Mot de passe oublié ?</a></p>
          <?php if (!empty($config['app']['demo'])): ?>
            <p class="demo-hint">Compte de démo : <code>demo@example.com</code> / <code>demo-password</code></p>
          <?php endif; ?>
        </div>

        <div class="card form-card" id="inscription">
          <h2>Inscription</h2>
          <form action="<?= e(url('index.php#inscription')) ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <?php if (!empty($errorsIns['global'])): ?><p class="field-error"><?= e($errorsIns['global']) ?></p><?php endif; ?>
            <div class="form-row">
              <div>
                <label for="surname">Prénom</label>
                <input id="surname" type="text" name="surname" autocomplete="given-name" value="<?= e(input('surname')) ?>" required>
                <?php if (!empty($errorsIns['surname'])): ?><p class="field-error"><?= e($errorsIns['surname']) ?></p><?php endif; ?>
              </div>
              <div>
                <label for="name">Nom</label>
                <input id="name" type="text" name="name" autocomplete="family-name" value="<?= e(input('name')) ?>" required>
                <?php if (!empty($errorsIns['name'])): ?><p class="field-error"><?= e($errorsIns['name']) ?></p><?php endif; ?>
              </div>
            </div>
            <label for="email1">E-mail</label>
            <input id="email1" type="email" name="email1" autocomplete="email" value="<?= e(input('email1')) ?>" required>
            <?php if (!empty($errorsIns['email1'])): ?><p class="field-error"><?= e($errorsIns['email1']) ?></p><?php endif; ?>
            <label for="password1">Mot de passe <small>(<?= PASSWORD_MIN_LENGTH ?> caractères min.)</small></label>
            <input id="password1" type="password" name="password1" autocomplete="new-password" required>
            <label for="password2">Confirmation du mot de passe</label>
            <input id="password2" type="password" name="password2" autocomplete="new-password" required>
            <?php if (!empty($errorsIns['password'])): ?><p class="field-error"><?= e($errorsIns['password']) ?></p><?php endif; ?>
            <button type="submit" class="btn btn-block btn-secondary" name="submitinscription" value="1">Créer mon compte</button>
          </form>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="container features">
  <div class="feature">
    <h3>1. Créez votre compte</h3>
    <p>Quelques secondes suffisent : nom, e-mail et mot de passe.</p>
  </div>
  <div class="feature">
    <h3>2. Ajoutez vos vaccins</h3>
    <p>Choisissez dans le catalogue et indiquez la date de votre dernière injection.</p>
  </div>
  <div class="feature">
    <h3>3. Suivez vos rappels</h3>
    <p>HealthBook calcule la date de chaque rappel et vous signale ceux qui approchent.</p>
  </div>
</section>
<?php
require __DIR__ . '/inc/footer-front.php';
