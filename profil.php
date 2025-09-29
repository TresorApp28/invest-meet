<?php
require_once '../../includes/auth_check.php';
requireUserType('investisseur', '../../pages/index.php');

include '../../config/database.php';

$investisseur_id = $_SESSION['investisseur_id'];
$user_id = $_SESSION['user_id'];

// Récupérer les informations de l'investisseur
$query = "SELECT u.*, i.* 
          FROM users u 
          JOIN investisseurs i ON u.id = i.user_id 
          WHERE u.id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$investisseur = $stmt->fetch(PDO::FETCH_ASSOC);

// Décoder les secteurs d'intérêt
$secteurs_interet = [];
if (!empty($investisseur['secteurs_interet'])) {
    $secteurs_interet = json_decode($investisseur['secteurs_interet'], true);
}

// Statistiques
$query_stats = "SELECT COUNT(*) as total_favoris,
                       COUNT(DISTINCT cp.projet_id) as projets_contactes,
                       COUNT(DISTINCT f.projet_id) as total_projets_vus
                FROM favoris f 
                LEFT JOIN contacts_projets cp ON f.investisseur_id = cp.investisseur_id
                LEFT JOIN vues_projets vp ON f.investisseur_id = vp.investisseur_id
                WHERE f.investisseur_id = :investisseur_id";
$stmt_stats = $db->prepare($query_stats);
$stmt_stats->bindParam(':investisseur_id', $investisseur_id);
$stmt_stats->execute();
$stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);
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


