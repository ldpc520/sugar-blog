<div class="page-head"><div><h1>系统升级</h1><p>远程在线升级，或上传压缩包覆盖升级</p></div></div>

<div class="card settings-card upgrade-card">
  <h2 class="upgrade-title">远程在线升级</h2>
  <p class="muted upgrade-desc">源码仓库：<a href="https://gitee.com/<?= e(UPDATE_REPO_GITEE) ?>" target="_blank" rel="noopener">gitee.com/<?= e(UPDATE_REPO_GITEE) ?></a>（GitHub 镜像：<a href="https://github.com/<?= e(update_repo()) ?>" target="_blank" rel="noopener">github.com/<?= e(update_repo()) ?></a>）<br>
  <?php if (!empty($versionCheck['has_update'])): ?>
  发现新版本 <strong>v<?= e($versionCheck['latest']) ?></strong>（当前 v<?= e(BLOG_VERSION) ?>）。每次打开后台会自动检测，有新版会在这里和左侧菜单提示。
  <?php elseif (!empty($versionCheck['latest'])): ?>
  当前已是最新版本 v<?= e(BLOG_VERSION) ?>。每次打开后台会自动检测，有新版会在这里和左侧菜单提示。
  <?php else: ?>
  当前版本 v<?= e(BLOG_VERSION) ?>，暂时没检测到远程版本（服务器可能无法访问 Gitee/GitHub）。每次打开后台会自动检测。
  <?php endif; ?></p>
  <p class="muted upgrade-note" style="margin:0 0 14px">在线升级失败时，打开仓库地址手动下载升级：<a href="https://gitee.com/<?= e(UPDATE_REPO_GITEE) ?>" target="_blank" rel="noopener">https://gitee.com/<?= e(UPDATE_REPO_GITEE) ?></a>，或直接<a href="https://gitee.com/<?= e(UPDATE_REPO_GITEE) ?>/repository/archive/main.zip">下载源码压缩包</a>，再用下面的本地上传升级。</p>
  <div class="upgrade-form">
    <a class="btn btn-ghost" href="<?= e(admin_url('upgrade', ['check' => 1])) ?>">立即检查</a>
    <?php if (!empty($versionCheck['has_update'])): ?>
    <form method="post" action="<?= e(admin_url('upgrade-remote')) ?>" style="margin:0" onsubmit="return confirm('确定升级到 v<?= e($versionCheck['latest']) ?> 吗？升级前会自动备份当前程序，不会动数据库和上传图片。')">
      <?= csrf_field() ?>
      <button class="btn btn-primary" type="submit">立即升级到 v<?= e($versionCheck['latest']) ?></button>
    </form>
    <?php endif; ?>
  </div>

  <hr class="upgrade-divider">

  <h2 class="upgrade-title">本地上传升级</h2>
  <p class="muted upgrade-desc">上传新版源码压缩包（zip），程序会自动覆盖更新，不会动你的数据库（data/）和上传图片（uploads/），升级前会自动把旧文件备份到 data/，出问题可手动还原。</p>
  <?php if (!class_exists('ZipArchive')): ?>
  <p class="upgrade-warn">服务器未启用 ZipArchive 扩展，请先在宝塔 PHP 设置里开启 zip 扩展。</p>
  <?php endif; ?>
  <form method="post" action="<?= e(admin_url('upgrade-upload')) ?>" enctype="multipart/form-data" class="upgrade-form" onsubmit="return confirm('确定用所选压缩包覆盖升级吗？升级前会自动备份当前程序。')">
    <?= csrf_field() ?>
    <input type="file" name="package" accept=".zip,application/zip" required>
    <button class="btn btn-primary" type="submit" <?= class_exists('ZipArchive') ? '' : 'disabled' ?>>上传并升级</button>
  </form>
  <p class="muted upgrade-note">压缩包结构：根目录直接包含 index.php，或只包含一个源码文件夹均可。</p>
</div>
