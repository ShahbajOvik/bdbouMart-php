<?php
// Redirect to search with category filter
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    header("Location: search.php?category=$id");
} else {
    header("Location: index.php");
}
exit;
