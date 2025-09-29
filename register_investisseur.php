<?php
include '../../includes/auth_check.php';
redirectIfLoggedIn();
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
        <h2>Inscription Investisseur</h2>
        <p class="auth-subtitle">Rejoignez Invest Meet et découvrez des projets innovants</p>
        
        <form action="../../actions/auth/register_investisseur_action.php" method="POST" class="form">
            <!-- Informations personnelles -->
            <fieldset>
                <legend>Informations Personnelles</legend>
                
                <div class="form-group">
                    <label for="prenom">Prénom *</label>
                    <input type="text" id="prenom" name="prenom" required>
                </div>
                
                <div class="form-group">
                    <label for="nom">Nom *</label>
                    <input type="text" id="nom" name="nom" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="telephone">Téléphone</label>
                    <input type="tel" id="telephone" name="telephone">
                </div>
                
                <div class="form-group">
                    <label for="password">Mot de passe *</label>
                    <input type="password" id="password" name="password" required minlength="6">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirmer le mot de passe *</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
            </fieldset>

            <!-- Informations investissement -->
            <fieldset>
                <legend>Profil Investisseur</legend>
                
                <div class="form-group">
                    <label for="type_investisseur">Type d'investisseur *</label>
                    <select id="type_investisseur" name="type_investisseur" required>
                        <option value="">Sélectionnez un type</option>
                        <option value="particulier">Particulier</option>
                        <option value="business_angel">Business Angel</option>
                        <option value="fond_venture">Fonds de Venture Capital</option>
                        <option value="entreprise">Entreprise</option>
                        <option value="institutionnel">Institutionnel</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="montant_min">Montant minimum d'investissement (€)</label>
                    <input type="number" id="montant_min" name="montant_min" min="0" step="1000">
                </div>
                
                <div class="form-group">
                    <label for="montant_max">Montant maximum d'investissement (€)</label>
                    <input type="number" id="montant_max" name="montant_max" min="0" step="1000">
                </div>
                
                <div class="form-group">
                    <label>Secteurs d'intérêt</label>
                    <div class="checkbox-group">
                        <label><input type="checkbox" name="secteurs[]" value="technologie"> Technologie</label>
                        <label><input type="checkbox" name="secteurs[]" value="sante"> Santé</label>
                        <label><input type="checkbox" name="secteurs[]" value="energie"> Énergie</label>
                        <label><input type="checkbox" name="secteurs[]" value="education"> Éducation</label>
                        <label><input type="checkbox" name="secteurs[]" value="commerce"> Commerce</label>
                        <label><input type="checkbox" name="secteurs[]" value="immobilier"> Immobilier</label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="experience">Expérience en investissement</label>
                    <textarea id="experience" name="experience" rows="4" placeholder="Décrivez votre expérience en investissement..."></textarea>
                </div>
            </fieldset>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-full">Créer mon compte investisseur</button>
            </div>
            
            <p class="auth-link">
                Déjà inscrit ? <a href="login.php">Connectez-vous ici</a>
            </p>
            
            <p class="auth-link">
                Vous êtes porteur de projet ? <a href="register_porteur.php">Inscrivez-vous en tant que porteur</a>
            </p>
        </form>
    </div>
</div>
<div class="footer-bottom">
            <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
        </div>
    </footer>