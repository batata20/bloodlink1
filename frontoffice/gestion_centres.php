<?php
require_once __DIR__ . '/../includes/init.php';
FrontAuthC::exigerConnexion();
require_once __DIR__ . '/../controllers/CentreC.php';
require_once __DIR__ . '/../controllers/AdresseC.php';
require_once __DIR__ . '/../models/Centre.php';
require_once __DIR__ . '/../models/Adresse.php';

$centreC = new CentreC();
$schemaProprietaireOK = $centreC->assurerColonneProprietaire();
$adresseC = new AdresseC();
$utilisateur = FrontAuthC::utilisateur();
$userId = (int) $utilisateur['id'];
$erreurs = [];
$succes = '';
$edition = null;
$adresseEdition = null;

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Session expirée. Rechargez la page.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($action === 'supprimer' && $id) {
            if (!$centreC->getCentreUtilisateur($id, $userId)) {
                $erreurs[] = 'Action refusée : ce centre ne vous appartient pas.';
            } elseif ($centreC->deleteCentre($id, $userId)) {
                flash('ok', 'Centre et adresse associée supprimés.');
                redirect('frontoffice/gestion_centres.php');
            } else {
                $erreurs[] = 'Suppression impossible : vérifiez les réservations, campagnes ou comptes liés.';
            }
        } elseif (in_array($action, ['ajouter', 'modifier'], true)) {
            $centreData = $_POST;
            $centreData['name'] = $_POST['centre_name'] ?? '';
            $centreData['latitude'] = $_POST['centre_latitude'] ?? '';
            $centreData['longitude'] = $_POST['centre_longitude'] ?? '';
            $adresseData = $_POST;
            $adresseData['name'] = $_POST['adresse_name'] ?? '';
            $adresseData['latitude'] = $_POST['adresse_latitude'] ?? '';
            $adresseData['longitude'] = $_POST['adresse_longitude'] ?? '';
            $centre = Centre::fromArray($centreData);
            $adresse = Adresse::fromArray($adresseData);
            $centre->setStatus('pending'); // un utilisateur ne peut jamais publier/valider directement un centre
            $erreurs = $adresseC->valider($adresse);
            if ($action === 'modifier') {
                $courant = $id ? $centreC->getCentreUtilisateur($id, $userId) : null;
                if (!$courant) $erreurs[] = 'Centre introuvable.';
                else {
                    $centre->setStatus($courant['status']);
                    $centre->setAdresseId((int)$courant['adresse_id']);
                    $centre->setAddress($adresse->getName());
                    $centre->setPostalCode($adresse->getCode());
                    $erreurs = array_merge($erreurs, $centreC->valider($centre, $id, false));
                }
            } else {
                $centre->setAddress($adresse->getName());
                $centre->setPostalCode($adresse->getCode());
                $erreurs = array_merge($erreurs, $centreC->valider($centre, null, false));
            }
            if (!$erreurs) {
                $ok = $action === 'ajouter'
                    ? $centreC->addCentreAvecAdresse($centre, $adresse, $userId)
                    : $centreC->updateCentre($centre, $id, $adresse, $userId);
                if ($ok) {
                    flash('ok', $action === 'ajouter'
                        ? 'Centre créé. Son statut est « en attente » jusqu’à validation par l’administrateur.'
                        : 'Centre et adresse modifiés.');
                    redirect('frontoffice/gestion_centres.php');
                }
                $erreurs[] = 'Enregistrement impossible. Vérifiez les données et réessayez.';
            }
            $edition = $_POST;
            $adresseEdition = $_POST;
        }
    }
}
if (isset($_GET['modifier'])) {
    $id = filter_var($_GET['modifier'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id) {
        $edition = $centreC->getCentreUtilisateur($id, $userId);
        if ($edition) {
            $adresseEdition = $adresseC->getAdresse((int)$edition['adresse_id']);
            if ($adresseEdition) $adresseEdition['ville_id'] = $adresseEdition['ville_id'] ?? '';
        } else {
            $erreurs[] = 'Action refusée : ce centre ne vous appartient pas ou il n’existe pas.';
        }
    }
}
$centres = $centreC->listeCentresUtilisateur($userId);
$villes = $adresseC->optionsVilles();
$flashMessage = pullFlash();
$titre = 'Gestion des centres | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
$val = static function($source, $key, $default = '') { return e($source[$key] ?? $default); };
?>
<main class="site-main">
 <section class="section wrap">
  <div style="display:flex;justify-content:space-between;gap:16px;align-items:center;flex-wrap:wrap">
   <div><h1>Espace de gestion</h1><p class="muted">Connecté : <?= e($utilisateur['username']) ?> (<?= e($utilisateur['email']) ?>)</p></div>
   <form method="post" action="<?= e(front('deconnexion.php')) ?>"><?= csrf_field() ?><button class="btn btn-secondary" type="submit">Déconnexion</button></form>
  </div>
  <?= $flashMessage ?>
  <?= afficherErreurs($erreurs) ?>
  <?php if (!$schemaProprietaireOK): ?><p class="alert alert-danger">La base de données n'a pas pu être mise à jour. Vérifiez les droits ALTER de MySQL et la configuration de la base.</p><?php endif; ?>
  <p class="muted">Vous pouvez ajouter des centres et modifier ou supprimer uniquement les centres que vous avez créés. Les ajouts sont automatiquement placés « en attente » ; leur validation reste réservée au Back Office.</p>
  <section class="card narrow" style="max-width:100%;margin:24px 0">
   <h2><?= $edition ? 'Modifier un centre et son adresse' : 'Ajouter un centre et son adresse' ?></h2>
   <form method="post" data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $edition ? 'modifier' : 'ajouter' ?>">
    <?php if ($edition): ?><input type="hidden" name="id" value="<?= $val($edition,'id') ?>"><?php endif; ?>
    <h3>Informations du centre</h3>
    <label for="name">Nom du centre</label><input id="name" name="centre_name" type="text" minlength="5" maxlength="120" required value="<?= $val($edition ?? [],'centre_name', $edition['name'] ?? '') ?>">
    <label for="phone">Téléphone (ex. 71 234 567)</label><input id="phone" name="phone" type="tel" required pattern="[234579][0-9] [0-9]{3} [0-9]{3}" value="<?= $val($edition ?? [],'phone') ?>">
    <label for="email">E-mail (facultatif)</label><input id="email" name="email" type="email" maxlength="150" value="<?= $val($edition ?? [],'email') ?>">
    <label for="capacity">Capacité quotidienne</label><input id="capacity" name="capacity" type="number" min="1" max="500" required value="<?= $val($edition ?? [],'capacity','20') ?>">
    <label for="opening_time">Heure d'ouverture</label><input id="opening_time" name="opening_time" type="time" required value="<?= $val($edition ?? [],'opening_time','08:00') ?>">
    <label for="closing_time">Heure de fermeture (au moins 2 h après)</label><input id="closing_time" name="closing_time" type="time" required value="<?= $val($edition ?? [],'closing_time','16:00') ?>">
    <label for="latitude">Latitude du centre (remplie automatiquement)</label><input id="latitude" name="centre_latitude" type="text" inputmode="decimal" value="<?= $val($edition ?? [],'centre_latitude', $edition['latitude'] ?? '') ?>" placeholder="Calcul automatique après l'adresse et la ville">
    <label for="longitude">Longitude du centre (remplie automatiquement)</label><input id="longitude" name="centre_longitude" type="text" inputmode="decimal" value="<?= $val($edition ?? [],'centre_longitude', $edition['longitude'] ?? '') ?>" placeholder="Calcul automatique après l'adresse et la ville">
    <h3>Adresse liée (une adresse par centre)</h3>
    <label for="address_name">Adresse physique</label><input id="address_name" name="adresse_name" type="text" minlength="5" maxlength="80" required value="<?= $val($adresseEdition ?? [],'adresse_name', $adresseEdition['name'] ?? '') ?>">
    <label for="code">Code postal</label><input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" required value="<?= $val($adresseEdition ?? [],'code') ?>">
    <label for="region">Région</label><select id="region" name="region" required>
      <option value="">Choisir une région</option>
      <?php foreach (labels()['region'] as $k=>$v): ?><option value="<?= e($k) ?>" <?= (($adresseEdition['region'] ?? '') === $k) ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
    </select>
    <label for="ville_id">Ville</label><select id="ville_id" name="ville_id" required><option value="">Choisir une ville</option>
      <?php foreach ($villes as $ville): ?><option value="<?= (int)$ville['id'] ?>" <?= ((string)($adresseEdition['ville_id'] ?? '') === (string)$ville['id']) ? 'selected' : '' ?>><?= e($ville['name']) ?></option><?php endforeach; ?>
    </select>
    <label for="latitude_adresse">Latitude de l'adresse (facultatif)</label><input id="latitude_adresse" name="adresse_latitude" type="text" inputmode="decimal" value="<?= $val($adresseEdition ?? [],'adresse_latitude', $adresseEdition['latitude'] ?? '') ?>">
    <label for="longitude_adresse">Longitude de l'adresse (facultatif)</label><input id="longitude_adresse" name="adresse_longitude" type="text" inputmode="decimal" value="<?= $val($adresseEdition ?? [],'adresse_longitude', $adresseEdition['longitude'] ?? '') ?>">
    <button class="btn btn-primary btn-block" type="submit"><?= $edition ? 'Enregistrer les modifications' : 'Ajouter le centre' ?></button>
    <?php if ($edition): ?><p><a href="<?= e(front('gestion_centres.php')) ?>">Annuler la modification</a></p><?php endif; ?>
   </form>
  </section>
  <h2>Mes centres</h2>
  <p class="muted">Après l'ajout, le centre apparaît ici avec ses boutons Modifier et Supprimer. Chaque ligne est limitée à votre compte connecté.</p>
  <div style="overflow-x:auto"><table><thead><tr><th>Centre</th><th>Adresse</th><th>Ville</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($centres as $c): ?>
   <tr><td><?= e($c['name']) ?></td><td><?= e($c['adresse']) ?></td><td><?= e($c['ville'] ?? '—') ?></td><td><?= e(labels()['centre'][$c['status']] ?? $c['status']) ?></td>
    <td class="centre-actions">
     <a class="btn btn-action-edit" href="<?= e(front('gestion_centres.php?modifier='.(int)$c['id'])) ?>">Modifier</a>
     <form method="post" class="centre-delete-form" onsubmit="return confirm('Supprimer ce centre et son adresse liée ?')"><?= csrf_field() ?><input type="hidden" name="action" value="supprimer"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn btn-action-delete" type="submit">Supprimer</button></form>
    </td></tr>
  <?php endforeach; ?>
  <?php if (!$centres): ?><tr><td colspan="5">Aucun centre.</td></tr><?php endif; ?>
  </tbody></table></div>
 </section>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; require_once __DIR__ . '/partials/scripts.php'; ?>
