<?php
// Configuration de l'application Invest Meet
define('APP_NAME', 'Invest Meet');
define('APP_VERSION', '1.0.0');
define('APP_DESCRIPTION', 'Plateforme de mise en relation investisseurs et porteurs de projets');

// URLs de base
define('BASE_URL', 'http://localhost/invest-meet');
define('UPLOADS_URL', BASE_URL . '/uploads');

// Chemins physiques
define('ROOT_PATH', dirname(dirname(__FILE__)));
define('UPLOADS_PATH', ROOT_PATH . '/uploads');

// Paramètres d'upload
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);
define('ALLOWED_DOC_TYPES', ['pdf', 'doc', 'docx', 'txt']);

// Paramètres de sécurité
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutes

// Inclusion de la base de données
require_once 'database.php';
?>