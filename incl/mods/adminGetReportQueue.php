<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require_once "../lib/mainLib.php";
require_once "../lib/GJPCheck.php";
require_once "../lib/exploitPatch.php";
$gs = new mainLib();

$accountID = GJPCheck::getAccountIDOrDie();

if(!$gs->checkPermission($accountID, "dashboardModTools")) exit("-1"); // Probably changing the permission

$casestring = "";

$sort = ExploitPatch::number($_POST["sort"] ?? 0);
$mode = ExploitPatch::number($_POST["mode"] ?? 0);
$page = ExploitPatch::number($_POST["page"] ?? 0);
$offset = $page*10;

$maxRows = 10;

switch($sort) {
	case 0: // Most points
		$sortQuery = "ORDER BY cases.points DESC";
		break;
	case 1: // Most recent
		$sortQuery = "ORDER BY cases.timestamp DESC";
		break;
	default:
		break;
}

switch($mode) {
	case 0: // All
	default:
		$modeQuery = "WHERE 1=1"; // Yeah...
		break;
	case 1: // Reported
		$modeQuery = "WHERE cases.score = 0 AND reports.reportedAcc IS NOT NULL";
		break;
	case 2: // Flagged
		$modeQuery = "WHERE cases.score >= 1";
		break;
}

// Actual query execution (Original comment by getGJLevels.php)

$querybase = "FROM cases LEFT JOIN reports ON cases.accountID = reports.reportedAcc INNER JOIN accounts ON cases.accountID = accounts.accountID $modeQuery AND cases.closed = 0 AND accounts.queueMuted = 0";
$query = "SELECT cases.*, COUNT(DISTINCT reports.targetID, reports.type) AS items, GROUP_CONCAT(reports.reasons) AS allReasons $querybase";
$query .= " GROUP BY cases.caseID $sortQuery LIMIT $maxRows OFFSET $offset";
$countquery = $db->prepare("SELECT COUNT(DISTINCT cases.caseID) $querybase");
$countquery->execute();
$query = $db->prepare($query);
$query->execute();
$result = $query->fetchAll();
$totalrows = $countquery->fetchColumn();
foreach($result as &$case1) {
	if(empty($case1["caseID"])) continue;

	$query = $db->prepare("SELECT COUNT(DISTINCT users.extID) FROM users INNER JOIN reports ON users.ip = reports.hostname WHERE users.extID > 0 AND reports.reportedAcc = :reportedAcc");
	$query->execute([':reportedAcc' => $case1["accountID"]]);
	$reporters = $query->fetchColumn();

	$query = $db->prepare("SELECT COUNT(DISTINCT hostname) FROM reports WHERE reportedAcc = :reportedAcc AND hostname NOT IN (SELECT ip FROM users WHERE extID > 0)");
	$query->execute([':reportedAcc' => $case1["accountID"]]);
	$areporters = $query->fetchColumn();

	$query = $db->prepare("SELECT COUNT(id) FROM reports WHERE targetID = :reportedAcc AND type = 0");
	$query->execute([':reportedAcc' => $case1["accountID"]]);
	$directReports = $query->fetchColumn();

	$reasonsArray = explode(',', (string)$case1["allReasons"]);
	$countReason = array_count_values($reasonsArray);
	arsort($countReason);
	$topReason = array_key_first($countReason);

	if(empty($case1["viewedBy"])) $case1["viewedBy"] = "";
	$viewAge = !empty($case1["viewedBy"]) ? $gs->makeTime($case1["viewedAt"]) : "";
	if($case1["viewedAt"] < time() - 3600) {
		$viewAge = "";
		$case1["viewedBy"] = "";
	}

	$casestring .= $case1["accountID"].":".ExploitPatch::url_base64_encode($gs->getAccountName($case1["accountID"])).":".$case1["items"].":4:".$areporters.":".$topReason.":7:".$gs->makeTime($case1["timestamp"]).":".$directReports.":".$case1["viewedBy"].":".ExploitPatch::url_base64_encode($gs->getAccountName($case1["viewedBy"])).":".$viewAge.":".$case1["score"].":".$case1["flagType"].":15:16:".$case1["flagCount"].":18:".$case1["points"].":".$reporters."|";
}

$casestring = substr($casestring, 0, -1);
echo $casestring."#";
echo $totalrows.":".$offset.":".$maxRows;
?>