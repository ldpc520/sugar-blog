<?php
$statusTabs = ['all' => '全部', 'published' => '已发布', 'draft' => '草稿'];
$baseLink = admin_url('posts', ['status' => $statusFilter, 'q' => $_GET['q'] ?? '']) . '&page=%d';
?>
<div class="page-head">
  <div><h1>文章管理</h1><p>共 <?= (int)$result['total'] ?> 篇文章</p></div>
  <a class="btn btn-primary" href="<?= e(admin_url('post-new')) ?>">＋ 新建文章</a>
</div>

<div class="toolbar">
  <div class="tabs">
    <?php foreach ($statusTabs as $key => $label): ?>
      <a class="tab<?= $statusFilter === $key ? ' active' : '' ?>" href="<?= e(admin_url('posts', ['status' => $key, 'q' => $_GET['q'] ?? ''])) ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </div>
  <form class="toolbar-search" method="get" action="<?= e(admin_url('posts')) ?>">
    <input type="hidden" name="r" value="posts"><input type="hidden" name="status" value="<?= e($statusFilter) ?>">
    <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="搜索文章标题/内容">
    <button class="btn btn-ghost" type="submit">搜索</button>
  </form>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>标题</th><th>分类</th><th>标签</th><th>状态</th><th>浏览</th><th>发布时间</th><th class="align-right">操作</th></tr></thead>
      <tbody>
        <?php foreach ($result['items'] as $p): ?>
        <?php $cat = get_category((int)$p['category_id']); ?>
        <tr>
          <td class="title-cell">
            <a href="<?= e(admin_url('post-edit', ['id' => $p['id']])) ?>"><?= e($p['title']) ?></a>
            <?php if (!empty($p['featured'])): ?><span class="pill pill-blue">精选</span><?php endif; ?>
          </td>
          <td><?= $cat ? e($cat['name']) : '<span class="muted">未分类</span>' ?></td>
          <td class="tags-cell"><?php foreach (array_slice(parse_tags($p['tags']), 0, 2) as $t): ?><span class="tag-mini">#<?= e($t) ?></span><?php endforeach; ?></td>
          <td>
            <form method="post" action="<?= e(admin_url('post-toggle')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="field" value="status">
              <button class="pill <?= $p['status'] === 'published' ? 'pill-green' : 'pill-orange' ?>" type="submit" title="点击切换"><?= $p['status'] === 'published' ? '已发布' : '草稿' ?></button>
            </form>
          </td>
          <td><?= (int)$p['views'] ?></td>
          <td><?= e(format_date($p['published_at'], 'Y-m-d')) ?></td>
          <td class="align-right">
            <a class="table-action" href="<?= e(url('post', ['id' => $p['id']])) ?>" target="_blank">查看</a>
            <a class="table-action" href="<?= e(admin_url('post-edit', ['id' => $p['id']])) ?>">编辑</a>
            <form method="post" action="<?= e(admin_url('post-delete')) ?>" class="inline-form" onsubmit="return confirm('确定删除这篇文章吗？此操作不可恢复')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="table-action danger" type="submit">删除</button></form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$result['items']): ?><tr><td colspan="7" class="table-empty">暂无文章，<a href="<?= e(admin_url('post-new')) ?>">现在写一篇</a></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?= pager($result['page'], $result['pages'], $baseLink) ?>
</div>
