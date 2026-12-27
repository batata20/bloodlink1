<?php
require_once __DIR__ . '/../includes/init.php';
if (isPost() && AuthC::validCsrf($_POST['csrf_token'] ?? null)) FrontAuthC::deconnecter();
redirect('frontoffice/connexion.php');
