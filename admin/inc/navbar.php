<!-- Sidebar -->
<ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

    <!-- Sidebar - Brand -->
    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="index.php?id=1&&tag=none">
        <div class="sidebar-brand-icon rotate-n-15">
            <i class="fa-solid fa-face-laugh-wink"></i>
        </div>
        <div class="sidebar-brand-text mx-3">Health book Admin</div>
    </a>

    <!-- Divider -->
    <hr class="sidebar-divider my-0">

    <!-- Nav Item - Dashboard -->
    <li class="nav-item active">
        <a class="nav-link" href="index.php?id=1&&tag=none">
            <i class="fa-solid fa-fw fa-gauge-high"></i>
            <span>Dashboard</span></a>
    </li>

    <!-- Divider -->
    <hr class="sidebar-divider">


    <!-- Heading -->
    <div class="sidebar-heading">
        Navigation
    </div>

    <!-- Nav Item - Pages Collapse Menu -->
    <li class="nav-item">
        <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#collapsePages"
            aria-expanded="false" aria-controls="collapsePages">
            <i class="fa-solid fa-fw fa-folder"></i>
            <span>Pages</span>
        </a>
        <div id="collapsePages" class="collapse" aria-labelledby="headingPages" data-bs-parent="#accordionSidebar">
            <div class="bg-white py-2 collapse-inner rounded">
                <h6 class="collapse-header">Pages-front:</h6>
                <a class="collapse-item" href="../index.php">Accueil</a>
                <a class="collapse-item" href="../profil.php">Profil</a>
                <a class="collapse-item" href="../contact.php">Contact</a>
                <a class="collapse-item" href="../mentionlegal.php">Mentions légales</a>
                <div class="collapse-divider"></div>
                <h6 class="collapse-header">Gestion BDD:</h6>
                <a class="collapse-item" href="index.php?id=1&&tag=none">Vaccin</a>
                <a class="collapse-item" href="user_vaccin.php">User-Vaccin</a>
                <a class="collapse-item" href="user.php?id=1&&tag=none">User</a>
            </div>
        </div>
    </li>
    <!-- Sidebar Toggler (Sidebar) -->
    <div class="text-center d-none d-md-inline">
        <button class="rounded-circle border-0" id="sidebarToggle" type="button" aria-label="Toggle sidebar"></button>
    </div>

</ul>
<!-- End of Sidebar -->

<!-- Scroll to Top Button-->
<a class="scroll-to-top rounded" href="#page-top" aria-label="Scroll to top">
    <i class="fa-solid fa-angle-up"></i>
</a>

  <!-- Logout Modal-->
  <div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="exampleModalLabel"
      aria-hidden="true">
      <div class="modal-dialog">
          <div class="modal-content">
              <div class="modal-header">
                  <h5 class="modal-title" id="exampleModalLabel">Ready to Leave?</h5>
                  <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">Select "Logout" below if you are ready to end your current session.</div>
              <div class="modal-footer">
                  <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                  <a class="btn btn-primary" href="../logout.php">Logout</a>
              </div>
          </div>
      </div>
  </div>
