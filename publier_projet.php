<?php
require_once '../../includes/auth_check.php';
requireUserType('porteur', '../../pages/index.php');

// Démarrer la session avant toute chose
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../../config/database.php';

// Fonction pour récupérer les données du formulaire en cas d'erreur
function getFormData($field) {
    if (isset($_SESSION['form_data'][$field])) {
        return htmlspecialchars($_SESSION['form_data'][$field]);
    }
    return '';
}

// Récupérer les catégories
$categories = [];
try {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT * FROM categories ORDER BY nom";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Erreur catégories: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publier un Projet - Invest Meet</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .project-form fieldset {
            border: 1px solid #ddd;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
        }
        .project-form legend {
            font-weight: bold;
            padding: 0 10px;
            color: #2c3e50;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-row {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        .form-row .form-group {
            flex: 1;
            min-width: 200px;
        }
        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 30px;
        }
        #char-count {
            color: #666;
            font-size: 0.9em;
        }
        .char-warning {
            color: #e74c3c;
        }
    </style>
</head>
<body>
    <header class="login-header">
        <div class="logo-container">
            <img src="../../assets/images/logos/meet.jpg" alt="Invest Meet" class="logo-img">
            <h1 class="logo-text">INVEST MEET</h1>
        </div>
    </header>

<div class="dashboard-container">
    <?php include '../../includes/porteur_sidebar.php'; ?>
    
    <main class="dashboard-main">
        <div class="dashboard-header">
            <h1>Publier un nouveau projet</h1>
            <p>Présentez votre projet aux investisseurs</p>
        </div>

        <?php
        // Afficher les messages de succès
        if (isset($_SESSION['flash_message'])) {
            echo '<div class="alert alert-' . ($_SESSION['flash_type'] ?? 'success') . '">';
            echo htmlspecialchars($_SESSION['flash_message']);
            echo '</div>';
            unset($_SESSION['flash_message']);
            unset($_SESSION['flash_type']);
        }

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
        ?>

        <form action="../../actions/projets/publier_projet_action.php" method="POST" class="project-form" enctype="multipart/form-data">
            <!-- Informations de base -->
            <fieldset>
                <legend>Informations du projet</legend>
                
                <div class="form-group">
                    <label for="titre">Titre du projet *</label>
                    <input type="text" id="titre" name="titre" required 
                           value="<?php echo getFormData('titre'); ?>"
                           placeholder="Nom de votre projet (ex: Application de livraison innovante)">
                    <small>Donnez un titre accrocheur à votre projet</small>
                </div>
                
                <div class="form-group">
                    <label for="description_courte">Description courte *</label>
                    <textarea id="description_courte" name="description_courte" required 
                              placeholder="Décrivez brièvement votre projet (max 300 caractères)"
                              maxlength="300" rows="3"><?php echo getFormData('description_courte'); ?></textarea>
                    <small id="char-count">0/300 caractères</small>
                </div>
                
                <div class="form-group">
                    <label for="description_longue">Description détaillée *</label>
                    <textarea id="description_longue" name="description_longue" required rows="6"
                              placeholder="Décrivez votre projet en détail : problème résolu, solution proposée, valeur ajoutée..."><?php echo getFormData('description_longue'); ?></textarea>
                    <small>Cette description sera visible par les investisseurs</small>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="categorie_id">Catégorie *</label>
                        <select id="categorie_id" name="categorie_id" required>
                            <option value="">Sélectionnez une catégorie</option>
                            <?php foreach ($categories as $categorie): ?>
                                <option value="<?php echo $categorie['id']; ?>" 
                                    <?php echo (getFormData('categorie_id') == $categorie['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($categorie['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="montant_recherche">Montant recherché (€) *</label>
                        <input type="number" id="montant_recherche" name="montant_recherche" required 
                               min="1000" step="1000"
                               value="<?php echo getFormData('montant_recherche'); ?>"
                               placeholder="Ex: 50000">
                        <small>Montant minimum : 1 000 €</small>
                    </div>
                </div>
            </fieldset>

            <!-- Détails du projet -->
            <fieldset>
                <legend>Détails supplémentaires</legend>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="ville">Ville *</label>
                        <input type="text" id="ville" name="ville" required
                               value="<?php echo getFormData('ville'); ?>"
                               placeholder="Ville du projet">
                    </div>
                    
                    <div class="form-group">
                        <label for="pays">Pays *</label>
                        <input type="text" id="pays" name="pays" required
                               value="<?php echo getFormData('pays'); ?>"
                               placeholder="Pays du projet" value="France">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="duree_projet_mois">Durée du projet (mois) *</label>
                        <input type="number" id="duree_projet_mois" name="duree_projet_mois" required
                               min="1" max="120"
                               value="<?php echo getFormData('duree_projet_mois') ?: '12'; ?>"
                               placeholder="Durée estimée">
                    </div>
                    
                    <div class="form-group">
                        <label for="stade_projet">Stade actuel du projet *</label>
                        <select id="stade_projet" name="stade_projet" required>
                            <option value="">Sélectionnez un stade</option>
                            <option value="idee" <?php echo (getFormData('stade_projet') == 'idee') ? 'selected' : ''; ?>>Idée / Concept</option>
                            <option value="prototype" <?php echo (getFormData('stade_projet') == 'prototype') ? 'selected' : ''; ?>>Prototype</option>
                            <option value="developpement" <?php echo (getFormData('stade_projet') == 'developpement') ? 'selected' : ''; ?>>En développement</option>
                            <option value="marche" <?php echo (getFormData('stade_projet') == 'marche') ? 'selected' : ''; ?>>Sur le marché</option>
                            <option value="expansion" <?php echo (getFormData('stade_projet') == 'expansion') ? 'selected' : ''; ?>>En expansion</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="business_plan">Business Plan *</label>
                    <textarea id="business_plan" name="business_plan" required rows="4"
                              placeholder="Décrivez votre business plan : modèle économique, prévisions financières, ROI attendu..."><?php echo getFormData('business_plan'); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="marche_cible">Marché cible *</label>
                    <textarea id="marche_cible" name="marche_cible" required rows="3"
                              placeholder="Décrivez votre marché cible : taille, croissance, clients potentiels..."><?php echo getFormData('marche_cible'); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="avantage_competitif">Avantage compétitif *</label>
                    <textarea id="avantage_competitif" name="avantage_competitif" required rows="3"
                              placeholder="Quel est votre avantage concurrentiel ? Qu'est-ce qui vous différencie ?"><?php echo getFormData('avantage_competitif'); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="equipe_description">Équipe *</label>
                    <textarea id="equipe_description" name="equipe_description" required rows="3"
                              placeholder="Présentez votre équipe : compétences, expériences, rôles..."><?php echo getFormData('equipe_description'); ?></textarea>
                </div>
            </fieldset>

            <!-- Images et documents -->
            <fieldset>
                <legend>Médias (Optionnel)</legend>
                
                <div class="form-group">
                    <label for="image_principale">Image principale</label>
                    <input type="file" id="image_principale" name="image_principale" 
                           accept="image/jpeg,image/png,image/gif">
                    <small>Format: JPG, PNG, GIF (max 5MB). Une image attractive augmente vos chances !</small>
                </div>
                
                <div class="form-group">
                    <label for="documents">Documents supplémentaires</label>
                    <input type="file" id="documents" name="documents[]" multiple
                           accept=".pdf,.doc,.docx,.txt,.ppt,.pptx">
                    <small>Formats: PDF, DOC, PPT (max 10MB par fichier). Business plan détaillé, présentation, etc.</small>
                </div>
            </fieldset>

            <div class="form-info">
                <p><strong>* Champs obligatoires</strong></p>
                <p>Assurez-vous que toutes les informations sont complètes et précises pour attirer les investisseurs.</p>
            </div>

            <div class="form-actions">
                <button type="submit" name="brouillon" value="1" class="btn btn-outline">
                    💾 Sauvegarder en brouillon
                </button>
                <button type="submit" name="publier" value="1" class="btn btn-primary">
                    🚀 Publier le projet
                </button>
            </div>
        </form>
    </main>
</div>

<script>
// Compteur de caractères pour la description courte
document.addEventListener('DOMContentLoaded', function() {
    const descCourte = document.getElementById('description_courte');
    const charCount = document.getElementById('char-count');
    
    function updateCharCount() {
        const count = descCourte.value.length;
        charCount.textContent = count + '/300 caractères';
        
        if (count > 280) {
            charCount.classList.add('char-warning');
        } else {
            charCount.classList.remove('char-warning');
        }
        
        if (count > 300) {
            descCourte.value = descCourte.value.substring(0, 300);
            charCount.textContent = '300/300 caractères';
        }
    }
    
    // Initialiser le compteur
    updateCharCount();
    
    // Écouter les changements
    descCourte.addEventListener('input', updateCharCount);
});

// Validation du formulaire
document.querySelector('.project-form').addEventListener('submit', function(e) {
    const montant = document.getElementById('montant_recherche').value;
    if (montant < 1000) {
        alert('Le montant recherché doit être d\'au moins 1 000 €');
        e.preventDefault();
        return false;
    }
    
    const titre = document.getElementById('titre').value.trim();
    if (titre.length < 5) {
        alert('Le titre doit contenir au moins 5 caractères');
        e.preventDefault();
        return false;
    }
});
</script>

<div class="footer-bottom">
    <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
</div>
</body>
</html>