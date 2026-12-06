<?php
$cardCat   = get_category((int)$post['category_id']);
$cardTags  = parse_tags($post['tags']);
$cardAuthor = (string)setting('home', 'card_author_text', '') ?: ($site['author'] ?: $site['name'] ?: $site['title']);
$showPin   = (bool)setting('home', 'card_pin', 1) && !empty($post['featured']);
$showTop   = (bool)(setting('home', 'card_category', 0) || setting('home', 'card_featured', 0) || setting('home', 'card_date_top', 0));
$cardCover = post_cover($post);
?>
<article class="post-card<?= $showPin ? ' has-pin' : '' ?>">
  <?php if ($showPin): ?><i class="card-pin" aria-hidden="true"></i><?php endif; ?>
  <a class="card-cover" href="<?= e(post_url($post)) ?>" aria-label="<?= e($post['title']) ?>">
    <?php if ($cardCover !== ''): ?>
      <img src="<?= e(resolve_link($cardCover)) ?>" alt="<?= e($post['title']) ?>" loading="lazy">
    <?php else: ?>
      <span class="cover-placeholder"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="m3 16 5-5 4 4 3-3 6 6"/><circle cx="8.5" cy="9" r="1.2"/></svg></span>
    <?php endif; ?>
  </a>
  <div class="card-body">
    <?php if ($showTop): ?>
    <div class="card-top">
      <?php if (setting('home', 'card_category', 0) && $cardCat): ?><a class="badge" href="<?= e(category_url($cardCat)) ?>"><?= e($cardCat['name']) ?></a><?php endif; ?>
      <?php if (setting('home', 'card_featured', 0) && !empty($post['featured'])): ?><span class="badge badge-featured">精选</span><?php endif; ?>
      <?php if (setting('home', 'card_date_top', 0)): ?><time datetime="<?= e($post['published_at']) ?>"><?= e(format_date($post['published_at'])) ?></time><?php endif; ?>
    </div>
    <?php endif; ?>
    <h3 class="card-title"><a href="<?= e(post_url($post)) ?>"><?= e($post['title']) ?></a></h3>
    <p class="card-excerpt"><?= e($post['excerpt'] ?: excerpt($post['content'])) ?></p>
    <div class="card-bottom">
      <div class="card-meta">
        <?php if (setting('home', 'card_author', 1)): ?><span class="meta-author"><?= e($cardAuthor) ?></span><?php endif; ?>
        <?php if (setting('home', 'card_date', 1)): ?><time datetime="<?= e($post['published_at']) ?>"><?= e(format_date($post['published_at'])) ?></time><?php endif; ?>
      </div>
      <?php if (setting('home', 'card_stats', 0)): ?>
        <div class="card-stats">
          <?php if (setting('features', 'reading_time')): ?><span><?= reading_time($post['content']) ?> 分钟阅读</span><?php endif; ?>
          <span><?= (int)$post['views'] ?> 次浏览</span>
        </div>
      <?php endif; ?>
      <?php if (setting('home', 'show_tags') && $cardTags): ?>
        <div class="card-tags">
          <?php foreach (array_slice($cardTags, 0, 2) as $t): ?><a href="<?= e(tag_url($t)) ?>">#<?= e($t) ?></a><?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</article>
