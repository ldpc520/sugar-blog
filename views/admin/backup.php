<div class="page-head"><div><h1>数据备份</h1><p>所有文章、分类、设置与账号都存在一个 SQLite 文件中</p></div></div>

<div class="admin-two-col">
  <div class="card settings-card">
    <div class="card-head"><h2>导出备份</h2></div>
    <p class="muted">点击下载完整的数据库文件，建议定期保存到本地或其他设备。</p>
    <div class="backup-info"><span>数据库文件</span><code>data/blog.db</code><span>大小</span><code><?= number_format($dbSize / 1024, 1) ?> KB</code></div>
    <a class="btn btn-primary" href="<?= e(admin_url('download-db')) ?>">⬇ 下载数据库备份</a>
  </div>

  <div class="card settings-card">
    <div class="card-head"><h2>恢复备份</h2></div>
    <p class="muted">恢复前会自动备份当前数据库到 data/ 目录。恢复后请刷新页面。</p>
    <form method="post" action="<?= e(admin_url('backup-restore')) ?>" enctype="multipart/form-data" class="simple-form" onsubmit="return confirm('确定用所选文件覆盖当前数据库吗？')">
      <?= csrf_field() ?>
      <div class="field"><label>选择 .db 备份文件</label><input type="file" name="dbfile" accept=".db,application/octet-stream" required></div>
      <button class="btn btn-danger" type="submit">↑ 上传并恢复</button>
    </form>
  </div>
</div>
