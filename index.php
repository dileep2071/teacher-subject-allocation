<?php
// Convenience entry point when the whole folder is placed inside htdocs.
$query = $_GET ? '?' . http_build_query($_GET) : '';
header('Location: public/index.php' . $query);
exit;
