<?php
session_start();
if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || empty($_SESSION['id'])) {
    header('Location: /login/');
    exit;
}
require_once __DIR__ . '/db.php';
function vapor_shop_escape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$userId=(int)$_SESSION['id'];
$errorMessage=''; $successMessage='';
if (empty($_SESSION['shop_csrf'])) $_SESSION['shop_csrf']=bin2hex(random_bytes(32));
$csrfToken=$_SESSION['shop_csrf'];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $token=(string)($_POST['csrf_token']??'');
    if (!hash_equals($csrfToken,$token)) {
        $errorMessage='Your session check expired. Reload and try again.';
    } else {
        $action=(string)($_POST['action']??'');
        $itemId=filter_var($_POST['item_id']??null,FILTER_VALIDATE_INT);
        try {
            if ($action==='buy' && $itemId) {
                $item=$pdo->prepare('SELECT id,is_free,is_active FROM avatar_catalog_items WHERE id=:item_id LIMIT 1');
                $item->execute([':item_id'=>$itemId]); $row=$item->fetch(PDO::FETCH_ASSOC);
                if (!$row || (int)$row['is_active']!==1 || (int)$row['is_free']!==1) {
                    $errorMessage='That item is not available as a free item.';
                } else {
                    $add=$pdo->prepare('INSERT IGNORE INTO user_avatar_inventory (user_id,item_id) VALUES (:user_id,:item_id)');
                    $add->execute([':user_id'=>$userId,':item_id'=>$itemId]);
                    $successMessage='Item added to your inventory.';
                }
            } elseif ($action==='equip' && $itemId) {
                $owned=$pdo->prepare('SELECT c.slot_name FROM user_avatar_inventory i JOIN avatar_catalog_items c ON c.id=i.item_id WHERE i.user_id=:user_id AND i.item_id=:item_id AND c.is_active=1 LIMIT 1');
                $owned->execute([':user_id'=>$userId,':item_id'=>$itemId]); $slot=$owned->fetchColumn();
                if (!$slot) {
                    $errorMessage='You need to own that item before equipping it.';
                } else {
                    $equip=$pdo->prepare('INSERT INTO avatar_equipped_items (user_id,slot_name,item_id) VALUES (:user_id,:slot,:item_id) ON DUPLICATE KEY UPDATE item_id=VALUES(item_id)');
                    $equip->execute([':user_id'=>$userId,':slot'=>$slot,':item_id'=>$itemId]);
                    $successMessage='Item equipped!';
                }
            } elseif ($action==='unequip' && $itemId) {
                $remove=$pdo->prepare('DELETE FROM avatar_equipped_items WHERE user_id=:user_id AND item_id=:item_id');
                $remove->execute([':user_id'=>$userId,':item_id'=>$itemId]);
                $successMessage='Item unequipped.';
            } else {
                $errorMessage='That action could not be completed.';
            }
        } catch (PDOException $e) {
            error_log('Project Vapor shop error: '.$e->getMessage());
            $errorMessage='The shop database is not ready. Run SQL/avatar_inventory_system.sql, then reload.';
        }
    }
}