<div class="dashboard-container">
    <?php include '../../includes/investisseur_sidebar.php'; ?>
    
    <main class="dashboard-main">
        <div class="dashboard-header">
            <h1>👤 Mon profil investisseur</h1>
            <p>Complétez votre profil pour mieux correspondre aux projets</p>
        </div>

        <?php
        // Afficher les erreurs de formulaire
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

        // Afficher le message de succès
        if (isset($_SESSION['flash_message'])) {
            echo '<div class="alert alert-success">';
            echo htmlspecialchars($_SESSION['flash_message']);
            echo '</div>';
            unset($_SESSION['flash_message']);
        }
        ?>

        <div class="profile-container">
            <!-- Informations personnelles -->
            <div class="profile-section">
                <h2>Informations personnelles</h2>
                <form action="../../actions/investisseur/update_profile_action.php" method="POST" class="profile-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="prenom">Prénom *</label>
                            <input type="text" id="prenom" name="prenom" required 
                                   value="<?php echo htmlspecialchars($investisseur['prenom']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="nom">Nom *</label>
                            <input type="text" id="nom" name="nom" required 
                                   value="<?php echo htmlspecialchars($investisseur['nom']); ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" required 
                                   value="<?php echo htmlspecialchars($investisseur['email']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="telephone">Téléphone</label>
                            <input type="tel" id="telephone" name="telephone" 
                                   value="<?php echo htmlspecialchars($investisseur['telephone']); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="bio">Biographie</label>
                        <textarea id="bio" name="bio" rows="4" 
                                  placeholder="Présentez-vous brièvement..."><?php echo htmlspecialchars($investisseur['bio']); ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="site_web">Site web</label>
                            <input type="url" id="site_web" name="site_web" 
                                   value="<?php echo htmlspecialchars($investisseur['site_web']); ?>"
                                   placeholder="https://...">
                        </div>
                        <div class="form-group">
                            <label for="linkedin">LinkedIn</label>
                            <input type="url" id="linkedin" name="linkedin" 
                                   value="<?php echo htmlspecialchars($investisseur['linkedin']); ?>"
                                   placeholder="https://linkedin.com/in/...">
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">💾 Enregistrer les modifications</button>
                    </div>
                </form>
            </div>

            <!-- Profil d'investisseur -->
            <div class="profile-section">
                <h2>Profil d'investisseur</h2>
                <form action="../../actions/investisseur/update_profile_investisseur_action.php" method="POST" class="profile-form">
                    <div class="form-group">
                        <label for="type_investisseur">Type d'investisseur *</label>
                        <select id="type_investisseur" name="type_investisseur" required>
                            <option value="">Sélectionnez un type</option>
                            <option value="particulier" <?php echo ($investisseur['type_investisseur'] == 'particulier') ? 'selected' : ''; ?>>Particulier</option>
                            <option value="business_angel" <?php echo ($investisseur['type_investisseur'] == 'business_angel') ? 'selected' : ''; ?>>Business Angel</option>
                            <option value="fond_venture" <?php echo ($investisseur['type_investisseur'] == 'fond_venture') ? 'selected' : ''; ?>>Fonds de Venture Capital</option>
                            <option value="entreprise" <?php echo ($investisseur['type_investisseur'] == 'entreprise') ? 'selected' : ''; ?>>Entreprise</option>
                            <option value="institutionnel" <?php echo ($investisseur['type_investisseur'] == 'institutionnel') ? 'selected' : ''; ?>>Institutionnel</option>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="montant_min_investissement">Montant minimum (€)</label>
                            <input type="number" id="montant_min_investissement" name="montant_min_investissement" 
                                   value="<?php echo htmlspecialchars($investisseur['montant_min_investissement']); ?>"
                                   min="0" step="1000" placeholder="Ex: 10000">
                        </div>
                        <div class="form-group">
                            <label for="montant_max_investissement">Montant maximum (€)</label>
                            <input type="number" id="montant_max_investissement" name="montant_max_investissement" 
                                   value="<?php echo htmlspecialchars($investisseur['montant_max_investissement']); ?>"
                                   min="0" step="1000" placeholder="Ex: 100000">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Secteurs d'intérêt</label>
                        <div class="checkbox-grid">
                            <label class="checkbox-label">
                                <input type="checkbox" name="secteurs[]" value="technologie" <?php echo in_array('technologie', $secteurs_interet) ? 'checked' : ''; ?>> Technologie
                            </label>
                            <label class="checkbox-label">
                                <input type="checkbox" name="secteurs[]" value="sante" <?php echo in_array('sante', $secteurs_interet) ? 'checked' : ''; ?>> Santé
                            </label>
                            <label class="checkbox-label">
                                <input type="checkbox" name="secteurs[]" value="energie" <?php echo in_array('energie', $secteurs_interet) ? 'checked' : ''; ?>> Énergie
                            </label>
                            <label class="checkbox-label">
                                <input type="checkbox" name="secteurs[]" value="education" <?php echo in_array('education', $secteurs_interet) ? 'checked' : ''; ?>> Éducation
                            </label>
                            <label class="checkbox-label">
                                <input type="checkbox" name="secteurs[]" value="commerce" <?php echo in_array('commerce', $secteurs_interet) ? 'checked' : ''; ?>> Commerce
                            </label>
                            <label class="checkbox-label">
                                <input type="checkbox" name="secteurs[]" value="immobilier" <?php echo in_array('immobilier', $secteurs_interet) ? 'checked' : ''; ?>> Immobilier
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="experience_investissement">Expérience en investissement</label>
                        <textarea id="experience_investissement" name="experience_investissement" rows="5" 
                                  placeholder="Décrivez votre expérience en investissement, vos précédents investissements..."><?php echo htmlspecialchars($investisseur['experience_investissement']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="portfolio">Portfolio</label>
                        <textarea id="portfolio" name="portfolio" rows="3" 
                                  placeholder="Décrivez votre portfolio d'investissement actuel..."><?php echo htmlspecialchars($investisseur['portfolio']); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">💼 Mettre à jour le profil investisseur</button>
                    </div>
                </form>
            </div>

            <!-- Statistiques -->
            <div class="profile-section">
                <h2>Mes statistiques</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">⭐</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['total_favoris']; ?></h3>
                            <p>Projets favoris</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">🤝</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['projets_contactes']; ?></h3>
                            <p>Projets contactés</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">👁️</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['total_projets_vus']; ?></h3>
                            <p>Projets vus</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sécurité -->
            <div class="profile-section">
                <h2>Sécurité</h2>
                <div class="security-actions">
                    <a href="change_password.php" class="btn btn-outline">🔒 Changer le mot de passe</a>
                    <a href="../../actions/auth/logout.php" class="btn btn-outline">🚪 Déconnexion</a>
                </div>
            </div>
        </div>
    </main>
</div>

<div class="footer-bottom">
            <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
        </div>