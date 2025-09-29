<?php
// Vérification spécifique pour les administrateurs

/**
 * Vérifie si l'utilisateur est admin et redirige si non
 */
function requireAdmin() {
    requireAuth(); // Vérifie d'abord la connexion
    
    if (!isAdmin()) {
        setFlash('Accès réservé aux administrateurs', 'error');
        header('Location: ../pages/index.php');
        exit;
    }
}

/**
 * Vérifie les permissions admin spécifiques
 * @param string $permission Permission requise
 * @return bool
 */
function hasAdminPermission($permission) {
    if (!isAdmin()) {
        return false;
    }
    
    // Récupérer les permissions depuis la session ou la BDD
    $admin_permissions = $_SESSION['admin_permissions'] ?? [];
    
    // Si superadmin, a toutes les permissions
    if (in_array('all', $admin_permissions) || $_SESSION['admin_level'] === 'superadmin') {
        return true;
    }
    
    return in_array($permission, $admin_permissions);
}

/**
 * Vérifie une permission admin et redirige si non accordée
 * @param string $permission Permission requise
 */
function requireAdminPermission($permission) {
    requireAdmin(); // Vérifie d'abord le statut admin
    
    if (!hasAdminPermission($permission)) {
        setFlash('Vous n\'avez pas la permission nécessaire pour cette action', 'error');
        header('Location: ../pages/admin/dashboard.php');
        exit;
    }
}
?>