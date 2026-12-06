<div class="container">
  <section class="section">
    <div class="page-heading"><h1>标签</h1><p>共 <?= count($tags) ?> 个标签</p></div>
    <div class="tag-cloud">
      <?php foreach ($tags as $tag): ?>
        <a class="tag-cloud-item" href="<?= e(tag_url($tag['name'])) ?>" title="<?= e($tag['description'] ?? '') ?>">
          <span class="tag-hash">#</span><?= e($tag['name']) ?><span class="tag-count"><?= (int)($tag['count'] ?? 0) ?></span>
        </a>
      <?php endforeach; ?>
      <?php if (!$tags): ?><div class="empty-state"><p>还没有标签</p></div><?php endif; ?>
    </div>
  </section>
</div>
