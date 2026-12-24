<?php
session_start();
if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || empty($_SESSION['id'])) {
    header('Location: /login/');
    exit;
}
require_once __DIR__ . '/db.php';
function vapor_inventory_escape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$userId=(int)$_SESSION['id'];
$errorMessage=''; $successMessage='';
if (empty($_SESSION['inventory_csrf'])) $_SESSION['inventory_csrf']=bin2hex(random_bytes(32));
$csrfToken=$_SESSION['inventory_csrf'];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $token=(string)($_POST['csrf_token']??'');
    if (!hash_equals($csrfToken,$token)) {
        $errorMessage='Your session check expired. Reload and try again.';
    } else {
        $action=(string)($_POST['action']??'');
        $itemId=filter_var($_POST['item_id']??null,FILTER_VALIDATE_INT);
        if (!$itemId || !in_array($action,['equip','unequip'],true)) {
            $errorMessage='That inventory action is not valid.';
        } else {
            try {
                if ($action==='equip') {
                    $owned=$pdo->prepare('SELECT c.slot_name FROM user_avatar_inventory i JOIN avatar_catalog_items c ON c.id=i.item_id WHERE i.user_id=:user_id AND i.item_id=:item_id AND c.is_active=1 LIMIT 1');
                    $owned->execute([':user_id'=>$userId,':item_id'=>$itemId]);
                    $slot=$owned->fetchColumn();
                    if (!$slot) {
                        $errorMessage='You do not own that item.';
                    } else {
                        $equip=$pdo->prepare('INSERT INTO avatar_equipped_items (user_id,slot_name,item_id) VALUES (:user_id,:slot,:item_id) ON DUPLICATE KEY UPDATE item_id=VALUES(item_id)');
                        $equip->execute([':user_id'=>$userId,':slot'=>$slot,':item_id'=>$itemId]);
                        $successMessage='Item equipped.';
                    }
                } else {
                    $remove=$pdo->prepare('DELETE FROM avatar_equipped_items WHERE user_id=:user_id AND item_id=:item_id');
                    $remove->execute([':user_id'=>$userId,':item_id'=>$itemId]);
                    $successMessage='Item unequipped.';
                }
            } catch (PDOException $e) {
                error_log('Project Vapor inventory action error: '.$e->getMessage());
                $errorMessage='Inventory storage is not ready. Run SQL/avatar_inventory_system.sql and reload.';
            }
        }
    }
}

