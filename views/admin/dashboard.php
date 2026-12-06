<div class="page-head">
  <div><h1>概览</h1><p>博客运行状态一览</p></div>
  <a class="btn btn-primary" href="<?= e(admin_url('post-new')) ?>">＋ 写新文章</a>
</div>

<div class="stat-grid">
  <a class="stat-card" href="<?= e(admin_url('posts', ['status' => 'published'])) ?>">
    <div class="stat-icon blue">▤</div><div><div class="stat-value"><?= (int)$stats['posts'] ?></div><div class="stat-label">已发布文章</div></div>
  </a>
  <a class="stat-card" href="<?= e(admin_url('posts', ['status' => 'draft'])) ?>">
    <div class="stat-icon orange">✎</div><div><div class="stat-value"><?= (int)$stats['drafts'] ?></div><div class="stat-label">草稿箱</div></div>
  </a>
  <a class="stat-card" href="<?= e(admin_url('categories')) ?>">
    <div class="stat-icon purple">▦</div><div><div class="stat-value"><?= (int)$stats['categories'] ?></div><div class="stat-label">文章分类</div></div>
  </a>
  <a class="stat-card" href="<?= e(admin_url('posts')) ?>">
    <div class="stat-icon green">◉</div><div><div class="stat-value"><?= number_format($stats['views']) ?></div><div class="stat-label">累计浏览</div></div>
  </a>
</div>

<div class="card">
  <div class="card-head"><h2>最近更新</h2><a class="link" href="<?= e(admin_url('posts')) ?>">查看全部 →</a></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>标题</th><th>状态</th><th>浏览</th><th>更新时间</th><th>操作</th></tr></thead>
      <tbody>
        <?php foreach ($recentPosts as $p): ?>
        <tr>
          <td><a href="<?= e(admin_url('post-edit', ['id' => $p['id']])) ?>"><?= e($p['title']) ?></a></td>
          <td><span class="pill <?= $p['status'] === 'published' ? 'pill-green' : 'pill-orange' ?>"><?= $p['status'] === 'published' ? '已发布' : '草稿' ?></span></td>
          <td><?= (int)$p['views'] ?></td>
          <td><?= e(format_date($p['published_at'], 'Y-m-d H:i')) ?></td>
          <td><a class="table-action" href="<?= e(admin_url('post-edit', ['id' => $p['id']])) ?>">编辑</a><a class="table-action" href="<?= e(url('post', ['id' => $p['id']])) ?>" target="_blank">查看</a></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$recentPosts): ?><tr><td colspan="5" class="table-empty">暂无文章</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="quick-grid">
  <a class="quick-card" href="<?= e(admin_url('settings')) ?>"><span>⚙</span><strong>站点设置</strong><small>站点信息、主题、页脚、功能开关</small></a>
  <a class="quick-card" href="<?= e(admin_url('settings', ['tab' => 'announcement'])) ?>"><span>◉</span><strong>公告弹窗</strong><small>文字、图片、按钮公告自由配置</small></a>
  <a class="quick-card" href="<?= e(admin_url('settings', ['tab' => 'nav'])) ?>"><span>☰</span><strong>导航菜单</strong><small>增删改前台顶部导航项</small></a>
  <a class="quick-card" href="<?= e(admin_url('backup')) ?>"><span>▣</span><strong>数据备份</strong><small>导出 / 恢复 SQLite 数据库</small></a>
</div>
