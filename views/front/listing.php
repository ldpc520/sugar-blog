<div class="container">
  <section class="section">
    <div class="page-heading">
      <h1><?php if (isset($category)): ?>分类：<?= e($category['name']) ?><?php else: ?>标签：#<?= e($tagName ?? '') ?><?php endif; ?></h1>
      <p><?php if (isset($category)): ?><?= e($category['description'] ?? '') ?><?php else: ?>共 <?= (int)$result['total'] ?> 篇相关文章<?php endif; ?></p>
    </div>

    <?php if ($result['items']): ?>
      <div class="card-grid">
        <?php foreach ($result['items'] as $post): include __DIR__ . '/parts/card.php'; endforeach; ?>
      </div>
      <?= pager($result['page'], $result['pages'], $pagerBase) ?>
    <?php else: ?>
      <div class="empty-state"><div class="empty-icon">🗂️</div><p>这里还没有文章</p><a class="btn" href="<?= e(url('home')) ?>">返回首页</a></div>
    <?php endif; ?>
  </section>
</div>
