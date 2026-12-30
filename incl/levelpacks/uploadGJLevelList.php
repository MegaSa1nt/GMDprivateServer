<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require_once "../lib/GJPCheck.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/mainLib.php";
require_once "../../config/misc.php";
$gs = new mainLib();
$accountID = GJPCheck::getAccountIDOrDie();
$listID = ExploitPatch::number($_POST["listID"]);
$listName = !empty(ExploitPatch::remove($_POST["listName"])) ? ExploitPatch::remove($_POST["listName"]) : "Unnamed list";
$listDesc = ExploitPatch::remove($_POST["listDesc"]);
$listLevels = ExploitPatch::numbercolon($_POST["listLevels"]);
if(!preg_match('/^\d+(,\d+)*$/', $listLevels)) exit("-6");
$difficulty = ExploitPatch::number($_POST["difficulty"]);
$listVersion = ExploitPatch::number($_POST["listVersion"]) == 0 ? 1 : ExploitPatch::number($_POST["listVersion"]);
$original = ExploitPatch::number($_POST["original"]);
$unlisted = ExploitPatch::number($_POST["unlisted"]);
$secret = ExploitPatch::remove($_POST["secret"]);
$notify = ExploitPatch::number($_POST["notify"]);

if($secret != "Wmfd2893gb7") exit("-100");
if(count(explode(',', $listLevels)) == 0) exit("-6");
if(!is_numeric($accountID)) exit("-9");

if($listID != 0) {
	$list = $db->prepare('SELECT * FROM lists WHERE listID = :listID AND accountID = :accountID');
	$list->execute([':listID' => $listID, ':accountID' => $accountID]);
	$list = $list->fetch();
	if(!empty($list)) {
		$updateList = $db->prepare('UPDATE lists SET listDesc = :listDesc, listVersion = :listVersion, listlevels = :listlevels, starDifficulty = :difficulty, original = :original, unlisted = :unlisted, updateDate = :timestamp WHERE listID = :listID');
		$updateList->execute([':listID' => $listID, ':listDesc' => $listDesc, ':listVersion' => $listVersion, ':listlevels' => $listLevels, ':difficulty' => $difficulty, ':original' => $original, ':unlisted' => $unlisted, ':timestamp' => time()]);
		$gs->logAction($accountID, 18, $listName, $listLevels, $listID, $difficulty, $unlisted);
		$gs->sendLogsListChangeWebhook($listID, $accountID, $list);
		exit($listID);
	}
}
$list = $db->prepare('INSERT INTO lists (listName, listDesc, listVersion, accountID, listlevels, starDifficulty, original, unlisted, uploadDate) VALUES (:listName, :listDesc, :listVersion, :accountID, :listlevels, :difficulty, :original, :unlisted, :timestamp)');
$list->execute([':listName' => $listName, ':listDesc' => $listDesc, ':listVersion' => $listVersion, ':accountID' => $accountID, ':listlevels' => $listLevels, ':difficulty' => $difficulty, ':original' => $original, ':unlisted' => $unlisted, ':timestamp' => time()]);
$listID = $db->lastInsertId();
$gs->logAction($accountID, 17, $listName, $listLevels, $listID, $difficulty, $unlisted);
$gs->sendLogsListChangeWebhook($listID, $accountID);
if (!$onlyRegisterNotificationsIn22091 || ($_POST["gameVersion"] >= 22 && $_POST["binaryVersion"] >= 51)) {
	switch ($notify) {
		case 3:
			foreach (array_unique(array_merge($gs->getFriends($accountID), $gs->getFollowers($accountID))) AS $notified)
				$gs->addNotification($notified, 10, -$listID, $accountID);
			break;
		case 2:
			foreach ($gs->getFollowers($accountID) AS $follower)
				$gs->addNotification($follower, 10, -$listID, $accountID);
			break;
		case 1:
			foreach ($gs->getFriends($accountID) AS $friend)
				$gs->addNotification($friend, 10, -$listID, $accountID);
			break;
	}
}
echo $listID;
?>