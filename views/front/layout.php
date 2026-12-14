<?php
$ann      = setting('announcement');
$navs     = setting('navs') ?: [];
$navBlank = !empty(setting('navs_config', 'open_blank'));
$socials  = setting('socials') ?: [];
$footer   = setting('footer');
$appear   = setting('appearance');
$features = setting('features');
$themeRgb = hex_to_rgb($appear['theme_color'] ?? '#4f7cff');
$annKey   = md5(json_encode($ann, JSON_UNESCAPED_UNICODE));
?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="<?= setting('appearance', 'default_dark') ? 'dark' : 'light' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($metaDescription ?? ($site['description'] ?? '')) ?>">
<meta property="og:type" content="<?= e($ogType ?? 'website') ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($metaDescription ?? ($site['description'] ?? '')) ?>">
<meta property="og:site_name" content="<?= e($site['title'] ?? '') ?>">
<?php if (!empty($metaImage)): ?><meta property="og:image" content="<?= e($metaImage) ?>"><?php endif; ?>
<?php if (!empty($canonical)): ?><link rel="canonical" href="<?= e($canonical) ?>"><meta property="og:url" content="<?= e($canonical) ?>"><?php endif; ?>
<meta name="twitter:card" content="<?= !empty($metaImage) ? 'summary_large_image' : 'summary' ?>">
<meta name="keywords" content="<?= e($site['keywords'] ?? '') ?>">
<?php if (!empty($site['favicon'])): ?>
<link rel="icon" href="<?= e(resolve_link($site['favicon'])) ?>">
<?php endif; ?>
<?php if (setting('features', 'rss')): ?>
<link rel="alternate" type="application/rss+xml" title="<?= e($site['title']) ?> RSS" href="<?= e(url('rss')) ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('assets/front.css')) ?>">
<style>
:root{
  --brand-rgb: <?= $themeRgb ?>;
  --brand: rgb(var(--brand-rgb));
  --radius: <?= (int)($appear['radius'] ?? 14) ?>px;
  --font-size: <?= (int)($appear['font_size'] ?? 15) ?>px;
  --post-width: <?= (int)($appear['post_width'] ?? 860) ?>px;
  --site-bg: <?= css_url($site['bg_image'] ?? '') ?>;
  --bg-size: <?= ($site['bg_repeat'] ?? 'repeat') === 'cover' ? 'cover' : 'auto' ?>;
  --bg-repeat: <?= ($site['bg_repeat'] ?? 'repeat') === 'cover' ? 'no-repeat' : 'repeat' ?>;
}
<?= str_ireplace('</style', '<\\/style', (string)($appear['custom_css'] ?? '')) ?>
</style>
</head>
<body>
<a class="skip-link" href="#main">跳到正文</a>

<header class="site-header at-top">
  <div class="header-inner">
    <a class="brand" href="<?= e(url('home')) ?>">
      <?php if (!empty($site['logo'])): ?>
        <img class="brand-logo" src="<?= e(resolve_link($site['logo'])) ?>" alt="logo">
      <?php endif; ?>
      <span><?= e($site['name'] ?: $site['title']) ?></span>
    </a>

    <?php if (setting('features', 'search')): ?>
    <a class="nav-search" href="<?= e(url('search')) ?>" title="搜索">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <span>Search</span><kbd>Ctrl K</kbd>
    </a>
    <?php endif; ?>

    <nav class="main-nav" id="main-nav">
      <?php foreach ($navs as $nav): ?>
        <?php
          $link = resolve_link($nav['link'] ?? '#');
          $isActive = $active && str_contains($link, 'r=' . $active);
        ?>
        <?php $children = $nav['children'] ?? []; if (!is_array($children)) $children = []; ?>
        <?php if ($children): ?>
          <div class="nav-dropdown">
            <a class="nav-link<?= $isActive ? ' active' : '' ?>" href="<?= e($link) ?>" target="<?= e($navBlank ? '_blank' : ($nav['target'] ?? '_self')) ?>"><?= e($nav['text'] ?? '') ?><span class="nav-caret">▾</span></a>
            <div class="dropdown-menu">
              <?php foreach ($children as $child): ?>
                <a href="<?= e(resolve_link($child['link'] ?? '#')) ?>" target="<?= e($navBlank ? '_blank' : ($child['target'] ?? '_self')) ?>"><?= e($child['text'] ?? '') ?></a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php else: ?>
          <a class="nav-link<?= $isActive ? ' active' : '' ?>" href="<?= e($link) ?>" target="<?= e($navBlank ? '_blank' : ($nav['target'] ?? '_self')) ?>"><?= e($nav['text'] ?? '') ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>

    <div class="header-actions">
      <a class="admin-entry" href="<?= e(admin_url('dashboard')) ?>" title="<?= is_logged_in() ? '进入后台管理' : '登录后台' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-2 2-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21h-2.8v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.9.3l-.1.1-2-2 .1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H5v-2.8h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.9l-.1-.1 2-2 .1.1a1.7 1.7 0 0 0 1.9.3H11a1.7 1.7 0 0 0 1-1.5V5h2.8v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1 2 2-.1.1a1.7 1.7 0 0 0-.3 1.9v.1a1.7 1.7 0 0 0 1.5 1H21v2.8h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>
        <?= is_logged_in() ? '后台' : '登录' ?>
      </a>
      <button class="icon-btn" id="theme-toggle" title="切换明暗主题" aria-label="切换明暗主题">
        <svg class="sun-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
        <svg class="moon-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
      </button>
      <div class="header-social">
        <?php foreach ($socials as $s): ?>
          <a href="<?= e(resolve_link($s['link'] ?? '#')) ?>" title="<?= e($s['label'] ?? '') ?>" target="_blank" rel="noopener" aria-label="<?= e($s['label'] ?? '') ?>">
            <?= icon_svg($s['icon'] ?? 'link') ?>
          </a>
        <?php endforeach; ?>
      </div>
      <button class="icon-btn menu-toggle" id="menu-toggle" aria-label="菜单">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
      </button>
    </div>
  </div>
