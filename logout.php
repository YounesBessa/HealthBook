<?php
require __DIR__ . '/inc/app.php';

// POST + CSRF token, so another site cannot log the user out with a link.
csrf_check();
$_SESSION = [];
session_regenerate_id(true);
flash('info', 'Vous êtes déconnecté.');
redirect('index.php');
