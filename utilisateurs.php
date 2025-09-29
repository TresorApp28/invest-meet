<?php
require_once '../../includes/auth_check.php';
require_once '../../includes/admin_check.php';
requireAdmin();

include '../../config/database.php';

// Récupérer les filtres
$type_filter = $_GET['type'] ?? '';
$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Construire la requête
$query = "SELECT SQL_CALC_FOUND_ROWS u.*, 
                 CASE 
                     WHEN u.type = 'porteur' THEN p.nom_entreprise
                     WHEN u.type = 'investisseur' THEN i.type_investisseur
                     ELSE 'Administrateur'
                 END as detail,
                 COUNT(DISTINCT p.id) as nb_projets,
                 COUNT(DISTINCT f.id) as nb_favoris
          FROM users u 
          LEFT JOIN porteurs p ON u.id = p.user_id 
          LEFT JOIN investisseurs i ON u.id = i.user_id 
          LEFT JOIN projets pj ON p.id = pj.porteur_id 
          LEFT JOIN favoris f ON i.id = f.investisseur_id 
          WHERE 1=1";

$params = [];

if (!empty($type_filter)) {
    $query .= " AND u.type = :type";
    $params[':type'] = $type_filter;
}

if (!empty($search)) {
    $query .= " AND (u.prenom LIKE :search OR u.nom LIKE :search OR u.email LIKE :search)";
    $params[':search'] = "%$search%";
}

$query .= " GROUP BY u.id ORDER BY u.created_at DESC LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);

// Bind des paramètres
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

$utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer le total pour la pagination
$total_stmt = $db->query("SELECT FOUND_ROWS()");
$total_users = $total_stmt->fetchColumn();
$total_pages = ceil($total_users / $limit);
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
            <h1>👥 Gestion des utilisateurs</h1>
            <p>Gérez les porteurs, investisseurs et administrateurs</p>
        </div>

        <!-- Filtres -->
        <div class="filters-card">
            <form method="GET" class="filters-form">
                <div class="filter-row">
                    <div class="filter-group">
                        <label>Recherche</label>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Nom, prénom, email...">
                    </div>
                    
                    <div class="filter-group">
                        <label>Type</label>
                        <select name="type">
                            <option value="">Tous les types</option>
                            <option value="porteur" <?php echo ($type_filter == 'porteur') ? 'selected' : ''; ?>>Porteurs</option>
                            <option value="investisseur" <?php echo ($type_filter == 'investisseur') ? 'selected' : ''; ?>>Investisseurs</option>
                            <option value="admin" <?php echo ($type_filter == 'admin') ? 'selected' : ''; ?>>Administrateurs</option>
                        </select>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">🔍 Appliquer</button>
                        <a href="utilisateurs.php" class="btn btn-outline">🔄 Réinitialiser</a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Résultats -->
        <div class="results-header">
            <h2><?php echo $total_users; ?> utilisateur(s) trouvé(s)</h2>
        </div>

        <!-- Tableau des utilisateurs -->
        <div class="admin-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Utilisateur</th>
                        <th>Type</th>
                        <th>Email</th>
                        <th>Projets/Favoris</th>
                        <th>Inscription</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($utilisateurs)): ?>
                        <?php foreach ($utilisateurs as $user): ?>
                            <tr>
                                <td>
                                    <div class="user-info-cell">
                                        <strong><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></strong>
                                        <?php if ($user['detail'] && $user['type'] !== 'admin'): ?>
                                            <small><?php echo htmlspecialchars($user['detail']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="user-type type-<?php echo $user['type']; ?>">
                                        <?php 
                                        $types = [
                                            'porteur' => 'Porteur',
                                            'investisseur' => 'Investisseur', 
                                            'admin' => 'Admin'
                                        ];
                                        echo $types[$user['type']] ?? $user['type'];
                                        ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <?php if ($user['type'] === 'porteur'): ?>
                                        <span class="badge"><?php echo $user['nb_projets']; ?> projets</span>
                                    <?php elseif ($user['type'] === 'investisseur'): ?>
                                        <span class="badge"><?php echo $user['nb_favoris']; ?> favoris</span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo formatDate($user['created_at']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $user['actif'] ? 'active' : 'inactive'; ?>">
                                        <?php echo $user['actif'] ? 'Actif' : 'Inactif'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="utilisateur_detail.php?id=<?php echo $user['id']; ?>" class="btn btn-small">👁️ Voir</a>
                                        <?php if (!$user['actif']): ?>
                                            <a href="../../actions/admin/activer_utilisateur.php?id=<?php echo $user['id']; ?>" 
                                               class="btn btn-success btn-small">✅ Activer</a>
                                        <?php else: ?>
                                            <a href="../../actions/admin/desactiver_utilisateur.php?id=<?php echo $user['id']; ?>" 
                                               class="btn btn-warning btn-small">⏸️ Désactiver</a>
                                        <?php endif; ?>
                                        <a href="../../actions/admin/supprimer_utilisateur.php?id=<?php echo $user['id']; ?>" 
                                           class="btn btn-danger btn-small" 
                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?')">🗑️ Supprimer</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center">
                                <div class="empty-state">
                                    <p>Aucun utilisateur trouvé.</p>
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
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                   class="page-link <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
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