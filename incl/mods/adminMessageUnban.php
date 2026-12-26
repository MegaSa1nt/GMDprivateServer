<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require_once "../lib/mainLib.php";
require_once "../lib/GJPCheck.php";
require_once "../lib/exploitPatch.php";
$gs = new mainLib();

$accountID = GJPCheck::getAccountIDOrDie();

if(!$gs->checkPermission($accountID, "dashboardModTools")) exit("-1");

$targetAccountID = ExploitPatch::number($_POST["targetAccountID"]);
$reason = ExploitPatch::rucharclean($_POST["reason"]);

$query = $db->prepare("SELECT banID FROM bans WHERE person = :accountID AND isActive = 1 AND banType = 5 AND personType = 0");
$query->execute([':accountID' => $targetAccountID]);
$banID = $query->fetchColumn();

if(empty($banID)) exit("1");

$gs->unbanPerson($banID, $accountID, $reason);
echo 1;
?>