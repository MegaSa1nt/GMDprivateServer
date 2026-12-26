<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require_once "../lib/mainLib.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/GJPCheck.php";
$gs = new mainlib();

$accountID = GJPCheck::getAccountIDOrDie();

if(!$gs->checkPermission($accountID, "dashboardModTools")) exit("-1");

$targetAccountID = ExploitPatch::number($_POST["targetAccountID"]);
$reason = ExploitPatch::rucharclean($_POST["reason"] ?? "");

$query = $db->prepare("UPDATE accounts SET queueMuted = 0 WHERE accountID = :targetAcc");
$query->execute([':targetAcc' => $targetAccountID]);

$query = $db->prepare("INSERT INTO modactions (type, value, timestamp, value2, value3) VALUES (46, :modID, :now, :reason, :targetAcc)");
$query->execute([':modID' => $accountID, ':now' => time(), ':reason' => $reason, ':targetAcc' => $targetAccountID]);
echo 1;
?>