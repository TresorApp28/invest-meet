<?php
include '../../includes/auth_check.php';
redirectIfLoggedIn();
?>
<?php
// Vérifier si la session est démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invest Meet - Plateforme de mise en relation</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <header class="login-header">
        <div class="logo-container">
            <img src="../../assets/images/logos/meet.jpg" alt="Invest Meet" class="logo-img">
            <h1 class="logo-text">INVEST MEET</h1>
        </div>
    </header>
<div class="auth-container">
    <div class="auth-form">
        <h2>Connexion à Invest Meet</h2>
        <p class="auth-subtitle">Accédez à votre espace personnel</p>
        
        <!-- Messages Flash -->
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <?php
                $errors = [
                    'invalid' => 'Email ou mot de passe incorrect',
                    'inactive' => 'Compte désactivé',
                    'session_security' => 'Problème de sécurité, veuillez vous reconnecter'
                ];
                echo $errors[$_GET['error']] ?? 'Une erreur est survenue';
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <?php
                $success = [
                    'registered' => 'Compte créé avec succès ! Connectez-vous',
                    'logout' => 'Déconnexion réussie'
                ];
                echo $success[$_GET['success']] ?? 'Opération réussie';
                ?>
            </div>
        <?php endif; ?>
        
        <form action="../../actions/auth/login_action.php" method="POST" class="form">
            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" required value="<?php echo $_GET['email'] ?? ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="password">Mot de passe *</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div class="form-options">
                <label class="checkbox-label">
                    <input type="checkbox" name="remember"> Se souvenir de moi
                </label>
                <a href="#" class="forgot-password">Mot de passe oublié ?</a>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-full">Se connecter</button>
            </div>
        </form>
        
        <div class="auth-divider">
            <span>ou</span>
        </div>
        
        <div class="auth-links">
            <p>Nouveau sur Invest Meet ?</p>
            <div class="auth-buttons">
                <a href="register_porteur.php" class="btn btn-outline">Porteur de projet</a>
                <a href="register_investisseur.php" class="btn btn-outline">Investisseur</a>
            </div>
        </div>
    </div>
</div>
 <div class="footer-bottom">
            <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
        </div>