<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require_once "../lib/GJPCheck.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/mainLib.php";
$gs = new mainLib();

$accountID = GJPCheck::getAccountIDOrDie();
$mode = ExploitPatch::number($_POST["mode"]) ?: 0;
$threadID = ExploitPatch::number($_POST["threadID"]) ?: 0;
$value = ExploitPatch::rucharclean(ExploitPatch::url_base64_decode($_POST["value"])) ?: "";

$thread = $gs->getThreadByID($threadID);
if(!$thread && $mode != 1 && $mode != 3) exit("-1");

switch($mode) {
	case 1:
		$threadIDsArray = $threadID ? [$threadID] : array_filter(explode(",", ExploitPatch::numbercolon($value)));
		$clearThreadHistory = false;
		
		foreach($threadIDsArray AS &$clearThreadID)
			if($gs->clearThreadHistory($accountID, $gs->getThreadByID($clearThreadID))) $clearThreadHistory = true;
		
		if($clearThreadHistory) exit("1");
		
		break;
	case 2:
		$value = ExploitPatch::url_base64_encode(ExploitPatch::translit($value));
		
		$renameThread = $gs->changeThreadName($accountID, $thread, $value);
		if($renameThread) exit("1");
		
		break;
	case 3:
		$value = ExploitPatch::numbercolon($value);
		
		$markThreadsAsRead = $gs->markThreadsAsRead($accountID, $value);
		if($markThreadsAsRead) exit("1");
		
		break;
	case 4:
		if($thread["isDMThread"] || !in_array($accountID, explode(",", $thread["threadMembers"]))) break;
		$value = ExploitPatch::numbercolon($value);
		
		$inviteMembers = $gs->inviteMembersToThread($accountID, $threadID, $value);
		if($inviteMembers) exit("1");
		
		break;
	case 5:
		$leaveThread = $gs->leaveThread($accountID, $thread);
		if($leaveThread) exit("1");
		
		break;
	case 6:
		$value = ExploitPatch::number($value);
		
		$kickMember = $gs->kickMemberFromThread($accountID, $thread, $value);
		if($kickMember) exit("1");
		
		break;
	case 7:
		$value = ExploitPatch::number($value);
		
		$transferOwnership = $gs->transferThreadOwnership($accountID, $thread, $value);
		if($transferOwnership) exit("1");
		
		break;
	case 8:
		$acceptInvite = $gs->acceptThreadInvite($accountID, $thread);
		if($acceptInvite) exit("1");
		
		break;
	case 9:
		$ignoreInvite = $gs->ignoreThreadInvite($accountID, $thread);
		if($ignoreInvite) exit("1");
		
		break;
	case 10:
		$value = $value == 1 ? 1 : 0;
		
		$setThreadMute = $gs->setThreadMute($accountID, $thread, $value);
		if($setThreadMute) exit("1");
		
		break;
	case 11:
		$value = ExploitPatch::number($value);
		
		$takeBackInvite = $gs->takeBackThreadInvite($accountID, $thread, $value);
		if($takeBackInvite) exit("1");
		
		break;
	case 12:
		$value = ExploitPatch::number($value);
		
		$deleteThreadMessage = $gs->deleteThreadMessage($accountID, $thread, $value);
		if($deleteThreadMessage) exit("1");
		
		break;
	case 13:
		$value = $value == 1 ? 1 : 0;
		
		$setThreadInvitePermissions = $gs->setThreadInvitePermissions($accountID, $thread, $value);
		if($setThreadInvitePermissions) exit("1");
		
		break;
	case 14:
		$value = ExploitPatch::url_base64_encode($value, 300);
		
		$changeThreadDescription = $gs->changeThreadDescription($accountID, $thread, $value);
		if($changeThreadDescription) exit("1");
		
		break;
	case 15:
		$value = $value == 1 ? 1 : 0;
		
		$setThreadPin = $gs->setThreadPin($accountID, $thread, $value);
		if($setThreadPin) exit("1");
		
		break;
	case 16:
		$value = ExploitPatch::charclean(ExploitPatch::url_base64_decode($_POST["value"]), 50);
		$ignoreInvite = $gs->changeThreadIcon($accountID, $thread, $value);
		if($ignoreInvite) exit("1");
		
		break;
	case 18:
		if($thread && in_array($accountID, explode(",", $thread["threadMembers"]))) break;
		$gs->removeThreadFromAccounts($threadID, [$accountID]);
		exit("1");
}

exit("-1");
?>