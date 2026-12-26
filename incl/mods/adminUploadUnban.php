<?php
chdir(dirname(__FILE__));
require_once "../lib/mainLib.php";
require_once "../lib/GJPCheck.php";
require_once "../lib/exploitPatch.php";

$gs = new mainLib();

$accountID = GJPCheck::getAccountIDOrDie();
if(!$gs->checkPermission($accountID, "dashboardModTools")) exit("-1");

$targetAccountID = ExploitPatch::number($_POST["targetAccountID"]);
$reason = ExploitPatch::rucharclean($_POST["reason"]);

$gs->unbanPerson($banID, $accountID);
$gs->logAction($accountID, 99, $targetAccountID, $reason);

echo 1;
?>