<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/GJPCheck.php";
require_once "../lib/mainLib.php";

$gs = new mainLib();

$accountID = GJPCheck::getAccountIDOrDie();

$mask = ExploitPatch::number($_POST["mask"] ?? "") ?: 65535;
$page = ExploitPatch::number($_POST["page"] ?? "") ?: 0;
$total = ExploitPatch::number($_POST["total"] ?? "") ?: 10;

if ($total < 1) $total = 10;
if ($page < 0) $page = 0;
if ($total > 10000) $total = 10000;
if ($page > 1000) $page = 1000;

$total = (int)$total;
$offset = (int)$page * $total;

$query = $db->prepare("UPDATE IGNORE accounts SET notifsMask = :mask WHERE accountID = :accountID");
$query->execute([":mask" => $mask, ":accountID" => $accountID]);

$types = [];
if ($mask & 3) { $types[] = "type = 2"; $types[] = "type = 3"; $types[] = "type = 10"; } // Daily, Weekly Demon, Friend/followed uploads
if ($mask & 4) $types[] = "type = 11"; // Downloads
if ($mask & 16) $types[] = "type = 13"; // Followers
if ($mask & 32) $types[] = "type = 14"; // Friend accepts
if ($mask & 64) $types[] = "(type = 15 AND value3 BETWEEN 0 AND 4)"; // Friend rates
$types[] = "type = 6"; // Hyped

$where = "accountID = :accountID AND (" . (implode(" OR ", $types) ?: "1 = 0") . ")";

$query = $db->prepare("SELECT COUNT(*) FROM notifications WHERE {$where}");
$query->execute([":accountID" => $accountID]);
$totalNotifications = $query->fetchColumn();

$query = $db->prepare("SELECT notifID, type, value, value2, value3, isNew, timestamp FROM notifications WHERE {$where} ORDER BY timestamp DESC, notifID DESC LIMIT {$total} OFFSET {$offset}");
$query->execute([":accountID" => $accountID]);
$rows = $query->fetchAll();

$notifications = [];
foreach ($rows AS $notif) {
    $title = $description = $emote = $associatedUsername = $achievement = "";
    $associatedAccountID = $hasLevel = $levelID = 0;

    switch ($notif["type"]) {
        case 2: // Daily Level
            $associatedAccountID = $notif["value2"];
            $associatedUsername = $gs->getAccountName($associatedAccountID);
            $title = "Daily Level!";
            $description = "<cg>{$associatedUsername}</c>'s level <cy>{$gs->getLevelName($notif["value"])}</c> is the <cc>Daily Level</c>!";
            $emote = "royal";
            $hasLevel = 1;
            $levelID = $notif["value"];
            break;
        case 3: // Weekly Demon
            $associatedAccountID = $notif["value2"];
            $associatedUsername = $gs->getAccountName($associatedAccountID);
            $title = "Weekly Demon!";
            $description = "<cg>{$associatedUsername}</c>'s level <cy>{$gs->getLevelName($notif["value"])}</c> is the <cr>Weekly Demon</c>!";
            $emote = "extremedemon";
            $hasLevel = 1;
            $levelID = $notif["value"];
            break;
        case 6: // Hyped
            $title = "Hyped!";
            $description = "Your level <cg>{$gs->getLevelName($notif["value"])}</c> was <ct>Hyped</c>!";
            $emote = "hyped";
            $hasLevel = 1;
            $levelID = $notif["value"];
            break;
        case 10: // New Level/List
            $name = $notif["value"] > 0 ? $gs->getLevelName($notif["value"]) : $gs->getListName(-$notif["value"]);

            $associatedAccountID = $notif["value2"];
            $associatedUsername = $gs->getAccountName($associatedAccountID);
            $title = $notif["value"] > 0 ? "New Level!" : "New List!";
            $description = "<cg>{$associatedUsername}</c> uploaded <cy>{$name}</c>!";
            $emote = "cube";
            $hasLevel = $notif["value"] > 0 ? 1 : 2;
            $levelID = $notif["value"] > 0 ? $notif["value"] : -$notif["value"];
            break;
        case 11: // Downloads milestone
            $downloads = number_format($notif["value"]);

            $title = "{$downloads} Downloads!";
            $description = "Your level <cg>{$gs->getLevelName($notif["value2"])}</c> reached <cy>{$downloads}</c> downloads!";
            $emote = "download";
            $hasLevel = 1;
            $levelID = $notif["value2"];
            break;
        case 13: // Followers milestone
            $followers = number_format($notif["value"]);

            $title = $notif["value"] == 1 ? "First Follower!" : "{$followers} Followers!";
            $description = $notif["value"] == 1 ? "Someone is now <cy>following</c> you!" : "You now have <cy>{$followers}</c> followers!";
            $emote = "party";
            $achievement = $notif["value"] == 1 ? "geometry.ach.follower01" : "";
            break;
        case 14: // Friend request accepted
            $title = "New Friend!";
            $description = "<cg>{$gs->getAccountName($notif["value"])}</c> accepted your friend request!";
            $emote = "handshake";
            break;
        case 15: // Friend level rates
            switch ($notif["value3"]) {
                case 0:
                    $rate = "Rated";
                    break;
                case 1:
                    $rate = "Featured";
                    break;
                case 2:
                    $rate = "Epic";
                    break;
                case 3:
                    $rate = "Legendary";
                    break;
                case 4:
                    $rate = "Mythic";
                    break;
                default:
                    continue 3;
            }

            $associatedAccountID = $notif["value2"];
            $associatedUsername = $gs->getAccountName($associatedAccountID);
            $title = "{$rate}!";
            $description = "<cg>{$associatedUsername}</c>'s level <cy>{$gs->getLevelName($notif["value"])}</c> is now <co>{$rate}</c>!";
            $emote = $notif["value3"] != 0 ? strtolower($rate) : "star";
            $hasLevel = 1;
            $levelID = $notif["value"];
            break;
        default:
            continue 2;
    }

    $title = ExploitPatch::url_base64_encode($title);
    $description = ExploitPatch::url_base64_encode($description);

    $notifications[] = "1:{$notif["notifID"]}:2:{$notif["type"]}:3:{$emote}:4:{$title}:5:{$description}:6:{$gs->makeTime($notif["timestamp"])}:7:{$notif["isNew"]}:8:{$hasLevel}:9:{$levelID}:10:{$achievement}:15:{$associatedAccountID}:16:{$associatedUsername}";
}

if ($rows) {
    $ids = array_column($rows, "notifID");
    $placeholders = implode(",", array_fill(0, count($ids), "?"));
    $query = $db->prepare("UPDATE notifications SET isNew = 0 WHERE notifID IN ({$placeholders})");
    $query->execute($ids);
}

echo implode("|", $notifications) . "#" . $totalNotifications . ":" . $offset . ":" . $total;
?>