<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require_once "../lib/GJPCheck.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/mainLib.php";
require_once "../lib/commands.php";
require_once "../lib/automod.php";
require_once "../../config/misc.php";
require_once "../../config/security.php";
$gs = new mainLib();
if(Automod::isAccountsDisabled(1)) exit(($_POST['gameVersion'] > 20 ? 'temp_0_Account posting is currently disabled!' : '-1'));
$userName = ExploitPatch::remove($_POST["userName"]);
$comment = ExploitPatch::remove($_POST["comment"]);
$commentLength = ($gameVersion >= 20) ? mb_strlen(ExploitPatch::url_base64_decode($comment)) : mb_strlen($comment);
if($enableCommentLengthLimiter && $commentLength > $maxAccountCommentLength) exit("temp_0_You cannot post account comments above $maxAccountCommentLength characters! (Your's ".$commentLength.")");
$accountID = GJPCheck::getAccountIDOrDie();
$userID = $gs->getUserID($accountID, $userName);
$uploadDate = time();
$decodecomment = ExploitPatch::url_base64_decode($comment);
$blocked = false;
if($filterBlockedText >= 1) {
	$blockedTextList = array_map('strtolower', $blockedText);
	switch($filterBlockedText) {
		case 1:
			if(in_array(strtolower($decodecomment), $blockedText)) {
				$blocked = true;
				$query = $db->prepare("INSERT INTO filterCaughts (userID, content, timestamp) VALUES (:userID, :comment, :now)");
				$query->execute([':userID' => $userID, ':comment' => $decodecomment, ':now' => time()]);
			}
			break;
		case 2:
			foreach($blockedTextList as $blockedText1) {
				if(!empty($blockedText1) && mb_strpos(strtolower($decodecomment), $blockedText1) !== false) {			
					$blocked = true;
					$query = $db->prepare("INSERT INTO filterCaughts (userID, content, timestamp) VALUES (:userID, :comment, :now)");
					$query->execute([':userID' => $userID, ':comment' => $decodecomment, ':now' => time()]);
				}
			}
	}

	if($blocked && !empty($accountID)) {
		$query = $db->prepare("SELECT queueMuted FROM accounts WHERE accountID = :accountID");
		$query->execute([':accountID' => $accountID]);
		if(!empty($query->fetchColumn())) exit("1");
		
		$query = $db->prepare("SELECT COUNT(id) FROM filterCaughts WHERE userID = :userID");
		$query->execute([':userID' => $userID]);
		$pts = $query->fetchColumn();
		$query = $db->prepare("SELECT caseID FROM cases WHERE accountID = :accountID");
		$query->execute([':accountID' => $accountID]);
		if(empty($query->fetchColumn())) {
			// TODO: AD Spam and Predator flag types
			if($pts >= 9) {
				$query = $db->prepare("INSERT INTO cases (accountID, points, flagType, flagCount, score, timestamp) VALUES (:accountID, :pts, 0, :fCount, :score, :now)");
				$query->execute([':accountID' => $accountID, ':pts' => $pts, ':fCount' => $pts, ':score' => $pts / 3, ':now' => time()]);
			}
		} else {
			$query = $db->prepare("UPDATE cases SET points = points + 1, flagType = 0, flagCount = flagCount + 1, score = points / 3 WHERE accountID = :accountID");
			$query->execute([':accountID' => $accountID]);
		}
	}
}
if($accountID != "" AND $comment != "" AND !$blocked) {
	if(Commands::doProfileCommands($accountID, $decodecomment)) exit("-1");
	$checkCommentBan = $gs->getPersonBan($accountID, $userID, 3);
	if($checkCommentBan) ($_POST['gameVersion'] > 20 ? exit("temp_".($checkCommentBan['expires'] - time())."_".ExploitPatch::translit(ExploitPatch::url_base64_decode($checkCommentBan['reason']))) : exit('-10'));
	$query = $db->prepare("INSERT INTO acccomments (userName, comment, userID, timeStamp) VALUES (:userName, :comment, :userID, :uploadDate)");
	$query->execute([':userName' => $userName, ':comment' => $comment, ':userID' => $userID, ':uploadDate' => $uploadDate]);
	Automod::checkAccountPostsSpamming($userID);
	$gs->logAction($accountID, 14, $userName, $comment, $db->lastInsertId());
	echo 1;
} else echo -1;
?>