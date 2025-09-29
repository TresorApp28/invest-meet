<?php
require_once '../../includes/auth_check.php';
requireUserType('investisseur', '../../pages/index.php');

include '../../config/database.php';

$investisseur_id = $_SESSION['investisseur_id'];

// Récupérer les projets favoris
$query = "SELECT p.*, u.prenom, u.nom, c.nom as categorie_nom,
                 COUNT(f2.id) as total_favoris
          FROM favoris f 
          JOIN projets p ON f.projet_id = p.id 
          JOIN porteurs pt ON p.porteur_id = pt.id 
          JOIN users u ON pt.user_id = u.id 
          LEFT JOIN categories c ON p.categorie_id = c.id 
          LEFT JOIN favoris f2 ON p.id = f2.projet_id 
          WHERE f.investisseur_id = :investisseur_id AND p.statut = 'publié'
          GROUP BY p.id 
          ORDER BY f.created_at DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':investisseur_id', $investisseur_id);
$stmt->execute();
$projets = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
            <h1>Mes projets favoris</h1>
            <p>Retrouvez les projets que vous avez sauvegardés</p>
        </div>

        <!-- Résultats -->
        <div class="results-header">
            <h2><?php echo count($projets); ?> projet(s) favori(s)</h2>
        </div>

        <!-- Grille de projets -->
        <div class="projects-grid">
            <?php if (!empty($projets)): ?>
                <?php foreach ($projets as $projet): ?>
                    <div class="project-card favori">
                        <?php if ($projet['image_principale']): ?>
                            <div class="project-image">
                                <img src="../../uploads/images/projects/<?php echo $projet['image_principale']; ?>" 
                                     alt="<?php echo htmlspecialchars($projet['titre']); ?>">
                            </div>
                        <?php endif; ?>
                        
                        <div class="project-content">
                            <div class="project-header">
                                <h3><?php echo htmlspecialchars($projet['titre']); ?></h3>
                                <div class="project-actions-top">
                                    <a href="../../actions/investisseur/ajouter_favori.php?projet_id=<?php echo $projet['id']; ?>&return=favoris" 
                                       class="favorite-btn favorited" title="Retirer des favoris">★</a>
                                </div>
                            </div>
                            
                            <p class="project-description"><?php echo htmlspecialchars($projet['description_courte']); ?></p>
                            
                            <div class="project-meta">
                                <span class="category"><?php echo htmlspecialchars($projet['categorie_nom']); ?></span>
                                <span class="author">👤 <?php echo htmlspecialchars($projet['prenom'] . ' ' . $projet['nom']); ?></span>
                            </div>
                            
                            <div class="project-stats">
                                <span class="amount">💰 <?php echo number_format($projet['montant_recherche'], 0, ',', ' '); ?> €</span>
                                <span class="favorites">⭐ <?php echo $projet['total_favoris']; ?> favoris</span>
                            </div>
                            
                            <div class="project-actions">
                                <a href="projet_detail.php?id=<?php echo $projet['id']; ?>" class="btn btn-primary">Voir le projet</a>
                                <a href="../../actions/investisseur/contacter_porteur.php?projet_id=<?php echo $projet['id']; ?>" 
                                   class="btn btn-outline">Contacter</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>Vous n'avez aucun projet en favoris.</p>
                    <p class="text-muted">Ajoutez des projets à vos favoris en cliquant sur l'étoile ☆</p>
                    <a href="projets.php" class="btn btn-primary">Découvrir des projets</a>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<div class="footer-bottom">
            <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
        </div>