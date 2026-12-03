<?php
$query = (string) ($_SERVER['QUERY_STRING'] ?? '');
header('Location: public/index.php' . ($query !== '' ? '?' . $query : ''));
