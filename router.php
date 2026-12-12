<?php
$yol = str_replace('\\', '/', rawurldecode($_SERVER['REQUEST_URI']));

if (stripos($yol, '/data/') !== false) {
    http_response_code(403);
    exit('Erişim engellendi.');
}

return false;