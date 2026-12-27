<?php
require_once __DIR__ . '/../includes/init.php';
if (FrontAuthC::estConnecte()) redirect('frontoffice/gestion_centres.php');
$erreurs = [];
$email = '';
if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Session expirée. Rechargez la page.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !FrontAuthC::estConnecte() && !(new FrontAuthC())->connecter($email, (string)($_POST['password'] ?? ''))) {
            $erreurs[] = 'Adresse e-mail ou mot de passe incorrect, ou compte désactivé.';
        } else {
            redirect('frontoffice/gestion_centres.php');
        }
    }
}
$titre = 'Connexion utilisateur | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
 <div class="auth-wrap"><section class="card auth-card">
  <h1>Connexion utilisateur</h1>
  <p class="muted">Connectez-vous pour accéder à la gestion des centres et de leurs adresses.</p>
  <?= afficherErreurs($erreurs) ?>
  <form method="post" data-validate>
   <?= csrf_field() ?>
   <label for="email">Adresse e-mail</label>
   <input type="email" id="email" name="email" required maxlength="150" autocomplete="username" value="<?= e($email) ?>">
   <label for="password">Mot de passe</label>
   <input type="password" id="password" name="password" required maxlength="72" autocomplete="current-password">
   <button class="btn btn-primary btn-block" type="submit">Se connecter</button>
  </form>
  <p class="switch-link"><a href="<?= e(front('centres.php')) ?>">Retour au site public</a></p>
 </section></div>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; require_once __DIR__ . '/partials/scripts.php'; ?>
