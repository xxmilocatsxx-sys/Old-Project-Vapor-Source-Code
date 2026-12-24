<?php
session_start();
if (empty($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || empty($_SESSION['id'])) {
    header('Location: /login/');
    exit;
}
require_once __DIR__ . '/db.php';
function vapor_avatar_escape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

$skinOptions = ['#F2C9A5'=>'Classic','#E8B58B'=>'Warm','#C9875B'=>'Tan','#8D573B'=>'Brown','#F5D7C2'=>'Light'];
$shirtOptions = ['#2878C8'=>'Blue','#D94B4B'=>'Red','#27965B'=>'Green','#7A55B5'=>'Purple','#252B36'=>'Black','#E5E8ED'=>'White','#E6B93F'=>'Yellow','#F08A35'=>'Orange','#E58AB5'=>'Pink','#26A6A1'=>'Teal','#8A6B4F'=>'Brown','#7D9D42'=>'Olive'];
$pantsOptions = ['#354B70'=>'Navy','#292D35'=>'Black','#6C7787'=>'Gray','#39704A'=>'Green','#8B5A3C'=>'Brown','#B9C8D8'=>'Light blue','#7651A8'=>'Purple','#A94F55'=>'Burgundy','#C28A3D'=>'Sand'];
$faceOptions = ['classic'=>'Smile','chill'=>'Chill','silly_fun'=>'Silly Fun','check_it'=>'Check It','wink'=>'Wink','laugh'=>'Laugh'];
$userId = (int)$_SESSION['id'];
$errorMessage = '';
$successMessage = '';
$look = ['skin_color'=>'#F2C9A5','shirt_color'=>'#2878C8','pants_color'=>'#354B70','face_style'=>'classic'];
$equippedItems = [];

try {
    $stmt = $pdo->prepare('SELECT skin_color, shirt_color, pants_color, face_style FROM avatar_looks WHERE user_id = :user_id LIMIT 1');
    $stmt->execute([':user_id'=>$userId]);
    $saved = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($saved) $look = array_merge($look, $saved);
    if (!isset($faceOptions[$look['face_style']])) $look['face_style'] = 'classic';
} catch (PDOException $e) {
    error_log('Project Vapor avatar load error: '.$e->getMessage());
    $errorMessage = 'Avatar storage is not ready yet. Run SQL/avatar_system.sql in your Project Vapor database, then reload this page.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errorMessage === '') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['avatar_csrf']) || !hash_equals((string)$_SESSION['avatar_csrf'], $token)) {
        $errorMessage = 'Your session check expired. Reload this page and try again.';
    } else {
        $skin=(string)($_POST['skin_color']??''); $shirt=(string)($_POST['shirt_color']??'');
        $pants=(string)($_POST['pants_color']??''); $face=(string)($_POST['face_style']??'');
        if (!isset($skinOptions[$skin],$shirtOptions[$shirt],$pantsOptions[$pants],$faceOptions[$face])) {
            $errorMessage='Choose one of the available avatar options.';
        } else {
            try {
                $save=$pdo->prepare('INSERT INTO avatar_looks (user_id,skin_color,shirt_color,pants_color,face_style) VALUES (:user_id,:skin,:shirt,:pants,:face) ON DUPLICATE KEY UPDATE skin_color=VALUES(skin_color),shirt_color=VALUES(shirt_color),pants_color=VALUES(pants_color),face_style=VALUES(face_style)');
                $save->execute([':user_id'=>$userId,':skin'=>$skin,':shirt'=>$shirt,':pants'=>$pants,':face'=>$face]);
                $look=['skin_color'=>$skin,'shirt_color'=>$shirt,'pants_color'=>$pants,'face_style'=>$face];
                $successMessage='Your avatar has been saved!';
            } catch (PDOException $e) {
                error_log('Project Vapor avatar save error: '.$e->getMessage());
                $errorMessage='We could not save your avatar. Please try again later.';
            }
        }
    }
}
try {
    $equippedStmt=$pdo->prepare('SELECT c.item_code,c.item_name,c.icon_text,c.slot_name FROM avatar_equipped_items e JOIN avatar_catalog_items c ON c.id=e.item_id WHERE e.user_id=:user_id ORDER BY e.slot_name');
    $equippedStmt->execute([':user_id'=>$userId]);
    $equippedItems=$equippedStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Project Vapor equipped item load error: '.$e->getMessage());
}
$_SESSION['avatar_csrf']=bin2hex(random_bytes(32));
$csrfToken=$_SESSION['avatar_csrf'];
include __DIR__.'/global.php';
?>
<main class="page-shell">
  <section class="avatar-heading">
    <div><p class="eyebrow">YOUR LOOK</p><h1>Avatar Editor</h1><p>Build your classic block-style character. Your choices are saved to your account.</p></div>
    <div class="avatar-heading-actions"><a class="button button-primary" href="/avatar-shop.php">Browse Avatar Shop</a><a class="button button-outline" href="/profile.php">Back to profile</a></div>
  </section>
  <?php if ($errorMessage!==''): ?><div class="notice notice-error" role="alert"><?php echo vapor_avatar_escape($errorMessage); ?></div><?php endif; ?>
  <?php if ($successMessage!==''): ?><div class="notice notice-success" role="status"><?php echo vapor_avatar_escape($successMessage); ?></div><?php endif; ?>
  <div class="avatar-layout">
    <section class="panel preview-panel">
      <h2>Preview</h2>
      <div class="avatar-stage">
        <div class="block-avatar" aria-label="Preview of your block-style avatar">
          <?php foreach ($equippedItems as $equipped): ?>
            <?php
              $accessoryClasses = [
                'classic_blue_cap'=>'accessory-cap',
                'golden_crown'=>'accessory-crown',
                'retro_headphones'=>'accessory-headphones',
                'square_shades'=>'accessory-shades'
              ];
              $accessoryClass = $accessoryClasses[$equipped['item_code']] ?? 'accessory-generic';
            ?>
            <span class="avatar-accessory <?php echo vapor_avatar_escape($accessoryClass); ?>" title="<?php echo vapor_avatar_escape($equipped['item_name']); ?>" aria-label="<?php echo vapor_avatar_escape($equipped['item_name']); ?>"><?php echo vapor_avatar_escape($equipped['icon_text']); ?></span>
          <?php endforeach; ?>
          <div class="avatar-head face-style-<?php echo vapor_avatar_escape($look['face_style']); ?>" id="preview-head" style="background:<?php echo vapor_avatar_escape($look['skin_color']); ?>">
            <span class="avatar-eye eye-left"></span><span class="avatar-eye eye-right"></span>
            <span class="avatar-mouth" id="preview-face"></span>
          </div>
          <div class="avatar-torso" id="preview-shirt" style="background:<?php echo vapor_avatar_escape($look['shirt_color']); ?>"></div>
          <div class="avatar-arms"><span id="preview-arm-left" style="background:<?php echo vapor_avatar_escape($look['skin_color']); ?>"></span><span id="preview-arm-right" style="background:<?php echo vapor_avatar_escape($look['skin_color']); ?>"></span></div>
          <div class="avatar-legs"><span id="preview-leg-left" style="background:<?php echo vapor_avatar_escape($look['pants_color']); ?>"></span><span id="preview-leg-right" style="background:<?php echo vapor_avatar_escape($look['pants_color']); ?>"></span></div>
        </div>
      </div>
      <p class="preview-caption">Classic block avatar · No uploads required</p>
    </section>
    <section class="panel editor-panel">
      <h2>Customize your avatar</h2>
      <form method="post" action="/avatar.php">
        <input type="hidden" name="csrf_token" value="<?php echo vapor_avatar_escape($csrfToken); ?>">
        <label for="skin_color">Skin tone</label>
        <select id="skin_color" name="skin_color"><?php foreach ($skinOptions as $value=>$label): ?><option value="<?php echo vapor_avatar_escape($value); ?>" <?php echo $look['skin_color']===$value?'selected':''; ?>><?php echo vapor_avatar_escape($label); ?></option><?php endforeach; ?></select>
        <label for="shirt_color">Shirt color</label>
        <select id="shirt_color" name="shirt_color"><?php foreach ($shirtOptions as $value=>$label): ?><option value="<?php echo vapor_avatar_escape($value); ?>" <?php echo $look['shirt_color']===$value?'selected':''; ?>><?php echo vapor_avatar_escape($label); ?></option><?php endforeach; ?></select>
        <label for="pants_color">Pants color</label>
        <select id="pants_color" name="pants_color"><?php foreach ($pantsOptions as $value=>$label): ?><option value="<?php echo vapor_avatar_escape($value); ?>" <?php echo $look['pants_color']===$value?'selected':''; ?>><?php echo vapor_avatar_escape($label); ?></option><?php endforeach; ?></select>
        <label for="face_style">Face</label>
        <select id="face_style" name="face_style"><?php foreach ($faceOptions as $value=>$label): ?><option value="<?php echo vapor_avatar_escape($value); ?>" <?php echo $look['face_style']===$value?'selected':''; ?>><?php echo vapor_avatar_escape($label); ?></option><?php endforeach; ?></select>
        <button class="button button-primary save-avatar" type="submit">Save avatar</button>
      </form>
    </section>
  </div>
