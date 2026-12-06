<div class="container">
  <section class="section">
    <div class="page-heading"><h1>归档</h1><p>共 <?= count($archiveRaw) ?> 篇文章</p></div>
    <?php if ($archive): ?>
      <div class="timeline">
        <?php foreach ($archive as $ym => $posts): ?>
          <?php $parts = explode('-', $ym); ?>
          <div class="timeline-group">
            <div class="timeline-date"><span class="year"><?= e($parts[0]) ?></span><span class="month"><?= e($parts[1] ?? '') ?> 月</span><span class="count"><?= count($posts) ?> 篇</span></div>
            <div class="timeline-items">
              <?php foreach ($posts as $p): ?>
                <a class="timeline-item" href="<?= e(post_url($p)) ?>">
                  <time><?= e(format_date($p['published_at'], 'm-d')) ?></time>
                  <span class="timeline-title"><?= e($p['title']) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state"><p>暂无文章</p></div>
    <?php endif; ?>
  </section>
</div>
