<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require_once "../lib/mainLib.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/GJPCheck.php";
$gs = new mainLib();

$accountID = GJPCheck::getAccountIDOrDie();

if(!$gs->checkPermission($accountID, "dashboardModTools")) exit("-1");

$targetAccountID = ExploitPatch::number($_POST["targetAccountID"] ?? 0);
$reason = ExploitPatch::rucharclean(ExploitPatch::url_base64_decode($_POST["reason"] ?? ""));
$categories = ExploitPatch::numbercolon($_POST["categories"] ?? "");

$gs->banPerson($accountID, $targetAccountID, $reason, $categories, 6, 0, 2147483647);

$query = $db->prepare("UPDATE users SET isTrendingAllowed = 0 WHERE extID = :accountID AND isRegistered = 1");
$query->execute([':accountID' => $targetAccountID]);
echo 1;
?>