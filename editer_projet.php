<?php
require_once '../../includes/auth_check.php';
requireUserType('porteur', '../../pages/index.php');

if (!isset($_GET['id'])) {
    header('Location: mes_projets.php');
    exit;
}

include '../../config/database.php';

$projet_id = $_GET['id'];
$porteur_id = $_SESSION['porteur_id'];

// Récupérer le projet à éditer
$query = "SELECT p.*, c.nom as categorie_nom 
          FROM projets p 
          LEFT JOIN categories c ON p.categorie_id = c.id 
          WHERE p.id = :projet_id AND p.porteur_id = :porteur_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':projet_id', $projet_id);
$stmt->bindParam(':porteur_id', $porteur_id);
$stmt->execute();

$projet = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$projet) {
    header('Location: mes_projets.php');
    exit;
}

// Récupérer les catégories
$query_categories = "SELECT * FROM categories ORDER BY nom";
$stmt_categories = $db->prepare($query_categories);
$stmt_categories->execute();
$categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);

// Décoder les documents existants
$documents_existants = [];
if (!empty($projet['documents'])) {
    $documents_existants = json_decode($projet['documents'], true);
}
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

<div class="dashboard-container">
    <?php include '../../includes/porteur_sidebar.php'; ?>
    
    <main class="dashboard-main">
        <div class="dashboard-header">
            <h1>✏️ Éditer le projet</h1>
            <p>Modifiez votre projet "<?php echo htmlspecialchars($projet['titre']); ?>"</p>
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

        <form action="../../actions/projets/editer_projet_action.php" method="POST" class="project-form" enctype="multipart/form-data">
            <input type="hidden" name="projet_id" value="<?php echo $projet['id']; ?>">
            
            <!-- Informations de base -->
            <fieldset>
                <legend>Informations du projet</legend>
                
                <div class="form-group">
                    <label for="titre">Titre du projet *</label>
                    <input type="text" id="titre" name="titre" required 
                           value="<?php echo htmlspecialchars($projet['titre']); ?>"
                           placeholder="Nom de votre projet">
                </div>
                
                <div class="form-group">
                    <label for="description_courte">Description courte *</label>
                    <textarea id="description_courte" name="description_courte" required 
                              placeholder="Décrivez brièvement votre projet (max 300 caractères)"
                              maxlength="300"><?php echo htmlspecialchars($projet['description_courte']); ?></textarea>
                    <small id="char-count"><?php echo strlen($projet['description_courte']); ?>/300 caractères</small>
                </div>
                
                <div class="form-group">
                    <label for="description_longue">Description détaillée *</label>
                    <textarea id="description_longue" name="description_longue" required rows="6"
                              placeholder="Décrivez votre projet en détail..."><?php echo htmlspecialchars($projet['description_longue']); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="categorie_id">Catégorie *</label>
                        <select id="categorie_id" name="categorie_id" required>
                            <option value="">Sélectionnez une catégorie</option>
                            <?php foreach ($categories as $categorie): ?>
                                <option value="<?php echo $categorie['id']; ?>" 
                                    <?php echo ($projet['categorie_id'] == $categorie['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($categorie['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="montant_recherche">Montant recherché (€) *</label>
                        <input type="number" id="montant_recherche" name="montant_recherche" required 
                               min="1000" step="1000"
                               value="<?php echo $projet['montant_recherche']; ?>"
                               placeholder="Ex: 50000">
                    </div>
                </div>
            </fieldset>

            <!-- Détails du projet -->
            <fieldset>
                <legend>Détails supplémentaires</legend>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="ville">Ville</label>
                        <input type="text" id="ville" name="ville" 
                               value="<?php echo htmlspecialchars($projet['ville'] ?? ''); ?>"
                               placeholder="Ville du projet">
                    </div>
                    
                    <div class="form-group">
                        <label for="pays">Pays</label>
                        <input type="text" id="pays" name="pays" 
                               value="<?php echo htmlspecialchars($projet['pays'] ?? ''); ?>"
                               placeholder="Pays du projet">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="duree_projet_mois">Durée du projet (mois)</label>
                        <input type="number" id="duree_projet_mois" name="duree_projet_mois" 
                               min="1" max="120"
                               value="<?php echo $projet['duree_projet_mois'] ?? ''; ?>"
                               placeholder="Durée estimée">
                    </div>
                    
                    <div class="form-group">
                        <label for="stade_projet">Stade actuel du projet</label>
                        <select id="stade_projet" name="stade_projet">
                            <option value="idee" <?php echo ($projet['stade_projet'] == 'idee') ? 'selected' : ''; ?>>Idée / Concept</option>
                            <option value="prototype" <?php echo ($projet['stade_projet'] == 'prototype') ? 'selected' : ''; ?>>Prototype</option>
                            <option value="developpement" <?php echo ($projet['stade_projet'] == 'developpement') ? 'selected' : ''; ?>>En développement</option>
                            <option value="marche" <?php echo ($projet['stade_projet'] == 'marche') ? 'selected' : ''; ?>>Sur le marché</option>
                            <option value="expansion" <?php echo ($projet['stade_projet'] == 'expansion') ? 'selected' : ''; ?>>En expansion</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="business_plan">Business Plan</label>
                    <textarea id="business_plan" name="business_plan" rows="4"
                              placeholder="Décrivez votre business plan..."><?php echo htmlspecialchars($projet['business_plan'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="marche_cible">Marché cible</label>
                    <textarea id="marche_cible" name="marche_cible" rows="3"
                              placeholder="Décrivez votre marché cible..."><?php echo htmlspecialchars($projet['marche_cible'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="avantage_competitif">Avantage compétitif</label>
                    <textarea id="avantage_competitif" name="avantage_competitif" rows="3"
                              placeholder="Quel est votre avantage concurrentiel ?"><?php echo htmlspecialchars($projet['avantage_competitif'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="equipe_description">Équipe</label>
                    <textarea id="equipe_description" name="equipe_description" rows="3"
                              placeholder="Présentez votre équipe..."><?php echo htmlspecialchars($projet['equipe_description'] ?? ''); ?></textarea>
                </div>
            </fieldset>

            <!-- Images et documents -->
            <fieldset>
                <legend>Médias</legend>
                
                <!-- Image principale actuelle -->
                <?php if ($projet['image_principale']): ?>
                <div class="form-group">
                    <label>Image principale actuelle</label>
                    <div class="current-image">
                        <img src="../../uploads/images/projects/<?php echo $projet['image_principale']; ?>" 
                             alt="Image actuelle" style="max-width: 200px; border-radius: 8px;">
                        <br>
                        <label class="checkbox-label">
                            <input type="checkbox" name="supprimer_image" value="1"> 
                            Supprimer cette image
                        </label>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="image_principale"><?php echo $projet['image_principale'] ? 'Changer l\'image' : 'Image principale'; ?></label>
                    <input type="file" id="image_principale" name="image_principale" 
                           accept="image/jpeg,image/png,image/gif">
                    <small>Format: JPG, PNG, GIF (max 5MB)</small>
                </div>
                
                <!-- Documents existants -->
                <?php if (!empty($documents_existants)): ?>
                <div class="form-group">
                    <label>Documents actuels</label>
                    <div class="current-documents">
                        <?php foreach ($documents_existants as $doc): ?>
                            <div class="document-item">
                                <span>📎 <?php echo htmlspecialchars($doc); ?></span>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="supprimer_documents[]" value="<?php echo htmlspecialchars($doc); ?>"> 
                                    Supprimer
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="documents">Ajouter des documents</label>
                    <input type="file" id="documents" name="documents[]" multiple
                           accept=".pdf,.doc,.docx,.txt">
                    <small>Formats: PDF, DOC, DOCX, TXT (max 10MB par fichier)</small>
                </div>
            </fieldset>

            <!-- Statut -->
            <fieldset>
                <legend>Statut du projet</legend>
                <div class="form-group">
                    <label for="statut">Statut actuel</label>
                    <div class="current-status">
                        <strong><?php echo getStatusLabel($projet['statut']); ?></strong>
                        
                        <?php if ($projet['statut'] === 'brouillon'): ?>
                            <div class="status-actions">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="publier" value="1"> 
                                    Publier le projet après modification
                                </label>
                                <small>Le projet sera soumis à validation par notre équipe</small>
                            </div>
                        <?php elseif ($projet['statut'] === 'en_attente'): ?>
                            <p class="text-info">⏳ En attente de validation par l'administrateur</p>
                        <?php elseif ($projet['statut'] === 'publié'): ?>
                            <p class="text-success">✅ Projet publié et visible par les investisseurs</p>
                        <?php endif; ?>
                    </div>
                </div>
            </fieldset>

            <div class="form-actions">
                <a href="mes_projets.php" class="btn btn-outline">← Annuler</a>
                <button type="submit" name="brouillon" value="1" class="btn btn-outline">
                    💾 Sauvegarder en brouillon
                </button>
                <button type="submit" name="sauvegarder" value="1" class="btn btn-primary">
                    ✅ Enregistrer les modifications
                </button>
            </div>
        </form>
    </main>
</div>

<script>
// Compteur de caractères pour la description courte
document.getElementById('description_courte').addEventListener('input', function() {
    const count = this.value.length;
    document.getElementById('char-count').textContent = count + '/300 caractères';
    
    if (count > 300) {
        this.value = this.value.substring(0, 300);
    }
});
</script>

<div class="footer-bottom">
            <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
        </div>