try {
    $stmt=$pdo->prepare('SELECT c.id,c.item_name,c.item_type,c.slot_name,c.icon_text,i.acquired_at,
      CASE WHEN e.item_id IS NULL THEN 0 ELSE 1 END AS is_equipped
      FROM user_avatar_inventory i
      JOIN avatar_catalog_items c ON c.id=i.item_id
      LEFT JOIN avatar_equipped_items e ON e.user_id=i.user_id AND e.item_id=i.item_id
      WHERE i.user_id=:user_id AND c.is_active=1
      ORDER BY c.item_type,c.item_name');
    $stmt->execute([':user_id'=>$userId]);
    $items=$stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Project Vapor inventory load error: '.$e->getMessage());
    $items=[];
    $errorMessage='Inventory storage is not ready. Run SQL/avatar_inventory_system.sql, then reload.';
}
include __DIR__.'/global.php';
?>
<main class="page-shell">
  <section class="inventory-heading">
    <div><p class="eyebrow">YOUR COLLECTION</p><h1>My Inventory</h1><p>Everything you have collected for your avatar, all in one place.</p></div>
    <div class="inventory-actions"><a class="button button-primary" href="/avatar-shop.php">Visit Avatar Shop</a><a class="button button-outline" href="/avatar.php">Edit Avatar</a></div>
  </section>
  <?php if ($errorMessage!==''): ?><div class="inventory-notice error" role="alert"><?php echo vapor_inventory_escape($errorMessage); ?></div><?php endif; ?>
  <?php if ($successMessage!==''): ?><div class="inventory-notice success" role="status"><?php echo vapor_inventory_escape($successMessage); ?></div><?php endif; ?>
  <div class="inventory-summary panel"><strong><?php echo count($items); ?></strong><span><?php echo count($items)===1?'item':'items'; ?> owned</span></div>
  <?php if ($items): ?>
    <section class="inventory-grid" aria-label="Your owned avatar items">
      <?php foreach ($items as $item): ?>
        <article class="inventory-item panel">
          <div class="inventory-icon" aria-hidden="true"><?php echo vapor_inventory_escape($item['icon_text']); ?></div>
          <div class="inventory-type"><?php echo vapor_inventory_escape($item['item_type']); ?> · <?php echo vapor_inventory_escape($item['slot_name']); ?></div>
          <h2><?php echo vapor_inventory_escape($item['item_name']); ?></h2>
          <?php if ((int)$item['is_equipped']===1): ?>
            <span class="inventory-equipped">Equipped</span>
            <form method="post"><input type="hidden" name="csrf_token" value="<?php echo vapor_inventory_escape($csrfToken); ?>"><input type="hidden" name="item_id" value="<?php echo (int)$item['id']; ?>"><input type="hidden" name="action" value="unequip"><button class="button button-outline" type="submit">Unequip</button></form>
          <?php else: ?>
            <span class="inventory-owned">Owned</span>
            <form method="post"><input type="hidden" name="csrf_token" value="<?php echo vapor_inventory_escape($csrfToken); ?>"><input type="hidden" name="item_id" value="<?php echo (int)$item['id']; ?>"><input type="hidden" name="action" value="equip"><button class="button button-primary" type="submit">Equip</button></form>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </section>
  <?php else: ?>
    <section class="inventory-empty panel"><div class="empty-icon" aria-hidden="true">🎒</div><h2>Your inventory is empty</h2><p>Visit the Avatar Shop to collect your first free accessory.</p><a class="button button-primary" href="/avatar-shop.php">Explore Avatar Shop</a></section>
  <?php endif; ?>
</main>
<style>
.inventory-heading{display:flex;justify-content:space-between;align-items:center;gap:18px;margin-bottom:18px}.inventory-heading h1{margin:0;color:#183b63;font-size:clamp(28px,5vw,38px)}.inventory-heading p{color:#65758b;margin:5px 0 0}.inventory-heading .eyebrow{font-size:12px;letter-spacing:1.4px;font-weight:850;color:#1769c2;margin:0}.inventory-actions{display:flex;gap:9px;flex-wrap:wrap}.inventory-summary{display:inline-flex;align-items:center;gap:8px;padding:10px 15px;margin-bottom:16px;color:#62738a}.inventory-summary strong{font-size:22px;color:#1b4f85}.inventory-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px}.inventory-item{padding:16px;display:flex;flex-direction:column;align-items:flex-start;min-width:0}.inventory-icon{width:100%;height:122px;border-radius:10px;background:linear-gradient(135deg,#eaf4ff,#d7e8fa);display:grid;place-items:center;font-size:52px}.inventory-type{font-size:12px;text-transform:uppercase;letter-spacing:.6px;color:#6a7d95;font-weight:800;margin-top:13px}.inventory-item h2{font-size:17px;color:#203b5b;margin:5px 0 10px}.inventory-item form{width:100%;margin-top:auto}.inventory-item button{width:100%;font:inherit;cursor:pointer}.inventory-equipped,.inventory-owned{display:inline-block;font-size:12px;font-weight:800;margin:0 0 10px}.inventory-equipped{color:#18834a}.inventory-owned{color:#687b93}.inventory-notice{padding:13px 15px;border-radius:9px;margin:0 0 15px;font-weight:650}.inventory-notice.error{background:#fff0ef;color:#9d302b}.inventory-notice.success{background:#eaf8ef;color:#17683a}.inventory-empty{text-align:center;padding:42px 20px}.empty-icon{font-size:44px}.inventory-empty h2{color:#203b5b;margin:8px 0}.inventory-empty p{color:#65758b;margin:0 0 18px}@media(max-width:850px){.inventory-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:520px){.inventory-heading{align-items:flex-start;flex-direction:column}.inventory-actions{width:100%}.inventory-actions .button{flex:1}.inventory-grid{gap:10px}.inventory-item{padding:11px}.inventory-icon{height:100px;font-size:43px}.inventory-item h2{font-size:15px}}
</style>
<?php include __DIR__.'/footer.php'; ?>
