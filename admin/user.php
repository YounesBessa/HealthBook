<?php
session_start();
require('../inc/pdo.php');
require('../inc/function.php');
$errors = array();
  // verifier que le role existe est bien admin dans bdd
if(!empty($_SESSION['user']['role']) && $_SESSION['user']['role'] == 'admin') {
  $sql = "SELECT * FROM users";
  $query = $pdo->prepare($sql);
  $query->execute();
  $users = $query->fetchAll();
  $user_id = $_GET['id'] ?? null;
  $user_tag = $_GET['tag'] ?? '';

  //select id user
  $sql = "SELECT * FROM users WHERE id =:user_id ";
  $query = $pdo->prepare($sql);
  $query->bindValue(':user_id',$user_id,PDO::PARAM_INT);
  $query->execute();
  $user_placeholder = $query->fetch();

  // Update Status desactivé
  if (!empty($_GET) && ($_GET['tag'] ?? '') == 'sup') {

    $sql = "UPDATE users
            SET status = 'desactive'
            WHERE id = :user_tag";
    $query = $pdo->prepare($sql);
    $query->bindValue(':user_tag',$user_id,PDO::PARAM_INT);
    $query->execute();
  }
  // Update Status actif
  if (!empty($_GET) && ($_GET['tag'] ?? '') == 'add') {

    $sql = "UPDATE users
            SET status = 'actif'
            WHERE id = :user_add";
    $query = $pdo->prepare($sql);
    $query->bindValue(':user_add',$user_id,PDO::PARAM_INT);
    $query->execute();
  }

  if(!empty($users)) {
    if(!empty($_POST['submited'])) { // formulaire soumis
      // FAille XSS
      $name   = trim(strip_tags($_POST['name-edit'] ?? ''));
      $description = trim(strip_tags($_POST['surname-edit'] ?? ''));
      // Validation
      $errors = ValidationText($errors,$name,'name',2,50);
      $errors = ValidationText($errors,$description,'description',2,50);
      //UPdate un user
      if(count($errors) == 0) {
        $sql = "UPDATE users
                SET name = :name,surname=:surname
                WHERE id = :id_users";
        $query = $pdo->prepare($sql);
        $query->bindValue(':name',$name,PDO::PARAM_STR);
        $query->bindValue(':surname',$description,PDO::PARAM_STR);
        $query->bindValue(':id_users',$user_id,PDO::PARAM_INT);
        $query->execute();
      }
    }
  } else {
    // header('Location: 404.php');
    die('12');
  }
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
                        <h1 class="h3 mb-2 text-gray-800">Tables User</h1>

                        <!-- DataTales Example -->
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 fw-bold text-primary">BDD Vaccins</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                                        <thead>
                                            <tr>
                                                <th>Name</th>
                                                <th>surname</th>
                                                <th>Email</th>
                                                <th>Created_at</th>
                                                <th>Role</th>
                                                <th>Status</th>
                                                <th>Gestion</th>
                                            </tr>
                                        </thead>
                                        <tfoot>
                                            <tr>
                                              <th>Name</th>
                                              <th>surname</th>
                                              <th>Email</th>
                                              <th>Created_at</th>
                                              <th>Role</th>
                                              <th>Status</th>
                                              <th>Gestion</th>
                                            </tr>
                                        </tfoot>
                                        <tbody>
                                          <?php foreach ($users as $user) {?>
                                                  <tr>
                                                    <td><?php echo $user['name'];?></td>
                                                    <td><?php echo $user['surname'];?></td>
                                                    <td><?php echo $user['email'];?></td>
                                                    <td><?php echo $user['created_at'];?></td>
                                                    <td><?php echo $user['role'];?></td>
                                                    <td><?php echo $user['status'];?></td><?php
                                                    if (!empty($user) && $user['status'] == 'actif') {?>
                                                      <td><?php echo '<a href="user.php?id='.$user['id'].'&&tag=none">Editer</a>';
                                                                echo '<a href="user.php?id='.$user['id'].'&&tag=sup">Désactiver</a>';?> </td><?php
                                                    }elseif (!empty($user) && $user['status'] == 'desactive') {?>
                                                      <td><?php echo '<a href="user.php?id='.$user['id'].'&&tag=none">Editer</a>';
                                                                echo '<a href="user.php?id='.$user['id'].'&&tag=add">Activer</a>';?></td><?php
                                                      }

                                                      ?>
                                                  </tr><?php
                                                }?>


                                        </tbody>
                                    </table>

                                </div>
                                <!-- Edit Vaccins -->
                                <div class="form-users">

                                  <form class="form-user" action="" method="post">
                                    <!-- name -->
                                      <label for="">Modifier un utilisateur</label>
                                      <label for="name">Name</label>
                                      <span class="errorse"><?php if(!empty($errors['name'])){echo $errors['name'];} ?></span>
                                      <input id="name-edit" type="text" name="name-edit" value="<?php if(!empty($_POST['name-edit'])){echo $_POST['name-edit'];} else { echo $user_placeholder['name'] ?? ''; } ?>">

                                    <!-- description -->
                                      <label for="surname-edit">Surname</label>
                                      <span class="errorse"><?php if(!empty($errors['description'])){echo $errors['description'];} ?></span>
                                      <input id="surname-edit" type="text" name="surname-edit" value="<?php if(!empty($_POST['surname-edit'])){echo $_POST['surname-edit'];} else { echo $user_placeholder['surname'] ?? ''; } ?>">

                                    <!-- SUBMIT -->
                                      <input type="submit" name="submited" value="Modifier">

                                  </form>
                            </div>
                        </div>

                    </div>
                    <!-- /.container-fluid -->

                </div>
                <!-- End of Main Content -->

                </div>
                <!-- /.container-fluid -->

            </div>
            <!-- End of Main Content -->

        <?php require('inc/footer-back.php');?>
    </div>
    <!-- End of Page Wrapper -->
    <?php require('inc/scripts-datatables.php'); ?>
</body>
</html>
