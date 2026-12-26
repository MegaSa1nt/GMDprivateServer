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
$reason = ExploitPatch::rucharclean($_POST["reason"] ?? "");

$query = $db->prepare("SELECT banID FROM bans WHERE person = :accountID AND banType = 6 AND isActive = 1");
$query->execute([':accountID' => $targetAccountID]);

$gs->unbanPerson($query->fetchColumn(), $accountID, $reason);

$query = $db->prepare("UPDATE users SET isTrendingAllowed = 1 WHERE extID = :accountID AND isRegistered = 1");
$query->execute([':accountID' => $targetAccountID]);
echo 1;
?>