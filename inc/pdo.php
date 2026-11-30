<?php
  // Settings live in inc/config.php (not versioned). See inc/config.example.php.
  $config = require(file_exists(__DIR__ . '/config.php') ? __DIR__ . '/config.php' : __DIR__ . '/config.example.php');

  try {
    $pdo = new PDO('mysql:host=' . $config['db']['host'] . ';dbname=' . $config['db']['name'], $config['db']['user'], $config['db']['password'], array(
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8",
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_WARNING
    ));
  }
  catch (PDOException $e) {
    echo 'Erreur de connexion : ' . $e->getMessage();
  }
