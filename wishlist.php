<?php
require_once __DIR__ . '/config/db.php';

if (!isPost() || !isAjax()) { jsonResponse(['success'=>false,'message'=>'Invalid request'], 405); }
if (empty($_SESSION['user_id'])) { jsonResponse(['success'=>false,'message'=>'Please login to save packages','login'=>true], 401); }

$uid    = (int)$_SESSION['user_id'];
$type   = in_array($_POST['type']??'', ['package','hotel']) ? $_POST['type'] : 'package';
$ref_id = (int)($_POST['ref_id'] ?? 0);
if (!$ref_id) { jsonResponse(['success'=>false,'message'=>'Invalid ID'], 422); }

// Check if already wishlisted
$exists = db()->prepare("SELECT id FROM wishlist WHERE user_id=? AND type=? AND ref_id=?");
$exists->execute([$uid, $type, $ref_id]);
$row = $exists->fetch();

if ($row) {
    db()->prepare("DELETE FROM wishlist WHERE user_id=? AND type=? AND ref_id=?")->execute([$uid,$type,$ref_id]);
    jsonResponse(['success'=>true,'action'=>'removed','message'=>'Removed from wishlist']);
} else {
    db()->prepare("INSERT INTO wishlist (user_id,type,ref_id) VALUES (?,?,?)")->execute([$uid,$type,$ref_id]);
    jsonResponse(['success'=>true,'action'=>'added','message'=>'Saved to wishlist']);
}
