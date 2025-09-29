<?php
require_once '../../includes/auth_check.php';
require_once '../../includes/admin_check.php';
requireAdmin();

include '../../config/database.php';

// Récupérer les catégories existantes
$query_categories = "SELECT * FROM categories ORDER BY nom";
$stmt_categories = $db->prepare($query_categories);
$stmt_categories->execute();
$categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);

// Messages de succès/erreur
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        try {
            switch ($_POST['action']) {
                case 'ajouter_categorie':
                    $nom = trim($_POST['nom_categorie']);
                    $description = trim($_POST['description_categorie']);
                    
                    if (!empty($nom)) {
                        $query = "INSERT INTO categories (nom, description, created_at) VALUES (:nom, :description, NOW())";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':nom', $nom);
                        $stmt->bindParam(':description', $description);
                        $stmt->execute();
                        
                        $message = "Catégorie ajoutée avec succès !";
                        $message_type = 'success';
                    }
                    break;
                    
                case 'modifier_categorie':
                    $categorie_id = $_POST['categorie_id'];
                    $nom = trim($_POST['nom_categorie']);
                    $description = trim($_POST['description_categorie']);
                    
                    if (!empty($nom)) {
                        $query = "UPDATE categories SET nom = :nom, description = :description WHERE id = :id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':nom', $nom);
                        $stmt->bindParam(':description', $description);
                        $stmt->bindParam(':id', $categorie_id);
                        $stmt->execute();
                        
                        $message = "Catégorie modifiée avec succès !";
                        $message_type = 'success';
                    }
                    break;
                    
                case 'supprimer_categorie':
                    $categorie_id = $_POST['categorie_id'];
                    
                    // Vérifier si la catégorie est utilisée
                    $query_check = "SELECT COUNT(*) as nb_projets FROM projets WHERE categorie_id = :id";
                    $stmt_check = $db->prepare($query_check);
                    $stmt_check->bindParam(':id', $categorie_id);
                    $stmt_check->execute();
                    $result = $stmt_check->fetch(PDO::FETCH_ASSOC);
                    
                    if ($result['nb_projets'] == 0) {
                        $query = "DELETE FROM categories WHERE id = :id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':id', $categorie_id);
                        $stmt->execute();
                        
                        $message = "Catégorie supprimée avec succès !";
                        $message_type = 'success';
                    } else {
                        $message = "Impossible de supprimer : cette catégorie est utilisée par " . $result['nb_projets'] . " projet(s)";
                        $message_type = 'error';
                    }
                    break;
            }
        } catch (Exception $e) {
            $message = "Erreur : " . $e->getMessage();
            $message_type = 'error';
        }
        
        // Recharger les catégories
        $stmt_categories->execute();
        $categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);
    }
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
    <?php include 'admin_sidebar.php'; ?>
    
    <main class="dashboard-main">
        <div class="dashboard-header">
            <h1>⚙️ Paramètres de la plateforme</h1>
            <p>Configurez Invest Meet selon vos besoins</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="settings-sections">
            <!-- Gestion des catégories -->
            <div class="settings-section">
                <h2>🏷️ Gestion des catégories</h2>
                
                <!-- Formulaire d'ajout -->
                <div class="settings-card">
                    <h3>➕ Ajouter une catégorie</h3>
                    <form method="POST" class="settings-form">
                        <input type="hidden" name="action" value="ajouter_categorie">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nom_categorie">Nom de la catégorie *</label>
                                <input type="text" id="nom_categorie" name="nom_categorie" required>
                            </div>
                            <div class="form-group">
                                <label for="description_categorie">Description</label>
                                <textarea id="description_categorie" name="description_categorie" rows="2"></textarea>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Ajouter la catégorie</button>
                        </div>
                    </form>
                </div>

                <!-- Liste des catégories existantes -->
                <div class="settings-card">
                    <h3>📋 Catégories existantes</h3>
                    <div class="categories-list">
                        <?php if (!empty($categories)): ?>
                            <?php foreach ($categories as $categorie): ?>
                                <div class="category-item">
                                    <div class="category-info">
                                        <h4><?php echo htmlspecialchars($categorie['nom']); ?></h4>
                                        <?php if ($categorie['description']): ?>
                                            <p><?php echo htmlspecialchars($categorie['description']); ?></p>
                                        <?php endif; ?>
                                        <small>Créée le <?php echo formatDate($categorie['created_at']); ?></small>
                                    </div>
                                    <div class="category-actions">
                                        <button type="button" class="btn btn-small" 
                                                onclick="editCategory(<?php echo $categorie['id']; ?>, '<?php echo htmlspecialchars($categorie['nom']); ?>', '<?php echo htmlspecialchars($categorie['description']); ?>')">
                                            ✏️ Modifier
                                        </button>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="supprimer_categorie">
                                            <input type="hidden" name="categorie_id" value="<?php echo $categorie['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-small" 
                                                    onclick="return confirm('Supprimer cette catégorie ?')">
                                                🗑️ Supprimer
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <p>Aucune catégorie définie.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Paramètres généraux -->
            <div class="settings-section">
                <h2>🌍 Paramètres généraux</h2>
                
                <div class="settings-card">
                    <h3>📧 Emails automatiques</h3>
                    <form method="POST" class="settings-form">
                        <input type="hidden" name="action" value="update_emails">
                        
                        <div class="form-group">
                            <label>Email de contact</label>
                            <input type="email" name="email_contact" value="contact@investmeet.com" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Notification nouveaux projets</label>
                            <select name="notif_projets">
                                <option value="1">Activée</option>
                                <option value="0">Désactivée</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Notification nouveaux utilisateurs</label>
                            <select name="notif_utilisateurs">
                                <option value="1">Activée</option>
                                <option value="0">Désactivée</option>
                            </select>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Enregistrer les paramètres</button>
                        </div>
                    </form>
                </div>

                <div class="settings-card">
                    <h3>🔒 Sécurité</h3>
                    <form method="POST" class="settings-form">
                        <input type="hidden" name="action" value="update_security">
                        
                        <div class="form-group">
                            <label>Durée de session (minutes)</label>
                            <input type="number" name="session_duration" value="120" min="15" max="1440">
                        </div>
                        
                        <div class="form-group">
                            <label>Nombre max de tentatives de connexion</label>
                            <input type="number" name="max_login_attempts" value="5" min="3" max="10">
                        </div>
                        
                        <div class="form-group">
                            <label>Forcer HTTPS</label>
                            <select name="force_https">
                                <option value="1">Oui</option>
                                <option value="0">Non</option>
                            </select>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Mettre à jour la sécurité</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Maintenance -->
            <div class="settings-section">
                <h2>🔧 Maintenance</h2>
                
                <div class="settings-card">
                    <h3>🔄 Actions système</h3>
                    <div class="maintenance-actions">
                        <form method="POST" class="maintenance-form">
                            <input type="hidden" name="action" value="clear_cache">
                            <button type="submit" class="btn btn-outline">🧹 Vider le cache</button>
                        </form>
                        
                        <form method="POST" class="maintenance-form">
                            <input type="hidden" name="action" value="optimize_tables">
                            <button type="submit" class="btn btn-outline">📊 Optimiser les tables</button>
                        </form>
                        
                        <a href="../../actions/admin/generer_rapport.php?type=backup" class="btn btn-outline">
                            💾 Sauvegarde manuelle
                        </a>
                    </div>
                </div>

                <div class="settings-card">
                    <h3>📊 Informations système</h3>
                    <div class="system-info">
                        <div class="info-item">
                            <strong>Version PHP :</strong>
                            <span><?php echo phpversion(); ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Version MySQL :</strong>
                            <span><?php echo $db->getAttribute(PDO::ATTR_SERVER_VERSION); ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Espace disque :</strong>
                            <span>
                                <?php
                                $free = disk_free_space("/");
                                $total = disk_total_space("/");
                                $used = $total - $free;
                                echo round($used / 1024 / 1024 / 1024, 2) . ' GB / ' . round($total / 1024 / 1024 / 1024, 2) . ' GB';
                                ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <strong>Dernière sauvegarde :</strong>
                            <span><?php echo date('d/m/Y H:i'); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Modal d'édition de catégorie -->
<div id="editCategoryModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>✏️ Modifier la catégorie</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" id="editCategoryForm">
                <input type="hidden" name="action" value="modifier_categorie">
                <input type="hidden" name="categorie_id" id="editCategoryId">
                
                <div class="form-group">
                    <label for="editNomCategorie">Nom de la catégorie *</label>
                    <input type="text" id="editNomCategorie" name="nom_categorie" required>
                </div>
                
                <div class="form-group">
                    <label for="editDescriptionCategorie">Description</label>
                    <textarea id="editDescriptionCategorie" name="description_categorie" rows="3"></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="closeModal()">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editCategory(id, nom, description) {
    document.getElementById('editCategoryId').value = id;
    document.getElementById('editNomCategorie').value = nom;
    document.getElementById('editDescriptionCategorie').value = description;
    document.getElementById('editCategoryModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('editCategoryModal').style.display = 'none';
}

// Fermer la modal en cliquant en dehors
window.onclick = function(event) {
    const modal = document.getElementById('editCategoryModal');
    if (event.target === modal) {
        closeModal();
    }
}
</script>

<div class="footer-bottom">
            <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
        </div>