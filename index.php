<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (!is_installed()) {
    redirect(base_url() . '/install.php');
}

$route   = $_GET['r'] ?? 'home';
$site    = setting('site');
$title   = $site['title'] ?? '我的博客';
$active  = '';
$toc     = [];
$bodyFile = __DIR__ . '/views/front/home.php';
$pageNum = max(1, (int)($_GET['page'] ?? 1));
$metaDescription = $site['description'] ?? '';
$metaImage = '';
$canonical = '';
$ogType = 'website';

switch ($route) {
    case 'home':
        $active = 'home';
        $pageSize = max(1, (int)setting('home', 'page_size', 6));
        $featured = setting('home', 'show_featured') ? get_posts(['featured' => true, 'limit' => max(1, (int)setting('home', 'featured_count', 3))]) : ['items' => []];
        // 首页第一页主列表排除已在精选区展示的文章，避免重复出现
        $excludeIds = ($pageNum === 1 && $featured['items']) ? array_column($featured['items'], 'id') : [];
        $result = get_posts(['page' => $pageNum, 'limit' => $pageSize, 'exclude_ids' => $excludeIds]);
        $pagerBase = base_url() . '/?r=home&page=%d';
        $bodyFile = __DIR__ . '/views/front/home.php';
        break;

    case 'post':
        $post = !empty($_GET['slug']) ? get_post_by_slug((string)$_GET['slug']) : get_post((int)($_GET['id'] ?? 0));
        if (!$post || ($post['status'] ?? 'published') !== 'published' || $post['published_at'] > date('Y-m-d H:i:s')) {
            http_response_code(404);
            $title = '文章未找到';
            $bodyFile = __DIR__ . '/views/front/404.php';
            break;
        }
        // 浏览量：登录状态、爬虫、同会话 30 分钟内重复访问不计数
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        $isBot = (bool)preg_match('/bot|crawler|spider|slurp|bingpreview|facebookexternalhit/i', $ua);
        $seenKey = 'viewed_' . (int)$post['id'];
        if (!is_logged_in() && !$isBot && (($_SESSION[$seenKey] ?? 0) < time() - 1800)) {
            DB::get()->prepare('UPDATE posts SET views = views + 1 WHERE id = ?')->execute([$post['id']]);
            $post['views'] = (int)$post['views'] + 1;
            $_SESSION[$seenKey] = time();
        }
        [$contentHtml, $toc] = markdown_with_toc($post['content']);
        $category = get_category((int)$post['category_id']);
        $prevPost = adjacent_post($post, true);
        $nextPost = adjacent_post($post, false);
        $related = [];
        if (setting('features', 'related')) {
            $related = get_posts(['category' => (int)$post['category_id'], 'limit' => 3, 'exclude_id' => (int)$post['id']])['items'];
            if (count($related) < 3) {
                foreach (get_posts(['limit' => 6, 'exclude_id' => (int)$post['id']])['items'] as $rp) {
                    if ($rp['id'] !== $post['id'] && !in_array($rp['id'], array_column($related, 'id'), true)) {
                        $related[] = $rp;
                        if (count($related) >= 3) break;
                    }
                }
            }
        }
        $title = $post['title'] . ' - ' . $site['title'];
        $metaDescription = $post['excerpt'] ?: excerpt($post['content'], 160);
        $coverUrl = post_cover($post);
        $metaImage = $coverUrl !== '' ? (preg_match('#^https?://#i', $coverUrl) ? $coverUrl : site_base_url() . resolve_link($coverUrl)) : '';
        $canonical = site_base_url() . post_url($post);
        $ogType = 'article';
        $bodyFile = __DIR__ . '/views/front/post.php';
        break;

    case 'category':
        $category = !empty($_GET['slug']) ? get_category_by_slug((string)$_GET['slug']) : get_category((int)($_GET['id'] ?? 0));
        $cid = $category ? (int)$category['id'] : 0;
        if (!$category) {
            http_response_code(404);
            $title = '分类未找到';
            $bodyFile = __DIR__ . '/views/front/404.php';
            break;
        }
        $result = get_posts(['category' => $cid, 'page' => $pageNum, 'limit' => max(1, (int)setting('home', 'page_size', 6))]);
        $pagerBase = base_url() . '/?r=category&' . (!empty($category['slug']) ? 'slug=' . rawurlencode($category['slug']) : 'id=' . $cid) . '&page=%d';
        $title = $category['name'] . ' - ' . $site['title'];
        $bodyFile = __DIR__ . '/views/front/listing.php';
        break;

    case 'tag':
        $tagName = trim((string)($_GET['name'] ?? ''));
        $result = get_posts(['tag' => $tagName, 'page' => $pageNum, 'limit' => max(1, (int)setting('home', 'page_size', 6))]);
        $pagerBase = base_url() . '/?r=tag&name=' . rawurlencode($tagName) . '&page=%d';
        $title = '标签：' . $tagName . ' - ' . $site['title'];
        $bodyFile = __DIR__ . '/views/front/listing.php';
        break;

    case 'categories':
        $active = 'categories';
        $categories = get_categories();
        $title = '分类 - ' . $site['title'];
        $bodyFile = __DIR__ . '/views/front/categories.php';
        break;

    case 'tags':
        $active = 'tags';
        $tags = get_tags();
        $title = '标签 - ' . $site['title'];
        $bodyFile = __DIR__ . '/views/front/tags.php';
        break;

    case 'archive':
        $active = 'archive';
        $archiveRaw = DB::get()->prepare("SELECT id, title, slug, published_at FROM posts WHERE status = 'published' AND published_at <= ? ORDER BY published_at DESC, id DESC");
        $archiveRaw->execute([date('Y-m-d H:i:s')]);
        $archiveRaw = $archiveRaw->fetchAll();
        $archive = [];
        foreach ($archiveRaw as $p) {
            $ym = substr($p['published_at'], 0, 7);
            $archive[$ym][] = $p;
        }
        $title = '归档 - ' . $site['title'];
        $bodyFile = __DIR__ . '/views/front/archive.php';
        break;

    case 'about':
        $active = 'about';
        [$aboutHtml, $toc] = markdown_with_toc((string)setting('about', 'content', ''));
        $title = '关于 - ' . $site['title'];
        $bodyFile = __DIR__ . '/views/front/about.php';
        break;

    case 'links':
        $active = 'links';
        $friendLinks = setting('links');
        if (!is_array($friendLinks)) $friendLinks = [];
        $title = '友链 - ' . $site['title'];
        $bodyFile = __DIR__ . '/views/front/links.php';
        break;

    case 'search':
        if (!setting('features', 'search')) {
            http_response_code(404);
            $title = '页面未找到 - ' . $site['title'];
            $bodyFile = __DIR__ . '/views/front/404.php';
            break;
        }
        $keyword = trim((string)($_GET['q'] ?? ''));
        $result = $keyword !== '' ? get_posts(['search' => $keyword, 'page' => $pageNum, 'limit' => max(1, (int)setting('home', 'page_size', 6))]) : ['items' => [], 'total' => 0, 'pages' => 1, 'page' => 1];
        $pagerBase = base_url() . '/?r=search&q=' . rawurlencode($keyword) . '&page=%d';
        $title = '搜索 - ' . $site['title'];
        $bodyFile = __DIR__ . '/views/front/search.php';
        break;

    case 'rss':
        if (!setting('features', 'rss')) {
            http_response_code(404); exit('RSS 未开启');
        }
        header('Content-Type: application/rss+xml; charset=UTF-8');
        $posts = get_posts(['limit' => 20])['items'];
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<rss version="2.0" xmlns:content="http://purl.org/rss/1.0/modules/content/"><channel>';
        $root = site_base_url();
        echo '<title>' . e($site['title']) . '</title><link>' . e($root . '/') . '</link><description>' . e($site['description']) . '</description><language>zh-CN</language>';
        foreach ($posts as $p) {
            $postLink = $root . post_url($p);
            echo '<item><title>' . e($p['title']) . '</title><link>' . e($postLink) . '</link>';
            echo '<guid isPermaLink="true">' . e($postLink) . '</guid><pubDate>' . date(DATE_RSS, strtotime($p['published_at'])) . '</pubDate>';
            echo '<description>' . e($p['excerpt'] ?: excerpt($p['content'], 200)) . '</description>';
            echo '<content:encoded><![CDATA[' . str_replace(']]>', ']]&gt;', markdown_to_html($p['content'])) . ']]></content:encoded></item>';
        }
        echo '</channel></rss>';
        exit;

    case 'sitemap':
        header('Content-Type: application/xml; charset=UTF-8');
        $root = site_base_url();
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach (['home','archive','categories','tags','about','links'] as $r) {
            echo '<url><loc>' . e($root . url($r)) . '</loc></url>';
        }
        $stmt = DB::get()->prepare("SELECT id, slug, updated_at FROM posts WHERE status = 'published' AND published_at <= ? ORDER BY published_at DESC LIMIT 5000");
        $stmt->execute([date('Y-m-d H:i:s')]);
        foreach ($stmt->fetchAll() as $p) {
            echo '<url><loc>' . e($root . post_url($p)) . '</loc><lastmod>' . e(substr($p['updated_at'], 0, 10)) . '</lastmod></url>';
        }
        echo '</urlset>';
        exit;

    case 'robots':
        header('Content-Type: text/plain; charset=UTF-8');
        echo "User-agent: *\nAllow: /\nDisallow: /admin.php\nDisallow: /install.php\nDisallow: /data/\n";
        echo 'Sitemap: ' . site_base_url() . url('sitemap') . "\n";
        exit;

    default:
        http_response_code(404);
        $title = '页面未找到 - ' . $site['title'];
        $bodyFile = __DIR__ . '/views/front/404.php';
}

require __DIR__ . '/views/front/layout.php';
