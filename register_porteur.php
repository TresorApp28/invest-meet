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
        <h2>Inscription Porteur de Projet</h2>
        <p class="auth-subtitle">Rejoignez Invest Meet et présentez votre projet innovant</p>
        
        <form action="../../actions/auth/register_porteur_action.php" method="POST" class="form">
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

            <!-- Informations professionnelles -->
            <fieldset>
                <legend>Informations Professionnelles</legend>
                
                <div class="form-group">
                    <label for="entreprise">Nom de l'entreprise</label>
                    <input type="text" id="entreprise" name="entreprise">
                </div>
                
                <div class="form-group">
                    <label for="secteur_activite">Secteur d'activité</label>
                    <select id="secteur_activite" name="secteur_activite">
                        <option value="">Sélectionnez un secteur</option>
                        <option value="technologie">Technologie</option>
                        <option value="sante">Santé</option>
                        <option value="energie">Énergie</option>
                        <option value="education">Éducation</option>
                        <option value="commerce">Commerce</option>
                        <option value="immobilier">Immobilier</option>
                        <option value="agriculture">Agriculture</option>
                        <option value="autre">Autre</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="experience">Expérience et parcours</label>
                    <textarea id="experience" name="experience" rows="4" placeholder="Décrivez votre parcours, vos compétences..."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="stade_projet">Stade actuel du projet</label>
                    <select id="stade_projet" name="stade_projet">
                        <option value="idee">Idée / Concept</option>
                        <option value="prototype">Prototype</option>
                        <option value="developpement">En développement</option>
                        <option value="operationnel">Opérationnel</option>
                    </select>
                </div>
            </fieldset>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-full">Créer mon compte</button>
            </div>
            
            <p class="auth-link">
                Déjà inscrit ? <a href="login.php">Connectez-vous ici</a>
            </p>
            
            <p class="auth-link">
                Vous êtes investisseur ? <a href="register_investisseur.php">Inscrivez-vous en tant qu'investisseur</a>
            </p>
        </form>
    </div>
</div>
<div class="footer-bottom">
            <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
</div>