<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require_once "../lib/GJPCheck.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/XORCipher.php";
require_once "../lib/mainLib.php";

$gs = new mainLib();

$accountID = GJPCheck::getAccountIDOrDie();
$threadID = ExploitPatch::number($_POST["threadID"] ?? "") ?: 0;
$searchQuery = ExploitPatch::charclean(ExploitPatch::url_base64_decode($_POST["query"] ?? ""));
$beforeID = ExploitPatch::number($_POST["beforeID"] ?? "") ?: 0;

$thread = $gs->getThreadByID($threadID);
if (!$thread) exit("##P##t=" . ExploitPatch::url_base64_encode("Unknown thread") . ":b=" . ExploitPatch::url_base64_encode("This thread does not exist.") . "##P##-1");

$threadMembersIDsArray = explode(",", $thread["threadMembers"]);
if (!in_array($accountID, $threadMembersIDsArray)) exit("##P##t=" . ExploitPatch::url_base64_encode("Forbidden") . ":b=".ExploitPatch::url_base64_encode("You are not member of this thread.") . "##P##-1");

if ($thread["isDMThread"]) {
	$isPendingThread = $thread["threadMembers"] == $accountID;
	if (!$isPendingThread) {
		$threadReceiver = $threadMembersIDsArray[0] == $accountID ? $threadMembersIDsArray[1] : $threadMembersIDsArray[0];
	} else $threadReceiver = $thread["invitedUsers"];

	$sql = "SELECT * FROM messages WHERE ((((accID = :accountID AND toAccountID = :receiver) OR (accID = :receiver AND toAccountID = :accountID)) AND isThreadMessage = 0) OR (toAccountID = :threadID AND isThreadMessage = 1))";
	$params = [":threadID" => $threadID, ":accountID" => $accountID, ":receiver" => $threadReceiver];
} else {
	$sql = "SELECT * FROM messages WHERE toAccountID = :threadID AND isThreadMessage = 1";
	$params = [":threadID" => $threadID];
}

$clearEvent = $db->prepare("SELECT max(value) AS clearedMessageID FROM threadevents WHERE type = 4 AND threadID = :threadID".($thread["isDMThread"] ? " AND accountID = ".$accountID : ""));
$clearEvent->execute([":threadID" => $threadID]);
$clearedMessageID = $clearEvent->fetchColumn();

if ($clearedMessageID > 0) {
    $sql .= " AND messageID > :clearedMessageID";
    $params[":clearedMessageID"] = $clearedMessageID;
}
if ($beforeID > 0) {
    $sql .= " AND messageID < :beforeID";
    $params[":beforeID"] = $beforeID;
}
$sql .= " ORDER BY messageID DESC";

$messages = $db->prepare($sql);
$messages->execute($params);
$messages = $messages->fetchAll();

$matchesArray = $usersArray = [];

foreach ($messages AS $message) {
	if ($message["isDeleted"] && $message["accID"] != $accountID) continue;

	$messageContent = XORCipher::cipher(ExploitPatch::url_base64_decode($message["body"]), 14251);

	if (empty($message["accID"])) {
		$messageContentArray = explode(",", $messageContent);
		$usersToGet = [];

		if (!isset($usersArray[$messageContentArray[1]])) $usersToGet[] = $messageContentArray[1];
		if (isset($messageContentArray[3]) && !isset($usersArray[$messageContentArray[3]])) $usersToGet[] = $messageContentArray[3];

		if (!empty($usersToGet)) {
			$users = $db->prepare("SELECT * FROM users WHERE extID IN (".implode(",", $usersToGet).")");
			$users->execute();
			foreach($users->fetchAll() AS &$user) $usersArray[$user["extID"]] = $user;
		}

		$messageContentArray[2] = $usersArray[$messageContentArray[1]]["userName"] ?? "Undefined";
		if (isset($messageContentArray[3])) $messageContentArray[4] = $usersArray[$messageContentArray[3]]["userName"] ?? "Undefined";
		$messageContent = implode(",", $messageContentArray);
	}

	if ($searchQuery !== "" && stripos($messageContent, $searchQuery) === false) continue;

	$matchesArray[] = implode(":", [
		$message["messageID"],
		$message["accID"],
		ExploitPatch::url_base64_encode($messageContent),
		$message["timestamp"],
		$message["isDeleted"]
	]);
}

if(empty($matchesArray)) exit("none#0");

$totalMatches = count($matchesArray);
$page = array_slice($matchesArray, 0, 20);
$pages = max(0, (int)ceil($totalMatches / 20) - 1);
exit(implode("|", $page)."#" . $pages);
?>