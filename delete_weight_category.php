<?php
require_once __DIR__ . '/includes/security.php';
iems_require_admin();
iems_require_post();
require_once __DIR__ . '/connect.php';
$id = filter_input(INPUT_POST, 'userID', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    $_SESSION['message'] = 'Invalid record identifier.';
    header('Location: manage_weight_category.php');
    exit;
}
$stmt = $conn->prepare('DELETE FROM `weight_categories` WHERE `id` = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$_SESSION['message'] = $stmt->affected_rows === 1 ? 'Record deleted successfully.' : 'No matching record was deleted.';
$stmt->close();
header('Location: manage_weight_category.php');
exit;
