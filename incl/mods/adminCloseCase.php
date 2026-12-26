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
$outcome = ExploitPatch::number($_POST["outcome"] ?? 0);

$query = $db->prepare("UPDATE cases SET closed = 1, reviewedBy = :modID, reviewedAt = :now, reviewType = :outcome WHERE accountID = :accountID AND closed = 0 ORDER BY caseID DESC LIMIT 1");
$query->execute([':modID' => $accountID, ':now' => time(), ':outcome' => $outcome, ':accountID' => $targetAccountID]);

if($query->rowCount() < 1) exit("0");

$query = $db->prepare("SELECT COUNT(DISTINCT targetID, type) FROM reports WHERE reportedAcc = :accountID AND type != 0");
$query->execute([':accountID' => $targetAccountID]);
$reportedItems = $query->fetchColumn();

$query = $db->prepare("SELECT COUNT(id) FROM filterCaughts WHERE userID = :userID");
$query->execute([':userID' => $gs->getUserID($targetAccountID)]);
$filteredItems = $query->fetchColumn();

$query = $db->prepare("DELETE FROM reports WHERE reportedAcc = :accountID");
$query->execute([':accountID' => $targetAccountID]);

$query = $db->prepare("DELETE FROM filterCaughts WHERE userID = :userID");
$query->execute([':userID' => $gs->getUserID($targetAccountID)]);

echo $reportedItems + $filteredItems;
?>
