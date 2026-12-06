<div class="container">
  <section class="section about-page">
    <div class="page-heading"><h1>关于</h1><p><?= e($site['description'] ?? '') ?></p></div>
    <?php if (!empty($site['avatar'])): ?><img class="about-avatar" src="<?= e(resolve_link($site['avatar'])) ?>" alt="<?= e($site['author']) ?>"><?php endif; ?>
    <div class="markdown-body prose-center"><?= $aboutHtml ?></div>
  </section>
</div>
