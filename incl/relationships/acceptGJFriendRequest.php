<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require "../../config/misc.php";
require_once "../lib/GJPCheck.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/mainLib.php";
require_once "../lib/cron.php";
$gs = new mainLib();
if(empty($_POST["requestID"])) exit("-1");
$accountID = GJPCheck::getAccountIDOrDie();
$requestID = ExploitPatch::remove($_POST["requestID"]);

$query = $db->prepare("SELECT accountID, toAccountID FROM friendreqs WHERE ID = :requestID");
$query->execute([':requestID' => $requestID]);
$request = $query->fetch();
if(empty($request)) exit("-1");
$reqAccountID = $request["accountID"];
$toAccountID = $request["toAccountID"];
if($toAccountID != $accountID OR $reqAccountID == $accountID) exit("-1");
$friendsQuery = $db->prepare("SELECT count(*) FROM friendships WHERE (person1 = :person1 AND person2 = :person2) OR (person1 = :person2 AND person2 = :person1)");
$friendsQuery->execute([':person1' => $reqAccountID, ':person2' => $toAccountID]);
if(!$friendsQuery->fetchColumn()) {
	$query = $db->prepare("INSERT INTO friendships (person1, person2, isNew1, isNew2, timestamp) VALUES (:accountID, :targetAccountID, 1, 1, :timestamp)");
	$query->execute([':accountID' => $reqAccountID, ':targetAccountID' => $toAccountID, ":timestamp" => time()]);
	$gs->logAction($accountID, 28, $reqAccountID);
	if($automaticCron) Cron::updateFriendsCount($accountID, false);
}
$query = $db->prepare("DELETE from friendreqs WHERE ID = :requestID LIMIT 1");
$query->execute([':requestID' => $requestID]);
$gs->addNotification($accountID != $toAccountID ? $toAccountID : $reqAccountID, 14, $accountID);
echo "1";
?>