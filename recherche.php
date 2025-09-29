<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
requireUserType('investisseur', '../../pages/index.php');

$database = new Database();
$db = $database->getConnection();

// Récupérer les paramètres de recherche
$categorie = $_GET['categorie'] ?? '';
$montant_min = $_GET['montant_min'] ?? '';
$montant_max = $_GET['montant_max'] ?? '';
$mot_cle = $_GET['mot_cle'] ?? '';
$tri = $_GET['tri'] ?? 'date_desc';

// Pagination
$page = $_GET['page'] ?? 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Construction de la requête SQL
$sql = "SELECT p.*, u.prenom, u.nom, c.nom as categorie_nom 
        FROM projets p 
        JOIN porteurs pt ON p.porteur_id = pt.id 
        JOIN users u ON pt.user_id = u.id 
        LEFT JOIN categories c ON p.categorie_id = c.id 
        WHERE p.statut = 'publié'";

$params = [];

// Filtres de recherche
if (!empty($categorie)) {
    $sql .= " AND p.categorie_id = :categorie";
    $params[':categorie'] = $categorie;
}

if (!empty($montant_min)) {
    $sql .= " AND p.montant_recherche >= :montant_min";
    $params[':montant_min'] = $montant_min;
}

if (!empty($montant_max)) {
    $sql .= " AND p.montant_recherche <= :montant_max";
    $params[':montant_max'] = $montant_max;
}

if (!empty($mot_cle)) {
    $sql .= " AND (p.titre LIKE :mot_cle OR p.description_courte LIKE :mot_cle OR p.description_longue LIKE :mot_cle)";
    $params[':mot_cle'] = "%$mot_cle%";
}

// Ordre de tri
switch ($tri) {
    case 'montant_asc':
        $sql .= " ORDER BY p.montant_recherche ASC";
        break;
    case 'montant_desc':
        $sql .= " ORDER BY p.montant_recherche DESC";
        break;
    case 'date_asc':
        $sql .= " ORDER BY p.created_at ASC";
        break;
    default: // date_desc
        $sql .= " ORDER BY p.created_at DESC";
        break;
}

// Ajout de la pagination - CORRECTION ICI
$sql .= " LIMIT :limit OFFSET :offset";

try {
    // Préparation et exécution de la requête
    $stmt = $db->prepare($sql);
    
    // Liaison des paramètres
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    // Liaison des paramètres de pagination - IMPORTANT: spécifier le type
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $projets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Requête pour le nombre total (pour la pagination)
    $sql_count = "SELECT COUNT(*) as total FROM projets p WHERE p.statut = 'publié'";
    $count_params = [];
    
    if (!empty($categorie)) {
        $sql_count .= " AND p.categorie_id = :categorie";
        $count_params[':categorie'] = $categorie;
    }
    if (!empty($montant_min)) {
        $sql_count .= " AND p.montant_recherche >= :montant_min";
        $count_params[':montant_min'] = $montant_min;
    }
    if (!empty($montant_max)) {
        $sql_count .= " AND p.montant_recherche <= :montant_max";
        $count_params[':montant_max'] = $montant_max;
    }
    if (!empty($mot_cle)) {
        $sql_count .= " AND (p.titre LIKE :mot_cle OR p.description_courte LIKE :mot_cle OR p.description_longue LIKE :mot_cle)";
        $count_params[':mot_cle'] = "%$mot_cle%";
    }
    
    $stmt_count = $db->prepare($sql_count);
    foreach ($count_params as $key => $value) {
        $stmt_count->bindValue($key, $value);
    }
    $stmt_count->execute();
    $total_projets = $stmt_count->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_projets / $limit);

} catch (PDOException $e) {
    $error = "Erreur lors de la recherche: " . $e->getMessage();
    $projets = [];
    $total_pages = 1;
}

