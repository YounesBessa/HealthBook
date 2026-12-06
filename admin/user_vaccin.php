<?php
session_start();
require('../inc/pdo.php');
include('../inc/function.php');
if(!empty($_SESSION['user']['role']) && $_SESSION['user']['role'] == 'admin') {
  $sql = "SELECT * FROM user_vaccin";
  $query = $pdo->prepare($sql);
  $query->execute();
  $users = $query->fetchAll();


} else {
  header('Location: ../index.php');
  die();
}

require('inc/header-back.php');
require('inc/navbar.php');
?>
        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <?php require('inc/topbar.php'); ?>

                <!-- Begin Page Content -->
                <div class="container-fluid">


                    <!-- Begin Page Content -->
                    <div class="container-fluid">

                        <!-- Page Heading -->
                        <h1 class="h3 mb-2 text-gray-800">Tables user_vaccin</h1>

                        <!-- DataTales Example -->
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 fw-bold text-primary">BDD User-Vaccins</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                                        <thead>
                                            <tr>
                                              <th>ID_vaccin</th>
                                              <th>ID_user</th>
                                              <th>Date_vaccination</th>
                                            </tr>
                                        </thead>
                                        <tfoot>
                                            <tr>
                                              <th>ID_vaccin</th>
                                              <th>ID_user</th>
                                              <th>Date_vaccination</th>
                                            </tr>
                                        </tfoot>
                                        <tbody>
                                          <?php foreach ($users as $user) {?>
                                                  <tr>
                                                    <td><?php echo $user['id_vaccin'];?></td>
                                                    <td><?php echo $user['id_user'];?></td>
                                                    <td><?php echo $user['date_vaccin'];?></td>
                                                  </tr><?php
                                                }?>
                                        </tbody>
                                    </table>

                                </div>

                            </div>
                        </div>

                    </div>
                    <!-- /.container-fluid -->

                </div>
                <!-- End of Main Content -->

                </div>
                <!-- /.container-fluid -->
                <?php require('inc/footer-back.php');?>
            </div>
            <!-- End of Main Content -->


    </div>
    <!-- End of Page Wrapper -->
    <?php require('inc/scripts-datatables.php'); ?>
</body>
</html>
