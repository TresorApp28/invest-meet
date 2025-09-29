<?php
// Fonctions utilitaires pour Invest Meet

/**
 * Rediriger vers une page
 */
function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit;
}

/**
 * Afficher un message flash
 */
function setFlash($message, $type = 'success') {
    $_SESSION['flash'] = [
        'message' => $message,
        'type' => $type
    ];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Sécuriser les données
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Générer un slug
 */
function generateSlug($string) {
    $slug = preg_replace('/[^a-z0-9-]/', '-', strtolower($string));
    $slug = preg_replace('/-+/', '-', $slug);
    return trim($slug, '-');
}

/**
 * Vérifier si l'utilisateur est connecté
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Vérifier le type d'utilisateur
 */
function getUserType() {
    return $_SESSION['user_type'] ?? null;
}

/**
 * Formater l'argent
 */
function formatMoney($amount) {
    return number_format($amount, 2, ',', ' ') . ' €';
}

/**
 * Logger les erreurs
 */
function logError($message) {
    error_log(date('Y-m-d H:i:s') . " - " . $message . "\n", 3, ROOT_PATH . '/logs/error.log');
}

/**
 * Récupérer les données du formulaire après une erreur
 */
function getFormData($field, $default = '') {
    if (isset($_SESSION['form_data'][$field])) {
        $value = $_SESSION['form_data'][$field];
        unset($_SESSION['form_data'][$field]);
        return htmlspecialchars($value);
    }
    return $default;
}

/**
 * Afficher les erreurs de formulaire
 */
function displayFormErrors() {
    if (isset($_SESSION['form_errors']) && !empty($_SESSION['form_errors'])) {
        echo '<div class="alert alert-error">';
        echo '<h4>Erreurs :</h4>';
        echo '<ul>';
        foreach ($_SESSION['form_errors'] as $error) {
            echo '<li>' . htmlspecialchars($error) . '</li>';
        }
        echo '</ul>';
        echo '</div>';
        unset($_SESSION['form_errors']);
    }
}

// Fonction pour formater la date
function formatDate($date, $format = 'd/m/Y') {
    if (empty($date)) return '';
    return date($format, strtotime($date));
}

// Fonction pour obtenir le libellé du statut
function getStatusLabel($status) {
    $statuses = [
        'brouillon' => 'Brouillon',
        'en_attente' => 'En attente',
        'publié' => 'Publié',
        'finance' => 'Financé',
        'termine' => 'Terminé',
        'rejete' => 'Rejeté'
    ];
    return $statuses[$status] ?? $status;
}

// Fonction pour obtenir le libellé du stade
function getStadeLabel($stade) {
    $stades = [
        'idee' => 'Idée / Concept',
        'prototype' => 'Prototype',
        'developpement' => 'En développement',
        'marche' => 'Sur le marché',
        'expansion' => 'En expansion'
    ];
    return $stades[$stade] ?? $stade;
}
?>

