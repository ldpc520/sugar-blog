<div class="page-head"><div><h1>数据备份</h1><p>所有文章、分类、设置与账号都存在一个 SQLite 文件中</p></div></div>

<div class="card settings-card upgrade-card">
  <h2 class="upgrade-title">导出备份</h2>
  <p class="muted upgrade-desc">当前数据库 data/blog.db，大小 <?= number_format($dbSize / 1024, 1) ?> KB。点击下载完整的数据库文件，建议定期保存到本地或其他设备。</p>
  <a class="btn btn-primary" href="<?= e(admin_url('download-db')) ?>">下载数据库备份</a>

  <hr class="upgrade-divider">

  <h2 class="upgrade-title">恢复备份</h2>
  <p class="muted upgrade-desc">上传之前导出的 .db 备份文件覆盖当前数据库，恢复前会自动备份当前数据库到 data/ 目录，恢复后需重新登录。</p>
  <form method="post" action="<?= e(admin_url('backup-restore')) ?>" enctype="multipart/form-data" class="upgrade-form" onsubmit="return confirm('确定用所选文件覆盖当前数据库吗？')">
    <?= csrf_field() ?>
    <input type="file" name="dbfile" accept=".db,application/octet-stream" required>
    <button class="btn btn-danger" type="submit">上传并恢复</button>
  </form>
</div>
