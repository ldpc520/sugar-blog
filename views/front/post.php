<div class="container post-layout">
  <article class="post-main">
    <nav class="breadcrumb">
      <a href="<?= e(url('home')) ?>">首页</a><span>/</span>
      <?php if ($category): ?><a href="<?= e(category_url($category)) ?>"><?= e($category['name']) ?></a><span>/</span><?php endif; ?>
      <span class="current"><?= e($post['title']) ?></span>
    </nav>

    <header class="post-header">
      <h1><?= e($post['title']) ?></h1>
      <div class="post-meta">
        <?php if (!empty($site['avatar'])): ?><img class="meta-avatar" src="<?= e(resolve_link($site['avatar'])) ?>" alt=""><?php endif; ?>
        <span class="meta-author"><?= e($post['author'] ?? $site['author']) ?></span>
        <span class="dot">·</span>
        <time datetime="<?= e($post['published_at']) ?>"><?= e(format_date($post['published_at'], 'Y年m月d日')) ?></time>
        <?php if (setting('features', 'reading_time')): ?><span class="dot">·</span><span><?= reading_time($post['content']) ?> 分钟阅读</span><?php endif; ?>
        <span class="dot">·</span><span><?= (int)$post['views'] ?> 次浏览</span>
      </div>
    </header>

    <?php if (!empty($post['cover'])): ?>
      <div class="post-cover"><img src="<?= e(resolve_link($post['cover'])) ?>" alt="<?= e($post['title']) ?>"></div>
    <?php endif; ?>

    <div class="markdown-body"><?= $contentHtml ?></div>

    <?php $postTags = parse_tags($post['tags']); ?>
    <?php if ($postTags): ?>
    <div class="post-tags">
      <?php foreach ($postTags as $t): ?><a class="tag-chip" href="<?= e(tag_url($t)) ?>"># <?= e($t) ?></a><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (setting('features', 'reward') && (!empty(setting('features', 'reward_wechat')) || !empty(setting('features', 'reward_alipay')))): ?>
    <div class="reward-box">
      <div class="reward-title">赞赏作者</div>
      <div class="reward-images">
        <?php if (!empty(setting('features', 'reward_wechat'))): ?><div><img src="<?= e(resolve_link(setting('features', 'reward_wechat'))) ?>" alt="微信收款"><span>微信</span></div><?php endif; ?>
        <?php if (!empty(setting('features', 'reward_alipay'))): ?><div><img src="<?= e(resolve_link(setting('features', 'reward_alipay'))) ?>" alt="支付宝收款"><span>支付宝</span></div><?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <nav class="post-nav">
      <div class="post-nav-item">
        <span>上一篇</span>
        <?php if ($prevPost): ?><a href="<?= e(post_url($prevPost)) ?>"><?= e($prevPost['title']) ?></a><?php else: ?><em>没有了</em><?php endif; ?>
      </div>
      <div class="post-nav-item right">
        <span>下一篇</span>
        <?php if ($nextPost): ?><a href="<?= e(post_url($nextPost)) ?>"><?= e($nextPost['title']) ?></a><?php else: ?><em>没有了</em><?php endif; ?>
      </div>
    </nav>

    <?php if (!empty($related)): ?>
    <section class="related-section">
      <h2>相关文章</h2>
      <div class="related-list">
        <?php foreach ($related as $rp): ?>
          <a class="related-item" href="<?= e(post_url($rp)) ?>">
            <span><?= e($rp['title']) ?></span>
            <time><?= e(format_date($rp['published_at'])) ?></time>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php
      $comment = setting('comment');
      if (!empty($comment['enabled'])):
    ?>
    <section class="comment-section">
      <h2>评论</h2>
      <?php if (($comment['provider'] ?? 'giscus') === 'giscus' && !empty($comment['giscus_repo']) && !empty($comment['giscus_repo_id'])): ?>
        <div class="giscus" id="giscus-thread"></div>
        <script>
          (function(){
            var s = document.createElement('script');
            s.src = 'https://giscus.app/client.js';
            s.setAttribute('data-repo', <?= json_encode($comment['giscus_repo']) ?>);
            s.setAttribute('data-repo-id', <?= json_encode($comment['giscus_repo_id']) ?>);
            s.setAttribute('data-category', <?= json_encode($comment['giscus_category'] ?? 'General') ?>);
            s.setAttribute('data-mapping', 'pathname');
            s.setAttribute('data-reactions-enabled', '1');
            s.setAttribute('data-emit-metadata', '0');
            s.setAttribute('data-theme', <?= json_encode($comment['giscus_theme'] ?? 'preferred_color_scheme') ?>);
            s.setAttribute('data-lang', 'zh-CN');
            s.crossOrigin = 'anonymous';
            s.async = true;
            document.getElementById('giscus-thread').appendChild(s);
          })();
        </script>
      <?php endif; ?>
      <?php if (!empty($comment['custom_code'])): ?><?= $comment['custom_code'] ?><?php endif; ?>
    </section>
    <?php endif; ?>
  </article>

  <?php if (setting('features', 'toc') && $toc): ?>
  <aside class="toc-sidebar">
    <div class="toc-inner">
      <span class="toc-marker" aria-hidden="true"></span>
      <div class="toc-title">目录</div>
      <nav class="toc-list">
        <?php foreach ($toc as $h): ?>
          <a class="toc-link level-<?= (int)$h['level'] ?>" href="#<?= e($h['id']) ?>" data-target="<?= e($h['id']) ?>"><?= e($h['text']) ?></a>
        <?php endforeach; ?>
      </nav>
    </div>
  </aside>
  <?php endif; ?>
</div>