// Récupérer les catégories pour le filtre
$categories = [];
try {
    $stmt_cat = $db->query("SELECT id, nom FROM categories ORDER BY nom");
    $categories = $stmt_cat->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur catégories: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recherche de Projets - Invest Meet</title>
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
        <!-- Sidebar -->
        <?php include '../../includes/investisseur_sidebar.php'; ?>

        <!-- Main Content -->
        <main class="dashboard-main">
            <div class="dashboard-header">
                <h1>Recherche de Projets</h1>
                <p>Trouvez des opportunités d'investissement correspondant à vos critères</p>
            </div>

            <!-- Formulaire de recherche -->
            <div class="search-form-container">
                <form method="GET" class="search-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="mot_cle">Mot-clé</label>
                            <input type="text" id="mot_cle" name="mot_cle" value="<?= htmlspecialchars($mot_cle) ?>" 
                                   placeholder="Titre, description...">
                        </div>
                        
                        <div class="form-group">
                            <label for="categorie">Catégorie</label>
                            <select id="categorie" name="categorie">
                                <option value="">Toutes les catégories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= $categorie == $cat['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="montant_min">Montant minimum (€)</label>
                            <input type="number" id="montant_min" name="montant_min" 
                                   value="<?= htmlspecialchars($montant_min) ?>" placeholder="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="montant_max">Montant maximum (€)</label>
                            <input type="number" id="montant_max" name="montant_max" 
                                   value="<?= htmlspecialchars($montant_max) ?>" placeholder="1000000">
                        </div>
                        
                        <div class="form-group">
                            <label for="tri">Trier par</label>
                            <select id="tri" name="tri">
                                <option value="date_desc" <?= $tri == 'date_desc' ? 'selected' : '' ?>>Plus récents</option>
                                <option value="date_asc" <?= $tri == 'date_asc' ? 'selected' : '' ?>>Plus anciens</option>
                                <option value="montant_asc" <?= $tri == 'montant_asc' ? 'selected' : '' ?>>Montant croissant</option>
                                <option value="montant_desc" <?= $tri == 'montant_desc' ? 'selected' : '' ?>>Montant décroissant</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Rechercher</button>
                        <a href="recherche.php" class="btn btn-outline">Réinitialiser</a>
                    </div>
                </form>
            </div>

            <!-- Résultats -->
            <div class="search-results">
                <div class="results-header">
                    <h2>
                        <?= $total_projets ?? 0 ?> projet(s) trouvé(s)
                        <?php if (!empty($mot_cle) || !empty($categorie) || !empty($montant_min) || !empty($montant_max)): ?>
                            pour votre recherche
                        <?php endif; ?>
                    </h2>
                </div>

                <?php if (isset($error)): ?>
                    <div class="alert alert-error">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($projets)): ?>
                    <div class="empty-state">
                        <p>Aucun projet ne correspond à vos critères de recherche.</p>
                        <p>Essayez de modifier vos filtres ou <a href="projets.php">consultez tous les projets</a>.</p>
                    </div>
                <?php else: ?>
                    <div class="projects-grid">
                        <?php foreach ($projets as $projet): ?>
                            <div class="project-card">
                                <div class="project-header">
                                    <h3><?= htmlspecialchars($projet['titre']) ?></h3>
                                    <span class="category-badge"><?= htmlspecialchars($projet['categorie_nom']) ?></span>
                                </div>
                                <p class="project-description">
                                    <?= htmlspecialchars(substr($projet['description_courte'], 0, 100) . '...') ?>
                                </p>
                                <div class="project-meta">
                                    <span>👤 <?= htmlspecialchars($projet['prenom'] . ' ' . $projet['nom']) ?></span>
                                    <span>💰 <?= number_format($projet['montant_recherche'], 0, ',', ' ') ?> €</span>
                                </div>
                                <div class="project-date">
                                    📅 <?= date('d/m/Y', strtotime($projet['created_at'])) ?>
                                </div>
                                <div class="project-actions">
                                    <a href="projet_detail.php?id=<?= $projet['id'] ?>" class="btn btn-small">Voir détails</a>
                                    <a href="../../actions/investisseur/ajouter_favori.php?projet_id=<?= $projet['id'] ?>" 
                                       class="btn btn-outline btn-small">⭐ Favori</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="page-link">← Précédent</a>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                                   class="page-link <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="page-link">Suivant →</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <div class="footer-bottom">
        <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
    </div>
</body>
</html>