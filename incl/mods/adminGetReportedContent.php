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
$page = ExploitPatch::number($_POST["page"] ?? 0);
$offset = $page*10;
$sort = ExploitPatch::number($_POST["ctype"] ?? 0);
$maxRows = 10;

switch ($sort) {
	case 1: // Uploads
		$sortquery = "AND type IN (1,2,9)";
		break;
	case 2: // Comments
		$sortquery = "AND type IN (3,4,7)";
		break;
	case 3:
		$sortquery = "AND type IN (5,6,8)";
		break;
	default: // All
		$sortquery = "";
		break;
}

$content = $reportstring = "";

$query = $db->prepare("SELECT ID, targetID, type, MAX(timestamp) AS lastReportTime FROM reports WHERE reportedAcc = :accountID AND type != 0 $sortquery GROUP BY targetID, type ORDER BY lastReportTime DESC LIMIT $maxRows OFFSET $offset");
$query->execute([':accountID' => $targetAccountID]);
$result = $query->fetchAll();
$countquery = $db->prepare("SELECT COUNT(DISTINCT targetID, type) FROM reports WHERE reportedAcc = :accountID AND type != 0 $sortquery");
$countquery->execute([':accountID' => $targetAccountID]);
$totalreports = $countquery->fetchColumn();
$remaining = $totalreports - ($offset + $maxRows);
$pageIndicator = ($offset + $maxRows) - $totalreports;

foreach($result as &$report1) {
	if(empty($report1["ID"])) continue;

	$content = ["contentName" => '', "contentID" => $report1["targetID"], "contentCreated" => 0, "extraID" => 0];

	switch($report1["type"]) {
		case 1:
			$content = $db->prepare("SELECT levelName AS contentName, levelID AS contentID, uploadDate AS contentCreated FROM levels WHERE levelID = :targetID");
			$content->execute([':targetID' => $report1["targetID"]]);
			$content = $content->fetch(PDO::FETCH_ASSOC);
			break;
		case 2:
			$content = $db->prepare("SELECT listName AS contentName, listID AS contentID, uploadDate AS contentCreated FROM lists WHERE listID = :targetID");
			$content->execute([':targetID' => $report1["targetID"]]);
			$content = $content->fetch(PDO::FETCH_ASSOC);
			break;
		case 3:
			$content = $db->prepare("SELECT comment AS contentName, commentID AS contentID, timestamp AS contentCreated, levelID AS extraID FROM comments WHERE commentID = :targetID AND cType = 0");
			$content->execute([':targetID' => $report1["targetID"]]);
			$content = $content->fetch(PDO::FETCH_ASSOC);
			break;
		case 4:
			$content = $db->prepare("SELECT comment AS contentName, commentID AS contentID, timestamp AS contentCreated FROM acccomments WHERE commentID = :targetID");
			$content->execute([':targetID' => $report1["targetID"]]);
			$content = $content->fetch(PDO::FETCH_ASSOC);
			break;
		case 5:
			$content = $db->prepare("SELECT body AS contentName, messageID AS contentID, timestamp AS contentCreated FROM messages WHERE messageID = :targetID AND isThreadMessage = 0");
			$content->execute([':targetID' => $report1["targetID"]]);
			$content = $content->fetch(PDO::FETCH_ASSOC);
			break;
		case 6:
			$content = $db->prepare("SELECT comment AS contentName, ID AS contentID, timestamp AS contentCreated FROM friendreqs WHERE ID = :targetID");
			$content->execute([':targetID' => $report1["targetID"]]);
			$content = $content->fetch(PDO::FETCH_ASSOC);
			break;
		case 7:
			$content = $db->prepare("SELECT comment AS contentName, commentID AS contentID, timestamp AS contentCreated, levelID AS extraID FROM comments WHERE commentID = :targetID AND cType = 6");
			$content->execute([':targetID' => $report1["targetID"]]);
			$content = $content->fetch(PDO::FETCH_ASSOC);
			break;
		case 8:
			$content = $db->prepare("SELECT threadName AS contentName, threadID AS contentID, timestamp AS contentCreated FROM threads WHERE threadID = :targetID");
			$content->execute([':targetID' => $report1["targetID"]]);
			$content = $content->fetch(PDO::FETCH_ASSOC);
			break;
		case 9:
		default:
			break;
	}

	if(!$content) {
		$content = ["contentName" => '', "contentID" => $report1["targetID"], "contentCreated" => 0, "extraID" => 0];
	}

	$reporters = $db->prepare("SELECT COUNT(DISTINCT users.extID) FROM reports LEFT JOIN users ON reports.hostname = users.ip WHERE reports.reportedAcc = :accountID AND users.extID >= 1 AND reports.type = :type AND reports.targetID = :targetID");
	$reporters->execute([':accountID' => $targetAccountID, ':type' => $report1["type"], ':targetID' => $report1["targetID"]]);
	$reporters = $reporters->fetchColumn();

	$anon = $db->prepare("SELECT COUNT(DISTINCT users.userID) FROM reports LEFT JOIN users ON reports.hostname = users.ip WHERE reports.reportedAcc = :accountID AND users.extID <= 0 AND reports.type = :type AND reports.targetID = :targetID");
	$anon->execute([':accountID' => $targetAccountID, ':type' => $report1["type"], ':targetID' => $report1["targetID"]]);
	$anon = $anon->fetchColumn();

	if(!in_array($report1["type"], [3,4,7])) $content["contentName"] = ExploitPatch::url_base64_encode($content["contentName"]);

	$isDeleted = empty($content["contentID"]) ? 0 : 1;
	if($isDeleted <= 0) {
		$query = $db->prepare("SELECT value2 FROM actions WHERE type = 13 AND value = :username AND value4 = :commentID");
		$query->execute([':username' => $gs->getAccountName($targetAccountID), ':commentID' => $report1["targetID"]]);
		$content["contentName"] = $query->fetchColumn();
	}

	if($report1["type"] == 2) {
		$content["extraID"] = "-".$content["extraID"];
	}

	$extraID = $content["extraID"] ?? 0;

	$reportstring .= $report1["type"].":".$content["contentID"].":".$extraID.":1:".$anon.":128:".$isDeleted.":".$content["contentName"]. "::" .$content["contentCreated"].":128:".$reporters.":".$gs->makeTime($report1["lastReportTime"]).":128:1:1:1:1:1:1:1:1:1:1:1:1:1:1:1"."|";
}

$reportstring = rtrim($reportstring, "|");

echo "#" . $reportstring . "#".$totalreports.":".$offset.":".$maxRows;