try {
    $items=$pdo->query('SELECT c.id,c.item_name,c.item_type,c.slot_name,c.icon_text,c.is_free,
      CASE WHEN i.user_id IS NULL THEN 0 ELSE 1 END AS is_owned,
      CASE WHEN e.item_id IS NULL THEN 0 ELSE 1 END AS is_equipped
      FROM avatar_catalog_items c
      LEFT JOIN user_avatar_inventory i ON i.item_id=c.id AND i.user_id='.(int)$userId.'
      LEFT JOIN avatar_equipped_items e ON e.item_id=c.id AND e.user_id='.(int)$userId.'
      WHERE c.is_active=1 ORDER BY c.id ASC')->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Project Vapor shop load error: '.$e->getMessage());
    $items=[]; $errorMessage='Shop storage is not ready. Run SQL/avatar_inventory_system.sql, then reload.';
}
include __DIR__.'/global.php';
?>
<main class="page-shell">
  <section class="shop-heading">
    <div><p class="eyebrow">CUSTOMIZE YOUR CHARACTER</p><h1>Avatar Shop</h1><p>Collect classic accessories and equip one item per slot. These starter items are free.</p></div>
    <a class="button button-outline" href="/avatar.php">Open Avatar Editor</a>
  </section>
  <?php if ($errorMessage!==''): ?><div class="shop-notice error" role="alert"><?php echo vapor_shop_escape($errorMessage); ?></div><?php endif; ?>
  <?php if ($successMessage!==''): ?><div class="shop-notice success" role="status"><?php echo vapor_shop_escape($successMessage); ?></div><?php endif; ?>
  <section class="shop-grid" aria-label="Avatar items">
    <?php foreach ($items as $item): ?>
      <article class="shop-item panel">
        <div class="item-icon" aria-hidden="true"><?php echo vapor_shop_escape($item['icon_text']); ?></div>
        <div class="item-type"><?php echo vapor_shop_escape($item['item_type']); ?> · <?php echo vapor_shop_escape($item['slot_name']); ?></div>
        <h2><?php echo vapor_shop_escape($item['item_name']); ?></h2>
        <p class="item-price">FREE</p>
        <?php if ((int)$item['is_equipped']===1): ?>
          <span class="equipped-label">Currently equipped</span>
          <form method="post"><input type="hidden" name="csrf_token" value="<?php echo vapor_shop_escape($csrfToken); ?>"><input type="hidden" name="item_id" value="<?php echo (int)$item['id']; ?>"><input type="hidden" name="action" value="unequip"><button class="button button-outline" type="submit">Unequip</button></form>
        <?php elseif ((int)$item['is_owned']===1): ?>
          <form method="post"><input type="hidden" name="csrf_token" value="<?php echo vapor_shop_escape($csrfToken); ?>"><input type="hidden" name="item_id" value="<?php echo (int)$item['id']; ?>"><input type="hidden" name="action" value="equip"><button class="button button-primary" type="submit">Equip</button></form>
        <?php else: ?>
          <form method="post"><input type="hidden" name="csrf_token" value="<?php echo vapor_shop_escape($csrfToken); ?>"><input type="hidden" name="item_id" value="<?php echo (int)$item['id']; ?>"><input type="hidden" name="action" value="buy"><button class="button button-primary" type="submit">Get item</button></form>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
    <?php if (!$items): ?><div class="panel shop-empty">No items are available yet. Make sure the inventory migration has been run.</div><?php endif; ?>
  </section>
</main>
<style>
.shop-heading{display:flex;justify-content:space-between;align-items:center;gap:18px;margin-bottom:20px}.shop-heading h1{margin:0;color:#183b63;font-size:clamp(28px,5vw,38px)}.shop-heading p{color:#65758b;margin:5px 0 0}.shop-heading .eyebrow{font-size:12px;letter-spacing:1.4px;font-weight:850;color:#1769c2;margin:0}.shop-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}.shop-item{padding:18px;display:flex;flex-direction:column;align-items:flex-start;min-width:0}.item-icon{width:100%;height:130px;border-radius:10px;background:linear-gradient(135deg,#eaf4ff,#d7e8fa);display:grid;place-items:center;font-size:54px}.item-type{font-size:12px;text-transform:uppercase;letter-spacing:.7px;color:#6a7d95;font-weight:800;margin-top:14px}.shop-item h2{font-size:18px;color:#203b5b;margin:5px 0}.item-price{font-size:13px;color:#18834a;font-weight:850;margin:0 0 12px}.shop-item form{width:100%;margin-top:auto}.shop-item button{width:100%;cursor:pointer;font:inherit}.equipped-label{display:block;color:#18834a;font-size:13px;font-weight:800;margin:0 0 9px}.shop-notice{padding:13px 15px;border-radius:9px;margin:0 0 16px;font-weight:650}.shop-notice.error{background:#fff0ef;color:#9d302b}.shop-notice.success{background:#eaf8ef;color:#17683a}.shop-empty{grid-column:1/-1;padding:22px;color:#65758b}@media(max-width:850px){.shop-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:520px){.shop-heading{align-items:flex-start;flex-direction:column}.shop-grid{gap:10px}.shop-item{padding:12px}.item-icon{height:105px;font-size:44px}.shop-item h2{font-size:16px}}
</style>
<?php include __DIR__.'/footer.php'; ?>
