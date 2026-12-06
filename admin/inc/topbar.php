                <!-- Topbar -->
                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">

                    <!-- Sidebar Toggle (Topbar) -->
                    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle me-3" type="button" aria-label="Afficher le menu">
                        <i class="fa-solid fa-bars"></i>
                    </button>

                    <?php if (!empty($config['app']['demo'])): ?>
                        <span class="badge text-bg-warning d-none d-sm-inline">Démo : données réinitialisées chaque nuit</span>
                    <?php endif; ?>

                    <!-- Topbar Navbar -->
                    <ul class="navbar-nav ms-auto">

                        <div class="topbar-divider d-none d-sm-block"></div>

                        <!-- Nav Item - User Information -->
                        <li class="nav-item dropdown no-arrow">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                                data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="me-2 d-none d-lg-inline text-gray-600 small"><?= e($admin['surname'] . ' ' . $admin['name']) ?></span>
                                <img class="img-profile rounded-circle" src="img/undraw_profile.svg" alt="">
                            </a>
                            <!-- Dropdown - User Information -->
                            <div class="dropdown-menu dropdown-menu-end shadow animated--grow-in"
                                aria-labelledby="userDropdown">
                                <a class="dropdown-item" href="../profil.php">
                                    <i class="fa-solid fa-user fa-sm fa-fw me-2 text-gray-400"></i>
                                    Mon carnet
                                </a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#logoutModal">
                                    <i class="fa-solid fa-right-from-bracket fa-sm fa-fw me-2 text-gray-400"></i>
                                    Déconnexion
                                </a>
                            </div>
                        </li>

                    </ul>

                </nav>
                <!-- End of Topbar -->
                <?php require __DIR__ . '/flashes.php'; ?>
