<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require "../../config/misc.php";
require_once "../lib/GJPCheck.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/mainLib.php";
require_once "../lib/cron.php";

$gs = new mainLib();

if (empty($_POST["targetAccountID"])) exit("-1");

$accountID = GJPCheck::getAccountIDOrDie();
$targetAccountID = ExploitPatch::remove($_POST["targetAccountID"]);

if(!$targetAccountID || $accountID == $targetAccountID) exit("-1");

$query = $db->prepare("INSERT IGNORE INTO follows (person1, person2, timestamp) VALUES (:accountID, :targetAccountID, :timestamp)");
$query->execute([':accountID' => $accountID, ':targetAccountID' => $targetAccountID, ':timestamp' => time()]);

if($query->rowCount() > 0) {
    $query = $db->prepare("UPDATE accounts SET followersCount = followersCount + 1 WHERE accountID = :targetAccountID");
    $query->execute([':targetAccountID' => $targetAccountID]);

    if (!$onlyRegisterNotificationsIn22091 || ($_POST["gameVersion"] >= 22 && $_POST["binaryVersion"] >= 51)) {
        $query = $db->prepare("SELECT followersCount FROM accounts WHERE accountID = :targetAccountID");
        $query->execute([":targetAccountID" => $targetAccountID]);
        $followers = $query->fetchColumn();

        if (in_array($followers, [1, 10, 100, 500, 1000, 5000, 10000])) $gs->addNotification($targetAccountID, 13, $followers);
    }

    if ($automaticCron) Cron::updateFriendsCount($accountID, false);
    $gs->logAction($accountID, 80, $targetAccountID);
}

echo 1;