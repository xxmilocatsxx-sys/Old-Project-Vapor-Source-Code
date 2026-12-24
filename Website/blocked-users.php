<?php
session_start();
require_once __DIR__ . '/db.php';
if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || empty($_SESSION['id'])) { header('Location: /login/'); exit; }
function vapor_block_escape($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$myId=(int)$_SESSION['id']; $error=''; $notice='';
if(empty($_SESSION['block_csrf'])) $_SESSION['block_csrf']=bin2hex(random_bytes(32));
if($_SERVER['REQUEST_METHOD']==='POST'){
 $token=(string)($_POST['csrf_token']??''); $target=(int)($_POST['user_id']??0); $action=(string)($_POST['action']??'');
 if(!hash_equals($_SESSION['block_csrf'],$token)) $error='Your session check expired. Reload and try again.';
 elseif($target<1 || $target===$myId || !in_array($action,['block','unblock'],true)) $error='That action is not available.';
 else try {
  $exists=$pdo->prepare('SELECT id FROM users WHERE id=:id LIMIT 1'); $exists->execute([':id'=>$target]);
  if(!$exists->fetchColumn()) $error='That player could not be found.';
  elseif($action==='block'){
   $save=$pdo->prepare('INSERT IGNORE INTO user_blocks (blocker_id, blocked_id) VALUES (:me,:target)'); $save->execute([':me'=>$myId,':target'=>$target]);
   $low=min($myId,$target); $high=max($myId,$target);
   $remove=$pdo->prepare('DELETE FROM friendships WHERE user_low_id=:low AND user_high_id=:high'); $remove->execute([':low'=>$low,':high'=>$high]);
   $notice='Player blocked. Friend requests and messages between you are now disabled.';
  } else {
   $remove=$pdo->prepare('DELETE FROM user_blocks WHERE blocker_id=:me AND blocked_id=:target'); $remove->execute([':me'=>$myId,':target'=>$target]);
   $notice='Player unblocked.';
  }
 } catch(PDOException $e){ error_log('Project Vapor block action error: '.$e->getMessage()); $error='Blocking is waiting for the moderation database setup.'; }
 $_SESSION['block_csrf']=bin2hex(random_bytes(32));
}
$blocked=[];
try{$q=$pdo->prepare('SELECT u.id,u.username,b.created_at FROM user_blocks b JOIN users u ON u.id=b.blocked_id WHERE b.blocker_id=:me ORDER BY u.username');$q->execute([':me'=>$myId]);$blocked=$q->fetchAll(PDO::FETCH_ASSOC);}
catch(PDOException $e){error_log('Project Vapor block list error: '.$e->getMessage());$error='Blocked-player storage is not ready yet.';}
include __DIR__.'/global.php';
?>
<main class="page-shell"><section class="block-heading"><div><p>ACCOUNT SAFETY</p><h1>Blocked players</h1><span>Players you block cannot send you friend requests or private messages.</span></div><a class="button button-outline" href="/friends.php">Friends</a></section>
<?php if($error!==''):?><div class="block-alert" role="alert"><?php echo vapor_block_escape($error);?></div><?php endif;?>
<?php if($notice!==''):?><div class="block-success" role="status"><?php echo vapor_block_escape($notice);?></div><?php endif;?>
<section class="panel blocked-list"><h2>Your blocked list</h2>
<?php if(!$blocked):?><p>No players are blocked.</p><?php else: foreach($blocked as $person):?><div class="blocked-row"><a href="/profile.php?user=<?php echo rawurlencode($person['username']);?>"><?php echo vapor_block_escape($person['username']);?></a><form method="post"><input type="hidden" name="csrf_token" value="<?php echo vapor_block_escape($_SESSION['block_csrf']);?>"><input type="hidden" name="user_id" value="<?php echo (int)$person['id'];?>"><button class="button button-outline" name="action" value="unblock">Unblock</button></form></div><?php endforeach; endif;?></section></main>
<style>
.block-heading{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:18px}.block-heading p{margin:0;color:#1769c2;font-size:12px;font-weight:850;letter-spacing:1.3px}.block-heading h1{margin:3px 0;color:#183b63;font-size:clamp(28px,5vw,36px)}.block-heading span,.blocked-list>p{color:#718198}.blocked-list{padding:20px}.blocked-list h2{margin:0 0 12px;color:#183b63;font-size:20px}.blocked-row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 0;border-top:1px solid #edf1f6}.blocked-row>a{font-weight:800}.blocked-row form{margin:0}.block-alert,.block-success{padding:12px 14px;border-radius:9px;margin:12px 0}.block-alert{background:#fff0f0;color:#9b2e38}.block-success{background:#eaf8ef;color:#216c3d}@media(max-width:550px){.block-heading{align-items:flex-start;flex-direction:column}}
</style><?php include __DIR__.'/footer.php'; ?>