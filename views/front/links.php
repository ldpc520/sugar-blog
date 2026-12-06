<div class="container">
  <section class="section">
    <div class="page-heading"><h1>友情链接</h1><p><?= e(setting('links_page', 'description', '')) ?></p></div>
    <div class="friend-grid">
      <?php foreach ($friendLinks as $link): ?>
        <a class="friend-card" href="<?= e(resolve_link($link['url'] ?? '#')) ?>" target="_blank" rel="noopener">
          <div class="friend-avatar">
            <?php if (!empty($link['avatar'])): ?><img src="<?= e(resolve_link($link['avatar'])) ?>" alt="<?= e($link['nickname']) ?>" loading="lazy"><?php else: ?><span><?= e(mb_substr($link['nickname'] ?? '?', 0, 1)) ?></span><?php endif; ?>
          </div>
          <div class="friend-info">
            <div class="friend-name"><?= e($link['nickname'] ?? '') ?></div>
            <div class="friend-des"><?= e($link['des'] ?? '') ?></div>
          </div>
        </a>
      <?php endforeach; ?>
      <?php if (!$friendLinks): ?><div class="empty-state"><p>还没有友链，去后台添加吧</p></div><?php endif; ?>
    </div>
  </section>
</div>
