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

if(empty($targetAccountID)) exit("-1");

// Initializing variables (Original comment by getGJLevels.php)

$blockedMonth = $registeredReports = $anonymousReports = $directReports = $topReason = $commentBan = $uploadBan = $messageBan = $trendingState = $caseMode = $caseFlag = $caseScore = $reviewedAt = $reviewType = $viewedAt = 0;
$caseSince = "NA";
$reviewedBy = $viewedBy = "";

$casequery = $db->prepare("SELECT * FROM cases WHERE accountID = :accountID ORDER BY caseID DESC LIMIT 1");
$casequery->execute([':accountID' => $targetAccountID]);
$case = $casequery->fetch(PDO::FETCH_ASSOC);

if($case) {
	if($case["closed"] == 0) {
		$caseMode = 0;
		$caseFlag = $case["flagType"];
		$caseScore = $case["score"];
		$caseSince = $gs->makeTime($case["timestamp"]);
	} else {
		$caseMode = 1;
		$reviewedBy = ExploitPatch::url_base64_encode($gs->getAccountName($case["reviewedBy"]));
		// $reviewedBy = $case["reviewedBy"];
		$reviewerUsername = ExploitPatch::url_base64_encode($gs->getAccountName($case["reviewedBy"]));
		$reviewedAt = $gs->makeTime($case["reviewedAt"]);
		$reviewType = $case["reviewType"];
	}

	if(!empty($case["viewedBy"]) && $case["viewedAt"] >= time() - 3600) {
		$viewedBy = $case["viewedBy"];
		$viewedAt = $gs->makeTime($case["viewedAt"]);
	}

	$viewedQuery = $db->prepare("UPDATE cases SET viewedBy = :modID, viewedAt = :now WHERE accountID = :accountID AND closed = 0 ORDER BY caseID DESC LIMIT 1");
	$viewedQuery->execute([':modID' => $accountID, ':now' => time(), ':accountID' => $targetAccountID]);
}

$accountquery = $db->prepare("SELECT registerDate, queueMuted FROM accounts WHERE accountID = :accountID");
$accountquery->execute([':accountID' => $targetAccountID]);
$accountquery = $accountquery->fetch();

if(!$accountquery) exit("-1");

if($accountquery["queueMuted"] == 1) {
	$qmQuery = $db->prepare("SELECT timestamp FROM modactions WHERE value = :accountID AND type = 45 ORDER BY timestamp DESC LIMIT 1");
	$qmQuery->execute([':accountID' => $targetAccountID]);
	$accountquery["queueMuted"] = $qmQuery->fetchColumn();
} else $accountquery["queueMuted"] = 0;

$reportQuery = $db->prepare("SELECT COUNT(DISTINCT CASE WHEN type != 0 THEN CONCAT(targetID, '-' ,type) END) AS items, GROUP_CONCAT(reasons) AS allReasons FROM reports WHERE reportedAcc = :accountID");
$reportQuery->execute([':accountID' => $targetAccountID]);
$reportQuery = $reportQuery->fetch(PDO::FETCH_ASSOC);

if(!empty($reportQuery["allReasons"])) {
	$registeredReports = $db->prepare("SELECT COUNT(DISTINCT users.extID) FROM reports LEFT JOIN users ON reports.hostname = users.ip WHERE reports.reportedAcc = :accountID AND users.extID > 0");
	$registeredReports->execute([':accountID' => $targetAccountID]);
	$registeredReports = $registeredReports->fetchColumn();

	$anonymousReports = $db->prepare("SELECT COUNT(DISTINCT users.userID) FROM reports LEFT JOIN users ON reports.hostname = users.ip WHERE reports.reportedAcc = :accountID AND users.extID <= 0");
	$anonymousReports->execute([':accountID' => $targetAccountID]);
	$anonymousReports = $anonymousReports->fetchColumn();

	$directReports = $db->prepare("SELECT COUNT(DISTINCT hostname) FROM reports WHERE type = 0 AND targetID = :accountID");
	$directReports->execute([':accountID' => $targetAccountID]);
	$directReports = $directReports->fetchColumn();

	if($reportQuery["allReasons"] !== "") {
		$reasonsArray = explode(',', $reportQuery["allReasons"]);
		$countReason = array_count_values($reasonsArray);
        arsort($countReason);
        $topReason = (int)array_key_first($countReason);
	}
}

$banTypes = [3, 2, 5, 6]; // 3 => Comments; 2 => uploads; 5 => messages; 6 => trending

foreach($banTypes as $banType) {
	$ban = $gs->getBan($targetAccountID, 0, $banType);
	if($ban && $ban["expires"] > time()) {
		$duration = ($ban["expires"] >= 2147483647) ? -1 : ($ban["expires"] - time());
		switch($banType) {
			case 3:
				$commentBan = $duration;
				break;
			case 2:
				$uploadBan = $duration;
				break;
			case 5:
				$messageBan = $duration;
				break;
			case 6:
				$trendingState = 2;
				break;
		}
	}
}

$blockedWeek = $db->prepare("SELECT COUNT(person1) FROM blocks WHERE :now - timestamp <= 86400*7 AND person2 = :accountID");
$blockedWeek->execute([':now' => time(), ':accountID' => $targetAccountID]);
$blockedWeek = $blockedWeek->fetchColumn();


if(empty($blockedWeek)) {
	$blockedWeek = 0;
	$blockedMonth = $db->prepare("SELECT COUNT(person1) FROM blocks WHERE :now - timestamp <= 86400*30 AND person2 = :accountID"); 
	$blockedMonth->execute([':now' => time(), ':accountID' => $targetAccountID]);
	$blockedMonth = $blockedMonth->fetchColumn();
	if(empty($blockedMonth)) {
		$blockedMonth = 0;
	}
}

$filtercount = $db->prepare("SELECT COUNT(*) FROM filterCaughts LEFT JOIN users ON filterCaughts.userID = users.userID WHERE users.userID = :userID");
$filtercount->execute([':userID' => $gs->getUserID($targetAccountID)]);
$filtercount = $filtercount->fetchColumn();

$historycount = 0;

$notescount = $db->prepare("SELECT COUNT(*) FROM comments WHERE cType = 8 AND levelID = :accountID");
$notescount->execute([':accountID' => $targetAccountID]);
$notescount = $notescount->fetchColumn();

if($trendingState == 0) {
	$query = $db->prepare("SELECT isTrendingAllowed FROM users WHERE extID = :accountID");
	$query->execute([':accountID' => $targetAccountID]);
	$trendingState = $query->fetchColumn();
}

echo "1:2:".$caseMode.":".$caseFlag.":".$caseScore.":".$caseSince.":".$reviewedBy.":".$reviewedAt.":".$reviewType.":".$reportQuery["items"].":".$registeredReports.":".$anonymousReports.":".$directReports.":".$topReason.":".$commentBan.":".$uploadBan.":".$messageBan.":".$blockedWeek.":".$blockedMonth.":".$notescount.":".$filtercount.":".$historycount.":::::".$viewedBy.":".ExploitPatch::url_base64_encode($gs->getAccountName($viewedBy)).":".$viewedAt.":0:".$accountquery["registerDate"].":".$trendingState.":0:".$accountquery["queueMuted"]."#1:0:10";
