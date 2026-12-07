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

switch ($route) {
    case 'home':
        $active = 'home';
        $pageSize = max(1, (int)setting('home', 'page_size', 6));
        $result = get_posts(['page' => $pageNum, 'limit' => $pageSize]);
        $featured = setting('home', 'show_featured') ? get_posts(['featured' => true, 'limit' => max(1, (int)setting('home', 'featured_count', 3))]) : ['items' => []];
        $pagerBase = base_url() . '/?r=home&page=%d';
        $bodyFile = __DIR__ . '/views/front/home.php';
        break;

    case 'post':
        $post = get_post((int)($_GET['id'] ?? 0));
        if (!$post || ($post['status'] ?? 'published') !== 'published') {
            http_response_code(404);
            $title = '文章未找到';
            $bodyFile = __DIR__ . '/views/front/404.php';
            break;
        }
        // 浏览量 +1
        DB::get()->prepare('UPDATE posts SET views = views + 1 WHERE id = ?')->execute([$post['id']]);
        $post['views'] = (int)$post['views'] + 1;
        [$contentHtml, $toc] = markdown_with_toc($post['content']);
        $category = get_category((int)$post['category_id']);
        $prevPost = adjacent_post($post, true);
        $nextPost = adjacent_post($post, false);
        $related = [];
        if (setting('features', 'related')) {
            $related = get_posts(['category' => (int)$post['category_id'], 'limit' => 3])['items'];
            if (count($related) < 3) {
                foreach (get_posts(['limit' => 6])['items'] as $rp) {
                    if ($rp['id'] !== $post['id'] && !in_array($rp['id'], array_column($related, 'id'), true)) {
                        $related[] = $rp;
                        if (count($related) >= 3) break;
                    }
                }
            }
        }
        $title = $post['title'] . ' - ' . $site['title'];
        $bodyFile = __DIR__ . '/views/front/post.php';
        break;

    case 'category':
        $cid = (int)($_GET['id'] ?? 0);
        $category = get_category($cid);
        if (!$category) {
            http_response_code(404);
            $title = '分类未找到';
            $bodyFile = __DIR__ . '/views/front/404.php';
            break;
        }
        $result = get_posts(['category' => $cid, 'page' => $pageNum, 'limit' => max(1, (int)setting('home', 'page_size', 6))]);
        $pagerBase = base_url() . '/?r=category&id=' . $cid . '&page=%d';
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
        $archiveRaw = get_posts(['limit' => 10000])['items'];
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
        echo '<rss version="2.0"><channel>';
        echo '<title>' . e($site['title']) . '</title><link>' . e(base_url() . '/') . '</link><description>' . e($site['description']) . '</description><language>zh-CN</language>';
        foreach ($posts as $p) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $postLink = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('post', ['id' => $p['id']]);
            echo '<item><title>' . e($p['title']) . '</title><link>' . e($postLink) . '</link>';
            echo '<guid isPermaLink="false">post-' . $p['id'] . '</guid><pubDate>' . date(DATE_RSS, strtotime($p['published_at'])) . '</pubDate>';
            echo '<description>' . e(excerpt($p['content'], 200)) . '</description></item>';
        }
        echo '</channel></rss>';
        exit;

    default:
        http_response_code(404);
        $title = '页面未找到 - ' . $site['title'];
        $bodyFile = __DIR__ . '/views/front/404.php';
}

require __DIR__ . '/views/front/layout.php';