</main>
<style>
.avatar-heading{display:flex;justify-content:space-between;align-items:center;gap:18px;margin-bottom:18px}.avatar-heading-actions{display:flex;gap:9px;flex-wrap:wrap}.avatar-heading h1{margin:0;color:#183b63;font-size:clamp(28px,5vw,38px)}.avatar-heading p{color:#65758b;margin:5px 0 0}.avatar-heading .eyebrow{font-size:12px;letter-spacing:1.4px;font-weight:850;color:#1769c2;margin:0}.avatar-layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(280px,1fr);gap:18px}.preview-panel,.editor-panel{padding:22px}.preview-panel h2,.editor-panel h2{font-size:20px;color:#183b63;margin:0 0 16px}.avatar-stage{min-height:350px;border-radius:12px;background:linear-gradient(#eaf4ff,#dceafa);display:grid;place-items:center;overflow:hidden}.block-avatar{position:relative;width:170px;height:280px;display:flex;flex-direction:column;align-items:center;filter:drop-shadow(0 9px 5px #23476b25)}.avatar-accessory{position:absolute;z-index:6;line-height:1;pointer-events:none}.accessory-cap{top:-20px;left:50%;transform:translateX(-50%);font-size:37px;filter:drop-shadow(0 2px 1px #203b5b55)}.accessory-crown{top:-23px;left:50%;transform:translateX(-50%);font-size:39px;color:#d69b17;text-shadow:0 1px #fff,1px 2px #8c6410}.accessory-headphones{top:12px;left:50%;transform:translateX(-50%);font-size:36px;color:#293b55;text-shadow:0 1px #fff}.accessory-shades{top:26px;left:50%;transform:translateX(-50%);font-size:27px;color:#182b40;text-shadow:0 1px 2px #fff}.accessory-generic{top:-20px;left:50%;transform:translateX(-50%);font-size:31px}.avatar-head{width:86px;height:82px;border:3px solid #a76f4d55;border-radius:7px;position:relative;z-index:2}.avatar-eye{position:absolute;top:29px;width:7px;height:9px;background:#28313c;border-radius:50%}.eye-left{left:20px}.eye-right{right:20px}.avatar-mouth{position:absolute;left:33px;top:51px;width:19px;height:9px;border-bottom:3px solid #8b463c;border-radius:0 0 14px 14px}.face-style-chill .avatar-eye{top:27px;width:24px;height:13px;background:#25364a;border:2px solid #18283b;border-radius:4px;box-shadow:inset 0 -3px #6f91a9}.face-style-chill .eye-left{left:8px}.face-style-chill .eye-right{right:8px}.face-style-chill:after{content:"";position:absolute;z-index:3;left:38px;top:32px;width:10px;border-top:3px solid #25364a}.face-style-chill .avatar-mouth{left:34px;top:55px;width:17px;height:0;border-bottom:3px solid #8b463c;border-radius:0}.face-style-silly_fun .eye-left{top:24px;width:11px;height:13px;border-radius:50% 50% 45% 45%;transform:rotate(-12deg)}.face-style-silly_fun .eye-right{top:31px;width:9px;height:4px;border-radius:5px;transform:rotate(-15deg)}.face-style-silly_fun .avatar-mouth{left:31px;top:49px;width:25px;height:16px;background:#8b463c;border:2px solid #71372f;border-radius:4px 4px 13px 13px}.face-style-silly_fun .avatar-mouth:after{content:"";position:absolute;right:1px;bottom:-1px;width:10px;height:6px;background:#e58b91;border-radius:8px 8px 5px 5px}.face-style-check_it .avatar-eye{top:28px;width:18px;height:7px;border-top:3px solid #28313c;background:transparent;border-radius:0;transform:rotate(8deg)}.face-style-check_it .eye-left{left:12px}.face-style-check_it .eye-right{right:12px;transform:rotate(-8deg)}.face-style-check_it .avatar-mouth{left:31px;top:51px;width:25px;height:9px;border-bottom:4px solid #8b463c;border-radius:0 0 14px 14px}.face-style-wink .eye-left{top:29px;width:18px;height:4px;border-radius:4px;transform:rotate(-12deg)}.face-style-wink .eye-right{top:26px;width:8px;height:11px}.face-style-laugh .avatar-eye{top:27px;width:14px;height:9px;border-top:3px solid #28313c;background:transparent;border-radius:50% 50% 0 0}.face-style-laugh .avatar-mouth{left:29px;top:48px;width:29px;height:17px;background:#8b463c;border:2px solid #71372f;border-radius:3px 3px 13px 13px}.avatar-torso{width:112px;height:94px;margin-top:5px;border:3px solid #253c5960;border-radius:5px;z-index:1}.avatar-arms{position:absolute;top:91px;width:164px;display:flex;justify-content:space-between}.avatar-arms span{width:25px;height:94px;border:2px solid #253c5940;border-radius:4px}.avatar-legs{display:flex;gap:7px;margin-top:0}.avatar-legs span{width:51px;height:91px;border:3px solid #253c5960;border-radius:3px}.preview-caption{text-align:center;color:#718198;font-size:13px;margin:13px 0 0}.editor-panel form{display:grid;gap:9px}.editor-panel label{font-weight:750;color:#40536c;margin-top:5px}.editor-panel select{width:100%;padding:12px;border:1px solid #cbd8e7;border-radius:9px;background:#fff;color:#26384e;font:inherit}.save-avatar{margin-top:10px;width:100%;border:0;cursor:pointer;font:inherit}.notice{padding:13px 15px;border-radius:9px;margin:0 0 15px;font-weight:650}.notice-error{background:#fff0ef;color:#9d302b;border:1px solid #f0c8c5}.notice-success{background:#eaf8ef;color:#17683a;border:1px solid #c7e8d2}
@media(max-width:700px){.avatar-heading{align-items:flex-start;flex-direction:column}.avatar-heading-actions{width:100%}.avatar-heading-actions .button{flex:1}.avatar-layout{grid-template-columns:1fr}.preview-panel,.editor-panel{padding:17px}.avatar-stage{min-height:310px}}
</style>
<script>
(function () {
  const fields = ['skin_color', 'shirt_color', 'pants_color', 'face_style'];
  const get = (id) => document.getElementById(id);
  const skin = get('skin_color');
  const shirt = get('shirt_color');
  const pants = get('pants_color');
  const face = get('face_style');
  if (!skin || !shirt || !pants || !face) return;
  function updatePreview() {
    const skinColor = skin.value;
    const pantsColor = pants.value;
    get('preview-head').style.background = skinColor;
    get('preview-arm-left').style.background = skinColor;
    get('preview-arm-right').style.background = skinColor;
    get('preview-shirt').style.background = shirt.value;
    get('preview-leg-left').style.background = pantsColor;
    get('preview-leg-right').style.background = pantsColor;
    get('preview-head').className = 'avatar-head face-style-' + face.value;
  }
  fields.forEach((id) => get(id).addEventListener('change', updatePreview));
})();
</script>
<?php include __DIR__.'/footer.php'; ?>
