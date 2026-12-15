<?php
/** Authentification par session (équivalent Flask-Login). */

function current_user(): ?Utilisateur
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            try {
                $user = Utilisateur::find((int) $_SESSION['user_id']);
            } catch (Throwable $e) {
                $user = null;
            }
        }
    }
    return $user;
}

function login_user(Utilisateur $u): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $u->id_utilisateur;
    // « Se souvenir » : session conservée 30 jours (remember=True côté Python)
    $params = session_get_cookie_params();
    setcookie(session_name(), session_id(), [
        'expires' => time() + 30 * 86400,
        'path' => $params['path'],
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function logout_user(): void
{
    unset($_SESSION['user_id']);
    session_regenerate_id(true);
}

function login_required(): void
{
    if (!current_user()) {
        flash('Veuillez vous connecter pour accéder à cette page.', 'warning');
        redirect(url('login', ['next' => $_SERVER['REQUEST_URI'] ?? null]));
    }
}

/** Nom de l'utilisateur connecté (pour le journal). */
function nom_utilisateur(): ?string
{
    $u = current_user();
    return $u ? $u->nom_utilisateur : null;
}
