<?php
// Target of the web server's "not found" handler (see .htaccess / docker/apache.conf).
require __DIR__ . '/inc/app.php';
abort(404);
