<?php
chdir(dirname(__FILE__));
require_once "../lib/mainLib.php";
require_once "../lib/GJPCheck.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/connection.php";

$gs = new mainLib();

$levelID = ExploitPatch::number($_POST["levelID"] ?? "");
$levelVersion = ExploitPatch::number($_POST["levelVersion"] ?? "") ?: 0;
if (empty($levelID)) exit("-1");

echo $gs->getLevelDeathData($levelID, $levelVersion);
?>