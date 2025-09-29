<?php
// Sidebar réutilisable pour les porteurs
?>
<aside class="dashboard-sidebar">
    <div class="user-info">
        <div class="user-avatar">
            <?php echo strtoupper(substr($_SESSION['user_prenom'], 0, 1) . substr($_SESSION['user_nom'], 0, 1)); ?>
        </div>
        <h3><?php echo htmlspecialchars($_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom']); ?></h3>
        <p>Porteur de projet</p>
    </div>
    
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            📊 Tableau de bord
        </a>
        <a href="profil.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'profil.php' ? 'active' : ''; ?>">
            👤 Mon profil
        </a>
        <a href="publier_projet.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'publier_projet.php' ? 'active' : ''; ?>">
            🚀 Publier un projet
        </a>
        <a href="mes_projets.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'mes_projets.php' ? 'active' : ''; ?>">
            📋 Mes projets
        </a>
        <a href="../commun/messagerie.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'messagerie.php' ? 'active' : ''; ?>">
            💬 Messagerie
        </a>
        <a href="../../actions/auth/logout.php" class="nav-item logout">
            🚪 Déconnexion
        </a>
    </nav>
</aside>