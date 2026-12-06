<div class="container">
  <section class="section">
    <div class="page-heading"><h1>搜索</h1><p>搜索文章标题与内容</p></div>
    <form class="search-form" method="get" action="<?= e(base_url() . '/') ?>">
      <input type="hidden" name="r" value="search">
      <input type="search" name="q" value="<?= e($keyword) ?>" placeholder="输入关键词，回车搜索" autofocus>
      <button type="submit" class="btn">搜索</button>
    </form>

    <?php if ($keyword !== ''): ?>
      <p class="search-result-count">找到 <strong><?= (int)$result['total'] ?></strong> 篇与「<?= e($keyword) ?>」相关的文章</p>
      <?php if ($result['items']): ?>
        <div class="card-grid">
          <?php foreach ($result['items'] as $post): include __DIR__ . '/parts/card.php'; endforeach; ?>
        </div>
        <?= pager($result['page'], $result['pages'], $pagerBase) ?>
      <?php else: ?>
        <div class="empty-state"><div class="empty-icon">🔍</div><p>没有找到相关内容，换个关键词试试</p></div>
      <?php endif; ?>
    <?php else: ?>
      <div class="search-tips">
        <span>热门标签：</span>
        <?php foreach (array_slice(get_tags(), 0, 8) as $t): ?><a class="tag-chip" href="<?= e(tag_url($t['name'])) ?>"># <?= e($t['name']) ?></a><?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
