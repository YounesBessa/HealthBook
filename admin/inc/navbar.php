<?php $adminPage = basename($_SERVER['SCRIPT_NAME'] ?? ''); ?>
<!-- Sidebar -->
<ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

    <!-- Sidebar - Brand -->
    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="index.php">
        <div class="sidebar-brand-icon rotate-n-15">
            <i class="fa-solid fa-syringe"></i>
        </div>
        <div class="sidebar-brand-text mx-3">HealthBook Admin</div>
    </a>

    <hr class="sidebar-divider my-0">

    <li class="nav-item<?= $adminPage === 'index.php' ? ' active' : '' ?>">
        <a class="nav-link" href="index.php">
            <i class="fa-solid fa-fw fa-gauge-high"></i>
            <span>Tableau de bord</span></a>
    </li>

    <hr class="sidebar-divider">

    <div class="sidebar-heading">Gestion</div>

    <li class="nav-item">
        <a class="nav-link" href="index.php#vaccins">
            <i class="fa-solid fa-fw fa-droplet"></i>
            <span>Vaccins</span></a>
    </li>
    <li class="nav-item<?= $adminPage === 'user.php' ? ' active' : '' ?>">
        <a class="nav-link" href="user.php">
            <i class="fa-solid fa-fw fa-users"></i>
            <span>Utilisateurs</span></a>
    </li>
    <li class="nav-item<?= $adminPage === 'user_vaccin.php' ? ' active' : '' ?>">
        <a class="nav-link" href="user_vaccin.php">
            <i class="fa-solid fa-fw fa-book-medical"></i>
            <span>Vaccinations</span></a>
    </li>

    <hr class="sidebar-divider">

    <li class="nav-item">
        <a class="nav-link" href="../index.php">
            <i class="fa-solid fa-fw fa-arrow-left"></i>
            <span>Site public</span></a>
    </li>

    <hr class="sidebar-divider d-none d-md-block">

    <!-- Sidebar Toggler (Sidebar) -->
    <div class="text-center d-none d-md-inline">
        <button class="rounded-circle border-0" id="sidebarToggle" type="button" aria-label="Réduire le menu"></button>
    </div>

</ul>
<!-- End of Sidebar -->

<!-- Scroll to Top Button-->
<a class="scroll-to-top rounded" href="#page-top" aria-label="Haut de page">
    <i class="fa-solid fa-angle-up"></i>
</a>

<!-- Logout Modal-->
<div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="logoutModalLabel">Se déconnecter ?</h5>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">Cliquez sur « Déconnexion » pour fermer votre session.</div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Annuler</button>
                <form action="../logout.php" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary">Déconnexion</button>
                </form>
            </div>
        </div>
    </div>
</div>
