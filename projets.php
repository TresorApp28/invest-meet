<?php
require_once '../../includes/auth_check.php';
require_once '../../includes/admin_check.php';
requireAdmin();

include '../../config/database.php';

// Récupérer les filtres
$statut_filter = $_GET['statut'] ?? '';
$categorie_filter = $_GET['categorie'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

// Construire la requête
$query = "SELECT SQL_CALC_FOUND_ROWS 
                 p.*, 
                 u.prenom, u.nom, u.email,
                 c.nom as categorie_nom,
                 COUNT(f.id) as total_favoris,
                 COUNT(cp.id) as total_contacts,
                 COUNT(vp.id) as total_vues
          FROM projets p 
          JOIN porteurs pt ON p.porteur_id = pt.id 
          JOIN users u ON pt.user_id = u.id 
          LEFT JOIN categories c ON p.categorie_id = c.id 
          LEFT JOIN favoris f ON p.id = f.projet_id 
          LEFT JOIN contacts_projets cp ON p.id = cp.projet_id 
          LEFT JOIN vues_projets vp ON p.id = vp.projet_id 
          WHERE 1=1";

$params = [];

if (!empty($statut_filter)) {
    $query .= " AND p.statut = :statut";
    $params[':statut'] = $statut_filter;
}

if (!empty($categorie_filter)) {
    $query .= " AND p.categorie_id = :categorie_id";
    $params[':categorie_id'] = $categorie_filter;
}

if (!empty($search)) {
    $query .= " AND (p.titre LIKE :search OR p.description_courte LIKE :search OR u.prenom LIKE :search OR u.nom LIKE :search)";
    $params[':search'] = "%$search%";
}

$query .= " GROUP BY p.id ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);

// Bind des paramètres
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

$projets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer le total pour la pagination
$stmt_total = $db->prepare("SELECT FOUND_ROWS() as total");
$stmt_total->execute();
$total_projets = $stmt_total->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_projets / $limit);

