<?php
require_once '../../includes/auth_check.php';
requireUserType('porteur', '../../pages/index.php');

include '../../config/database.php';
$porteur_id = $_SESSION['porteur_id'];

// Récupérer tous les projets du porteur
$query = "SELECT p.*, c.nom as categorie_nom, 
                 COUNT(f.id) as total_favoris,
                 COUNT(cp.id) as total_contacts
          FROM projets p 
          LEFT JOIN categories c ON p.categorie_id = c.id 
          LEFT JOIN favoris f ON p.id = f.projet_id 
          LEFT JOIN contacts_projets cp ON p.id = cp.projet_id 
          WHERE p.porteur_id = :porteur_id 
          GROUP BY p.id 
          ORDER BY p.created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':porteur_id', $porteur_id);
$stmt->execute();
$projets = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
            <h1>Mes projets</h1>
            <p>Gérez et suivez vos projets</p>
            <a href="publier_projet.php" class="btn btn-primary">🚀 Nouveau projet</a>
        </div>

        <!-- Filtres -->
        <div class="filters">
            <select id="statusFilter" onchange="filterProjects()">
                <option value="all">Tous les statuts</option>
                <option value="brouillon">Brouillons</option>
                <option value="en_attente">En attente</option>
                <option value="publié">Publiés</option>
                <option value="finance">Financés</option>
            </select>
        </div>

        <!-- Liste des projets -->
        <div class="projects-list">
            <?php if (!empty($projets)): ?>
                <?php foreach ($projets as $projet): ?>
                    <div class="project-item" data-status="<?php echo $projet['statut']; ?>">
                        <div class="project-main">
                            <div class="project-header">
                                <h3><?php echo htmlspecialchars($projet['titre']); ?></h3>
                                <div class="project-meta">
                                    <span class="status-badge status-<?php echo $projet['statut']; ?>">
                                        <?php echo getStatusLabel($projet['statut']); ?>
                                    </span>
                                    <span class="category"><?php echo htmlspecialchars($projet['categorie_nom']); ?></span>
                                </div>
                            </div>
                            
                            <p class="project-description"><?php echo htmlspecialchars($projet['description_courte']); ?></p>
                            
                            <div class="project-stats">
                                <span>💰 <?php echo number_format($projet['montant_recherche'], 0, ',', ' '); ?> €</span>
                                <span>⭐ <?php echo $projet['total_favoris']; ?> favoris</span>
                                <span>🤝 <?php echo $projet['total_contacts']; ?> contacts</span>
                                <span>📅 <?php echo formatDate($projet['created_at']); ?></span>
                            </div>
                        </div>
                        
                        <div class="project-actions">
                            <a href="voir_projet.php?id=<?php echo $projet['id']; ?>" class="btn btn-small">👁️ Voir</a>
                            <a href="editer_projet.php?id=<?php echo $projet['id']; ?>" class="btn btn-outline btn-small">✏️ Éditer</a>
                            
                            <?php if ($projet['statut'] === 'brouillon'): ?>
                                <a href="../../actions/projets/changer_statut_projet.php?id=<?php echo $projet['id']; ?>&statut=en_attente" 
                                   class="btn btn-primary btn-small">📤 Publier</a>
                            <?php elseif ($projet['statut'] === 'en_attente'): ?>
                                <span class="text-muted">⏳ En attente de validation</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>Vous n'avez pas encore de projets.</p>
                    <a href="publier_projet.php" class="btn btn-primary">Créer votre premier projet</a>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
function filterProjects() {
    const status = document.getElementById('statusFilter').value;
    const projects = document.querySelectorAll('.project-item');
    
    projects.forEach(project => {
        if (status === 'all' || project.dataset.status === status) {
            project.style.display = 'flex';
        } else {
            project.style.display = 'none';
        }
    });
}
</script>

<div class="footer-bottom">
            <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
        </div>