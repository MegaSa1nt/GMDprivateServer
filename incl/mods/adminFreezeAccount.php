<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require_once "../lib/mainLib.php";
require_once "../lib/GJPCheck.php";
require_once "../lib/exploitPatch.php";
$gs = new mainLib();

$accountID = GJPCheck::getAccountIDOrDie();

if(!$gs->checkPermission($accountID, "dashboardModTools")) exit("-1");

$targetAccountID = ExploitPatch::number($_POST["targetAccountID"] ?? 0);
$mode = ExploitPatch::charclean($_POST["mode"] ?? "");
$durationMins = ExploitPatch::number($_POST["durationMinutes"] ?? 0);
$durationMins = $durationMins*60; // Passes in seconds
$reason = ExploitPatch::rucharclean(ExploitPatch::url_base64_decode($_POST["reason"] ?? ""));
$categories = ExploitPatch::numbercolon($_POST["categories"] ?? "");

if($mode !== "temp" && $mode !== "perm") exit("-1");

// I don't know if using these bans or another type
$gs->banPerson($accountID, $targetAccountID, $reason, $categories, 2, 0, $mode == "perm" ? 2147483647 : time() + $durationMins);
$gs->banPerson($accountID, $targetAccountID, $reason, $categories, 3, 0, $mode == "perm" ? 2147483647 : time() + $durationMins);
$gs->banPerson($accountID, $targetAccountID, $reason, $categories, 5, 0, $mode == "perm" ? 2147483647 : time() + $durationMins);
echo 1;
?>