// Récupérer les catégories pour le filtre
$query_categories = "SELECT * FROM categories ORDER BY nom";
$stmt_categories = $db->prepare($query_categories);
$stmt_categories->execute();
$categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);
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
            <h1>📋 Gestion des projets</h1>
            <p>Validez et modérez les projets soumis par les porteurs</p>
        </div>

        <!-- Filtres et recherche -->
        <div class="filters-card">
            <form method="GET" class="filters-form">
                <div class="filter-row">
                    <div class="filter-group">
                        <label>Recherche</label>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Titre, description, porteur...">
                    </div>
                    
                    <div class="filter-group">
                        <label>Statut</label>
                        <select name="statut">
                            <option value="">Tous les statuts</option>
                            <option value="brouillon" <?php echo ($statut_filter == 'brouillon') ? 'selected' : ''; ?>>Brouillons</option>
                            <option value="en_attente" <?php echo ($statut_filter == 'en_attente') ? 'selected' : ''; ?>>En attente</option>
                            <option value="publié" <?php echo ($statut_filter == 'publié') ? 'selected' : ''; ?>>Publiés</option>
                            <option value="finance" <?php echo ($statut_filter == 'finance') ? 'selected' : ''; ?>>Financés</option>
                            <option value="rejete" <?php echo ($statut_filter == 'rejete') ? 'selected' : ''; ?>>Rejetés</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Catégorie</label>
                        <select name="categorie">
                            <option value="">Toutes les catégories</option>
                            <?php foreach ($categories as $categorie): ?>
                                <option value="<?php echo $categorie['id']; ?>" 
                                    <?php echo ($categorie_filter == $categorie['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($categorie['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">🔍 Rechercher</button>
                        <a href="projets.php" class="btn btn-outline">🔄 Réinitialiser</a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Statistiques rapides -->
        <div class="stats-grid">
            <?php
            // Statistiques des projets
            $query_stats = "SELECT 
                           COUNT(*) as total,
                           COUNT(CASE WHEN statut = 'en_attente' THEN 1 END) as en_attente,
                           COUNT(CASE WHEN statut = 'publié' THEN 1 END) as publies,
                           COUNT(CASE WHEN statut = 'finance' THEN 1 END) as finances
                    FROM projets";
            $stmt_stats = $db->prepare($query_stats);
            $stmt_stats->execute();
            $stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);
            ?>
            
            <div class="stat-card">
                <div class="stat-icon">📋</div>
                <div class="stat-info">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>Total projets</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-info">
                    <h3><?php echo $stats['en_attente']; ?></h3>
                    <p>En attente</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🚀</div>
                <div class="stat-info">
                    <h3><?php echo $stats['publies']; ?></h3>
                    <p>Publiés</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-info">
                    <h3><?php echo $stats['finances']; ?></h3>
                    <p>Financés</p>
                </div>
            </div>
        </div>

        <!-- Résultats -->
        <div class="results-header">
            <h2><?php echo $total_projets; ?> projet(s) trouvé(s)</h2>
        </div>

        <!-- Tableau des projets -->
        <div class="admin-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Projet</th>
                        <th>Porteur</th>
                        <th>Catégorie</th>
                        <th>Montant</th>
                        <th>Statistiques</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($projets)): ?>
                        <?php foreach ($projets as $projet): ?>
                            <tr>
                                <td>
                                    <div class="project-cell">
                                        <strong><?php echo htmlspecialchars($projet['titre']); ?></strong>
                                        <small><?php echo htmlspecialchars(substr($projet['description_courte'], 0, 100) . '...'); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-cell">
                                        <strong><?php echo htmlspecialchars($projet['prenom'] . ' ' . $projet['nom']); ?></strong>
                                        <small><?php echo htmlspecialchars($projet['email']); ?></small>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($projet['categorie_nom']); ?></td>
                                <td>
                                    <strong><?php echo number_format($projet['montant_recherche'], 0, ',', ' '); ?> €</strong>
                                </td>
                                <td>
                                    <div class="project-stats-small">
                                        <span title="Vues">👁️ <?php echo $projet['total_vues']; ?></span>
                                        <span title="Favoris">⭐ <?php echo $projet['total_favoris']; ?></span>
                                        <span title="Contacts">🤝 <?php echo $projet['total_contacts']; ?></span>
                                    </div>
                                </td>
                                <td>
                                    <?php echo formatDate($projet['created_at']); ?>
                                    <?php if ($projet['date_publication']): ?>
                                        <br><small>Publié: <?php echo formatDate($projet['date_publication']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $projet['statut']; ?>">
                                        <?php echo getStatusLabel($projet['statut']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="projet_detail.php?id=<?php echo $projet['id']; ?>" class="btn btn-small" title="Voir">
                                            👁️
                                        </a>
                                        
                                        <?php if ($projet['statut'] === 'en_attente'): ?>
                                            <a href="../../actions/admin/valider_projet.php?id=<?php echo $projet['id']; ?>&action=valider" 
                                               class="btn btn-success btn-small" title="Valider"
                                               onclick="return confirm('Valider ce projet ? Il sera visible par les investisseurs.')">
                                               ✅
                                            </a>
                                            <a href="../../actions/admin/valider_projet.php?id=<?php echo $projet['id']; ?>&action=rejeter" 
                                               class="btn btn-danger btn-small" title="Rejeter"
                                               onclick="return confirm('Rejeter ce projet ? Le porteur sera notifié.')">
                                               ❌
                                            </a>
                                        <?php elseif ($projet['statut'] === 'publié'): ?>
                                            <a href="../../actions/admin/valider_projet.php?id=<?php echo $projet['id']; ?>&action=desactiver" 
                                               class="btn btn-warning btn-small" title="Désactiver"
                                               onclick="return confirm('Désactiver ce projet ? Il ne sera plus visible.')">
                                               🚫
                                            </a>
                                        <?php endif; ?>
                                        
                                        <a href="../../actions/admin/supprimer_projet.php?id=<?php echo $projet['id']; ?>" 
                                           class="btn btn-outline btn-small" title="Supprimer"
                                           onclick="return confirm('Supprimer définitivement ce projet ? Cette action est irréversible.')">
                                           🗑️
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center">
                                <div class="empty-state">
                                    <p>Aucun projet trouvé.</p>
                                    <?php if ($statut_filter === 'en_attente'): ?>
                                        <p class="text-muted">Aucun projet en attente de validation.</p>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="page-link">← Précédent</a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                       class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                    <span class="page-ellipsis">...</span>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="page-link">Suivant →</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </main>
</div>

<div class="footer-bottom">
            <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
        </div>