<?php
// Vérifier si la session est démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Vérifie si l'utilisateur est connecté
 * Redirige vers la page de connexion si non connecté
 */
function requireAuth() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        setFlash('Vous devez être connecté pour accéder à cette page', 'error');
        header('Location: ../pages/auth/login.php');
        exit;
    }
}

/**
 * Vérifie si l'utilisateur est connecté (sans redirection)
 * @return bool
 */
function isAuthenticated() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']);
}

/**
 * Vérifie le type d'utilisateur
 * @param string $type Le type à vérifier ('porteur', 'investisseur', 'admin')
 * @return bool
 */
function checkUserType($type) {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === $type;
}

/**
 * Vérifie le type d'utilisateur et redirige si incorrect
 * @param string $type Le type requis
 * @param string $redirect_url URL de redirection si mauvais type
 */
function requireUserType($type, $redirect_url = '../pages/index.php') {
    requireAuth(); // Vérifie d'abord la connexion
    
    if ($_SESSION['user_type'] !== $type) {
        setFlash('Vous n\'avez pas les permissions pour accéder à cette page', 'error');
        header('Location: ' . $redirect_url);
        exit;
    }
}

/**
 * Vérifie si l'utilisateur est admin
 * @return bool
 */
function isAdmin() {
    return checkUserType('admin');
}

/**
 * Vérifie si l'utilisateur est porteur de projet
 * @return bool
 */
function isPorteur() {
    return checkUserType('porteur');
}

/**
 * Vérifie si l'utilisateur est investisseur
 * @return bool
 */
function isInvestisseur() {
    return checkUserType('investisseur');
}

/**
 * Redirige les utilisateurs déjà connectés
 * @param string $redirect_url URL de redirection
 */
function redirectIfLoggedIn($redirect_url = '../pages/index.php') {
    if (isAuthenticated()) {
        // Rediriger vers le dashboard approprié
        switch ($_SESSION['user_type']) {
            case 'porteur':
                $redirect_url = '../pages/porteur/dashboard.php';
                break;
            case 'investisseur':
                $redirect_url = '../pages/investisseur/dashboard.php';
                break;
            case 'admin':
                $redirect_url = '../pages/admin/dashboard.php';
                break;
        }
        header('Location: ' . $redirect_url);
        exit;
    }
}

/**
 * Récupère les informations de l'utilisateur connecté
 * @return array|null
 */
function getCurrentUser() {
    if (!isAuthenticated()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'type' => $_SESSION['user_type'],
        'email' => $_SESSION['user_email'] ?? '',
        'nom' => $_SESSION['user_nom'] ?? '',
        'prenom' => $_SESSION['user_prenom'] ?? ''
    ];
}

/**
 * Vérifie si l'utilisateur peut accéder à une ressource
 * @param int $resource_user_id ID du propriétaire de la ressource
 * @return bool
 */
function canAccessResource($resource_user_id) {
    if (!isAuthenticated()) {
        return false;
    }
    
    // Les admins peuvent tout voir
    if (isAdmin()) {
        return true;
    }
    
    // L'utilisateur peut voir ses propres ressources
    return $_SESSION['user_id'] == $resource_user_id;
}

/**
 * Logout de l'utilisateur
 */
function logout() {
    $_SESSION = array();
    
    // Supprimer le cookie de session
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

// Vérification de sécurité contre les attaques de fixation de session
if (isAuthenticated()) {
    // Régénérer l'ID de session périodiquement
    if (!isset($_SESSION['last_regeneration'])) {
        $_SESSION['last_regeneration'] = time();
    } elseif (time() - $_SESSION['last_regeneration'] > 1800) { // 30 minutes
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }
    
    // Vérifier l'IP et le User-Agent pour détecter le vol de session
    $current_ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $current_ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    if (!isset($_SESSION['login_ip'])) {
        $_SESSION['login_ip'] = $current_ip;
        $_SESSION['login_ua'] = $current_ua;
    } else {
        if ($_SESSION['login_ip'] !== $current_ip || $_SESSION['login_ua'] !== $current_ua) {
            // Suspicion de vol de session
            error_log("Suspected session hijacking for user: " . $_SESSION['user_id']);
            logout();
            header('Location: ../pages/auth/login.php?error=session_security');
            exit;
        }
    }
}
?>