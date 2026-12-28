<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/ReclamationC.php';
require_once __DIR__ . '/../../../Services/ReponseAssistant.php';

header('Content-Type: application/json; charset=utf-8');

$repondreErreur = static function (int $code, string $message): void {
    http_response_code($code);
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
};

if (!AuthC::isAuthenticated()) {
    $repondreErreur(401, 'Connectez-vous pour continuer.');
}
AuthC::requireRole('admin');
if (!isPost()) {
    header('Allow: POST');
    $repondreErreur(405, 'Méthode non autorisée.');
}
if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    $repondreErreur(403, 'Jeton de sécurité invalide. Rechargez la page.');
}

$reclamationId = filter_var($_POST['reclamation_id'] ?? null, FILTER_VALIDATE_INT);
if (!$reclamationId || $reclamationId < 1) {
    $repondreErreur(422, 'Réclamation invalide.');
}
$reclamation = (new ReclamationC())->getReclamation($reclamationId);
if (!$reclamation) {
    $repondreErreur(404, 'Réclamation introuvable.');
}
if ($reclamation['status'] === 'closed') {
    $repondreErreur(409, 'Une réclamation clôturée ne peut pas recevoir de réponse.');
}

try {
    $proposition = ReponseAssistant::generer(
        (string) $reclamation['subject'],
        (string) $reclamation['description']
    );
    echo json_encode($proposition, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (RuntimeException $e) {
    error_log('Génération de réponse BloodLink : ' . $e->getMessage());
    $repondreErreur(503, $e->getMessage());
}