</header>

<main id="main">
  <?php require $bodyFile; ?>
</main>

<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-message"><?= e($footer['message'] ?? '') ?></div>
    <div class="footer-links">
      <?php if (!empty($footer['icp_name'])): ?>
        <a href="<?= e(resolve_link($footer['icp_url'])) ?>" target="_blank" rel="noopener"><?= e($footer['icp_name']) ?></a>
      <?php endif; ?>
      <?php if (!empty($footer['police_name'])): ?>
        <a href="<?= e(resolve_link($footer['police_url'])) ?>" target="_blank" rel="noopener"><?= e($footer['police_name']) ?></a>
      <?php endif; ?>
    </div>
    <div class="footer-copyright"><?= e($footer['copyright'] ?? '') ?></div>
  </div>
</footer>

<?php if (!empty($ann['enabled']) && !empty($ann['items'])): ?>
<div class="announcement" id="announcement" data-key="<?= e($annKey) ?>" data-duration="<?= (int)($ann['duration'] ?? 0) ?>">
  <div class="ann-card">
    <div class="ann-title">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
      <span><?= e($ann['title'] ?: '公告') ?></span>
      <?php if (!empty($ann['dismissible'])): ?><button class="ann-close" id="ann-close" aria-label="关闭">×</button><?php endif; ?>
    </div>
    <div class="ann-body">
      <?php $annBtnIndex = 0; foreach ($ann['items'] as $item): ?>
        <?php
          $type = $item['type'] ?? 'text';
          $safeStyle = safe_inline_style((string)($item['style'] ?? ''));
          $style = $safeStyle !== '' ? ' style="' . e($safeStyle) . '"' : '';
        ?>
        <?php if ($type === 'image' && !empty($item['src'])): ?>
          <div class="ann-item"<?= $style ?>><?php if (!empty($item['link'])): ?><a href="<?= e(resolve_link($item['link'])) ?>" target="_blank" rel="noopener"><?php endif; ?><img src="<?= e(resolve_link($item['src'])) ?>" alt="<?= e($item['alt'] ?? '') ?>"><?php if (!empty($item['link'])): ?></a><?php endif; ?></div>
        <?php elseif ($type === 'button'): ?>
          <div class="ann-item"<?= $style ?>><a class="ann-button ann-button-<?= (++$annBtnIndex) % 2 === 1 ? 'blue' : 'green' ?>" href="<?= e(resolve_link($item['link'] ?? '#')) ?>" target="_blank" rel="noopener"><?= e($item['content'] ?? '') ?></a></div>
        <?php else: ?>
          <div class="ann-item"<?= $style ?>><?= e($item['content'] ?? '') ?></div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<script src="<?= e(asset('assets/front.js')) ?>"></script>
</body>
</html>
