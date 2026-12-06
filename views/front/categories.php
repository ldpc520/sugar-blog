<div class="container">
  <section class="section">
    <div class="page-heading"><h1>分类</h1><p>按主题浏览所有文章</p></div>
    <div class="taxonomy-grid">
      <?php foreach ($categories as $cat): ?>
        <a class="taxonomy-card" href="<?= e(category_url($cat)) ?>">
          <div class="taxonomy-icon">📁</div>
          <div class="taxonomy-name"><?= e($cat['name']) ?></div>
          <div class="taxonomy-desc"><?= e($cat['description'] ?: '暂无描述') ?></div>
          <div class="taxonomy-count"><?= (int)$cat['post_count'] ?> 篇文章 <span>→</span></div>
        </a>
      <?php endforeach; ?>
      <?php if (!$categories): ?>
        <div class="empty-state"><p>还没有分类，去后台添加吧</p></div>
      <?php endif; ?>
    </div>
  </section>
</div>
