<?php
$mottoText    = setting('home', 'motto') ?: $site['description'];
$heroTagline  = (string)setting('home', 'hero_tagline', '');
$inspiring    = setting('home', 'inspiring') ?: [];
$inspiringTexts = array_values(array_filter(array_column($inspiring, 'content')));
$heroTexts    = array_values(array_unique(array_merge([$mottoText], $inspiringTexts)));
$showSidebar = (bool)setting('features', 'sidebar', 1);
$sidePosts = get_posts(['featured' => true, 'limit' => max(1, (int)setting('home', 'featured_count', 3))])['items'];
if (!$sidePosts) $sidePosts = get_posts(['limit' => max(1, (int)setting('home', 'featured_count', 3))])['items'];
$sideTags = array_slice(get_tags(), 0, 12);
$friends = setting('links') ?: [];
$db = DB::get();
$statPosts = (int)$db->query("SELECT COUNT(*) FROM posts WHERE status = 'published'")->fetchColumn();
$statMonth = (int)$db->query("SELECT COUNT(*) FROM posts WHERE status = 'published' AND published_at >= '" . date('Y-m-01') . "'")->fetchColumn();
$statViews = (int)$db->query('SELECT COALESCE(SUM(views), 0) FROM posts')->fetchColumn();
foreach (['stat_posts' => &$statPosts, 'stat_month' => &$statMonth, 'stat_views' => &$statViews] as $k => &$v) {
    $override = setting('features', $k);
    if ($override !== null && $override !== '') $v = (int)$override;
}
unset($v);
?>
<section class="hero-compact">
  <div class="hero-compact-inner">
    <?php if (setting('home', 'hero_avatar', 0) && !empty($site['avatar'])): ?><img class="hero-avatar" src="<?= e(resolve_link($site['avatar'])) ?>" alt=""><?php endif; ?>
    <h1 class="hero-compact-title"><?= e($site['name'] ?: $site['title']) ?><?php if ($heroTagline !== ''): ?><span class="hero-tagline"><?= e($heroTagline) ?></span><?php endif; ?></h1>
    <p class="hero-compact-sub hero-inspiring" data-texts="<?= e(json_encode($heroTexts, JSON_UNESCAPED_UNICODE)) ?>" data-timeout="<?= (int)setting('home', 'inspiring_timeout', 3500) ?>"><span id="inspiring-text"><?= e($heroTexts[0] ?? '') ?></span></p>
  </div>
</section>

<div class="container home-layout<?= !empty($featured['items']) ? ' has-featured' : '' ?>">
  <div class="home-main">
    <?php if (!empty($featured['items'])): ?>
      <section class="featured-section">
        <h2 class="section-title">精选文章</h2>
        <div class="post-list">
          <?php foreach ($featured['items'] as $post): include __DIR__ . '/parts/card.php'; endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
    <?php if ($result['items']): ?>
      <div class="post-list">
        <?php foreach ($result['items'] as $post): include __DIR__ . '/parts/card.php'; endforeach; ?>
      </div>
      <?= pager($result['page'], $result['pages'], $pagerBase) ?>
    <?php else: ?>
      <div class="empty-state"><div class="empty-icon">📝</div><p>还没有文章，去后台写第一篇吧</p><a class="btn" href="<?= e(admin_url('post-new')) ?>">写文章</a></div>
    <?php endif; ?>
  </div>

  <?php if ($showSidebar): ?>
  <aside class="home-sidebar">
    <div class="side-widget profile-widget">
      <?php if (!empty($site['avatar'])): ?><img class="profile-avatar" src="<?= e(resolve_link($site['avatar'])) ?>" alt="<?= e($site['author']) ?>"><?php else: ?><div class="profile-avatar profile-avatar-fallback"><?= e(mb_substr($site['author'] ?: $site['name'], 0, 1)) ?></div><?php endif; ?>
      <div class="profile-name"><?= e($site['author'] ?: $site['name']) ?></div>
      <div class="profile-desc"><?= e($site['description']) ?></div>
      <div class="profile-stats">
        <div class="stat-item"><span class="stat-num"><?= $statPosts ?></span><span class="stat-label"><?= e(setting('features', 'stat_label_1', '博客文章')) ?></span></div>
        <div class="stat-item"><span class="stat-num">+<?= $statMonth ?></span><span class="stat-label"><?= e(setting('features', 'stat_label_2', '本月更新')) ?></span></div>
        <div class="stat-item"><span class="stat-num"><?= number_format($statViews) ?></span><span class="stat-label"><?= e(setting('features', 'stat_label_3', '累计浏览')) ?></span></div>
      </div>
    </div>

    <?php if (setting('features', 'sidebar_recommend', 1) && $sidePosts): ?>
    <div class="side-widget">
      <h3 class="widget-title">🔥 <?= e(setting('features', 'sidebar_recommend_title', '精选文章')) ?></h3>
      <ol class="rank-list">
        <?php foreach ($sidePosts as $idx => $sp): ?>
          <li class="rank-item"><span class="rank-num rank-<?= min(3, $idx + 1) ?>"><?= $idx + 1 ?></span><span class="rank-text"><a href="<?= e(post_url($sp)) ?>" title="<?= e($sp['title']) ?>"><?= e($sp['title']) ?></a><time><?= e(format_date($sp['published_at'])) ?></time></span></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <?php endif; ?>

    <?php if ((bool)setting('features', 'sidebar_friends', 0) && $friends): ?>
    <div class="side-widget">
      <h3 class="widget-title">🔗 友情链接</h3>
      <ul class="friend-list">
        <?php foreach ($friends as $f): ?>
          <li class="friend-item">
            <a href="<?= e(resolve_link($f['url'] ?? '#')) ?>" target="_blank" rel="noopener">
              <div class="friend-avatar">
                <?php if (!empty($f['avatar'])): ?><img src="<?= e(resolve_link($f['avatar'])) ?>" alt="<?= e($f['nickname']) ?>" loading="lazy"><?php else: ?><span><?= e(mb_substr($f['nickname'] ?? '?', 0, 1)) ?></span><?php endif; ?>
              </div>
              <div class="friend-info">
                <div class="friend-name"><?= e($f['nickname'] ?? '') ?></div>
                <div class="friend-des"><?= e($f['des'] ?? '') ?></div>
              </div>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <?php if (setting('features', 'sidebar_tags', 1) && $sideTags): ?>
    <div class="side-widget">
      <h3 class="widget-title"><?= e(setting('features', 'sidebar_tags_title', '标签')) ?></h3>
      <div class="side-tags">
        <?php foreach ($sideTags as $t): ?><a class="side-tag" href="<?= e(tag_url($t['name'])) ?>">#<?= e($t['name']) ?></a><?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </aside>
  <?php endif; ?>
</div>
