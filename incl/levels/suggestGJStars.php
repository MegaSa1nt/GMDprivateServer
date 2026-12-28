<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require_once "../lib/GJPCheck.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/mainLib.php";
require_once "../../config/misc.php";
$gs = new mainLib();
$stars = ExploitPatch::remove($_POST["stars"]);
$feature = ExploitPatch::remove($_POST["feature"]);
$levelID = ExploitPatch::remove($_POST["levelID"]);
$accountID = GJPCheck::getAccountIDOrDie();
$difficulty = $gs->getDiffFromStars($stars);
if($gs->checkPermission($accountID, "actionRateStars")) {
	$gs->featureLevel($accountID, $levelID, $feature);
	$gs->verifyCoinsLevel($accountID, $levelID, 1);
	$gs->rateLevel($accountID, $levelID, $stars, $difficulty["diff"], $difficulty["auto"], $difficulty["demon"]);
	
	if (!$onlyRegisterNotificationsIn22091 || ($_POST["gameVersion"] >= 22 && $_POST["binaryVersion"] >= 51)) {
		$levelAuthor = $gs->getLevelAuthor($levelID);

		foreach ($gs->getFriends($levelAuthor) AS $follower)
			$gs->addNotification($follower, 15, $levelID, $levelAuthor, $feature);
	}

	exit('1');
} elseif($gs->checkPermission($accountID, "actionSuggestRating")) {
	$gs->suggestLevel($accountID, $levelID, $difficulty["diff"], $stars, $feature, $difficulty["auto"], $difficulty["demon"]);
	exit('1');
} else exit('-2');
?>