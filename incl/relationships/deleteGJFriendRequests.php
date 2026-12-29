<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require_once "../lib/GJPCheck.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/mainLib.php";
$gs = new mainLib();
$accountID = GJPCheck::getAccountIDOrDie();
$targetAccountID = ExploitPatch::number($_POST["targetAccountID"]);
$accounts = ExploitPatch::numbercolon($_POST["accounts"]);
$isSender = ExploitPatch::number($_POST["isSender"]);

if($targetAccountID == 0) {
	$targetAccountIDs = [];
	if(!empty($accounts)) {
		foreach(explode(",", $accounts) AS $target) {
			$target = ExploitPatch::number($target);
			if($target > 0 && $target != $accountID && !in_array($target, $targetAccountIDs)) $targetAccountIDs[] = $target;
		}
	}
	if(empty($targetAccountIDs)) exit("-1");
} else {
	if($targetAccountID == $accountID) exit("-1");
	$targetAccountIDs = [$targetAccountID];
}

foreach($targetAccountIDs AS $targetAccountID) {
	if($_POST["gameVersion"] >= 22 && $_POST["binaryVersion"] >= 51) {
		if($isSender) {
			$query = $db->prepare("UPDATE friendreqs SET isNew = 2 WHERE accountID = :accountID AND toAccountID = :targetAccountID");
			if($query->execute([':accountID' => $accountID, ':targetAccountID' => $targetAccountID])) $gs->logAction($accountID, 81, $targetAccountID);
		} else {
			$query = $db->prepare("UPDATE friendreqs SET isNew = 2 WHERE toAccountID = :accountID AND accountID = :targetAccountID");
			if($query->execute([':accountID' => $accountID, ':targetAccountID' => $targetAccountID])) $gs->logAction($accountID, 30, $targetAccountID);
		}
	} else {
		$query = $db->prepare("DELETE FROM friendreqs WHERE (accountID = :accountID AND toAccountID = :targetAccountID) OR (toAccountID = :accountID AND accountID = :targetAccountID) LIMIT 1");
		if($query->execute([':accountID' => $accountID, ':targetAccountID' => $targetAccountID])) $gs->logAction($accountID, 30, $targetAccountID);
	}
}

exit("1");