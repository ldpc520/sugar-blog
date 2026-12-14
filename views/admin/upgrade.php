<div class="page-head"><div><h1>系统升级</h1><p>上传压缩包，一键覆盖升级</p></div></div>

<div class="card settings-card upgrade-card">
  <h2 class="upgrade-title">在线升级</h2>
  <p class="muted upgrade-desc">当前版本 v<?= e(defined('BLOG_VERSION') ? BLOG_VERSION : '未知') ?>。上传新版源码压缩包（zip），程序会自动覆盖更新，不会动你的数据库（data/）和上传图片（uploads/），升级前会自动把旧文件备份到 data/，出问题可手动还原。</p>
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
