<?php
require_once __DIR__ . '/../config/config.php';

/** Authentification des utilisateurs du Front Office (distincte du compte administrateur). */
class FrontAuthC
{
    public static function utilisateur(): ?array
    {
        if (empty($_SESSION['front_user_id'])) return null;
        try {
            $q = config::getConnexion()->prepare(
                'SELECT id, username, email, role, is_active FROM users WHERE id = :id LIMIT 1'
            );
            $q->execute(['id' => (int) $_SESSION['front_user_id']]);
            $u = $q->fetch();
            if (!$u || (int) $u['is_active'] !== 1) {
                self::deconnecter();
                return null;
            }
            return $u;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    public static function estConnecte(): bool { return self::utilisateur() !== null; }

    public function connecter(string $email, string $motDePasse): bool
    {
        if (strlen($email) > 150 || strlen($motDePasse) > 72) return false;
        try {
            $q = config::getConnexion()->prepare(
                'SELECT id, password, is_active FROM users WHERE email = :email LIMIT 1'
            );
            $q->execute(['email' => strtolower(trim($email))]);
            $u = $q->fetch();
            if (!$u || (int) $u['is_active'] !== 1 || !password_verify($motDePasse, $u['password'])) {
                usleep(250000);
                return false;
            }
            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);
            $_SESSION['front_user_id'] = (int) $u['id'];
            $_SESSION['front_login_at'] = time();
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public static function exigerConnexion(): void
    {
        if (!self::estConnecte()) redirect('frontoffice/connexion.php');
    }

    public static function deconnecter(): void
    {
        unset($_SESSION['front_user_id'], $_SESSION['front_login_at']);
        session_regenerate_id(true);
    }
}
