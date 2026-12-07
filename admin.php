<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (!is_installed()) {
    redirect(base_url() . '/install.php');
}

$route = $_GET['r'] ?? 'dashboard';
$title = '后台管理';
$active = '';
$bodyFile = __DIR__ . '/views/admin/dashboard.php';

/* ---------- 登录 / 退出 ---------- */
if ($route === 'logout') {
    $_SESSION = [];
    session_destroy();
    redirect(admin_url('login'));
}

if ($route === 'login') {
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_check()) {
            $error = '表单校验失败，请刷新页面重试';
        } else {
            $ip = client_ip();
            $username = trim((string)($_POST['username'] ?? ''));
            $locked = login_lock_remaining($ip, $username);
            if ($locked > 0) {
                $error = '尝试次数过多，请 ' . ceil($locked / 60) . ' 分钟后再试';
            } else {
                $stmt = DB::get()->prepare('SELECT * FROM users WHERE username = ?');
                $stmt->execute([$username]);
                $user = $stmt->fetch();
                if ($user && password_verify((string)($_POST['password'] ?? ''), $user['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$user['id'];
                    clear_login_failures($ip, $username);
                    flash('欢迎回来，' . $user['username']);
                    redirect(admin_url('dashboard'));
                }
                $fails = record_login_failure($ip, $username);
                if ($fails >= 6) {
                    $error = '尝试次数过多，请 10 分钟后再试';
                } else {
                    $error = '用户名或密码错误';
                }
            }
        }
    }
    require __DIR__ . '/views/admin/login.php';
    exit;
}

require_login();

/* ---------- POST 动作 ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        http_response_code(403);
        exit('CSRF 校验失败，请返回表单刷新后重试');
    }

    switch ($route) {
        case 'post-save':
            $id = (int)($_POST['id'] ?? 0);
            $title = trim((string)($_POST['title'] ?? ''));
            if ($title === '') { flash('标题不能为空', 'error'); redirect(admin_url($id ? 'post-edit' : 'post-new', ['id' => $id])); }
            $data = [
                'title'       => $title,
                'slug'        => slugify((string)($_POST['slug'] ?? $title)),
                'content'     => (string)($_POST['content'] ?? ''),
                'excerpt'     => trim((string)($_POST['excerpt'] ?? '')),
                'cover'       => trim((string)($_POST['cover'] ?? '')),
                'category_id' => (int)($_POST['category_id'] ?? 0),
                'tags'        => json_encode(array_values(array_filter(array_map('trim', explode(',', (string)($_POST['tags'] ?? ''))))), JSON_UNESCAPED_UNICODE),
                'status'      => (string)($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft',
                'featured'    => !empty($_POST['featured']) ? 1 : 0,
                'sort_order'  => (int)($_POST['sort_order'] ?? 0),
                'published_at'=> !empty($_POST['published_at']) ? date('Y-m-d H:i:s', strtotime((string)$_POST['published_at'])) : date('Y-m-d H:i:s'),
            ];
            $now = date('Y-m-d H:i:s');
            try {
                if ($id) {
                    $stmt = DB::get()->prepare('UPDATE posts SET title=:title, slug=:slug, content=:content, excerpt=:excerpt, cover=:cover, category_id=:category_id, tags=:tags, status=:status, featured=:featured, sort_order=:sort_order, published_at=:published_at, updated_at=:updated_at WHERE id=:id');
                    $data['updated_at'] = $now; $data['id'] = $id;
                    $stmt->execute($data);
                } else {
                    $stmt = DB::get()->prepare('INSERT INTO posts (title, slug, content, excerpt, cover, category_id, tags, status, featured, sort_order, published_at, created_at, updated_at) VALUES (:title, :slug, :content, :excerpt, :cover, :category_id, :tags, :status, :featured, :sort_order, :published_at, :created_at, :updated_at)');
                    $data['created_at'] = $now; $data['updated_at'] = $now;
                    $stmt->execute($data);
                    $id = (int)DB::get()->lastInsertId();
                }
                flash($id ? '文章已保存' : '文章已创建');
                redirect(admin_url('post-edit', ['id' => $id]));
            } catch (Throwable $e) {
                flash('保存失败：' . $e->getMessage(), 'error');
                redirect(admin_url($id ? 'post-edit' : 'post-new', ['id' => $id]));
            }

        case 'post-delete':
            $id = (int)($_POST['id'] ?? 0);
            DB::get()->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]);
            flash('文章已删除');
            redirect(admin_url('posts'));

        case 'post-toggle':
            $id = (int)($_POST['id'] ?? 0);
            $field = ($_POST['field'] ?? '') === 'featured' ? 'featured' : 'status';
            if ($field === 'featured') {
                DB::get()->prepare('UPDATE posts SET featured = 1 - featured WHERE id = ?')->execute([$id]);
            } else {
                DB::get()->prepare("UPDATE posts SET status = CASE WHEN status = 'published' THEN 'draft' ELSE 'published' END WHERE id = ?")->execute([$id]);
            }
            flash('状态已更新');
            redirect(admin_url('posts'));

        case 'category-save':
            $name = trim((string)($_POST['name'] ?? ''));
            if ($name === '') { flash('分类名不能为空', 'error'); redirect(admin_url('categories')); }
            $id = (int)($_POST['id'] ?? 0);
            $data = [$name, slugify((string)($_POST['slug'] ?? $name)), trim((string)($_POST['description'] ?? '')), (int)($_POST['sort_order'] ?? 0)];
            try {
                if ($id) {
                    DB::get()->prepare('UPDATE categories SET name=?, slug=?, description=?, sort_order=? WHERE id=?')->execute(array_merge($data, [$id]));
                } else {
                    DB::get()->prepare('INSERT INTO categories (name, slug, description, sort_order) VALUES (?, ?, ?, ?)')->execute($data);
                }
                flash('分类已保存');
            } catch (Throwable $e) { flash('操作失败：' . $e->getMessage(), 'error'); }
            redirect(admin_url('categories'));

        case 'category-delete':
            $id = (int)($_POST['id'] ?? 0);
            DB::get()->prepare('UPDATE posts SET category_id = 0 WHERE category_id = ?')->execute([$id]);
            DB::get()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
            flash('分类已删除，其下文章已转为未分类');
            redirect(admin_url('categories'));

        case 'tag-save':
            $name = trim((string)($_POST['name'] ?? ''));
            if ($name === '') { flash('标签名不能为空', 'error'); redirect(admin_url('tags')); }
            $id = (int)($_POST['id'] ?? 0);
            $data = [$name, slugify((string)($_POST['slug'] ?? $name)), trim((string)($_POST['description'] ?? '')), (int)($_POST['sort_order'] ?? 0)];
            try {
                if ($id) {
                    DB::get()->prepare('UPDATE tags SET name=?, slug=?, description=?, sort_order=? WHERE id=?')->execute(array_merge($data, [$id]));
                } else {
                    DB::get()->prepare('INSERT INTO tags (name, slug, description, sort_order) VALUES (?, ?, ?, ?)')->execute($data);
                }
                flash('标签已保存');
            } catch (Throwable $e) { flash('操作失败：' . $e->getMessage(), 'error'); }
            redirect(admin_url('tags'));

        case 'tag-delete':
            $id = (int)($_POST['id'] ?? 0);
            $tag = DB::get()->prepare('SELECT name FROM tags WHERE id = ?');
            $tag->execute([$id]);
            $name = $tag->fetchColumn();
            if ($name) {
                $stmt = DB::get()->query('SELECT id, tags FROM posts');
                $upd = DB::get()->prepare('UPDATE posts SET tags = ? WHERE id = ?');
                foreach ($stmt->fetchAll() as $p) {
                    $tags = parse_tags($p['tags']);
                    $new = array_values(array_filter($tags, function ($t) use ($name) { return $t !== $name; }));
                    if (count($new) !== count($tags)) $upd->execute([json_encode($new, JSON_UNESCAPED_UNICODE), $p['id']]);
                }
            }
            DB::get()->prepare('DELETE FROM tags WHERE id = ?')->execute([$id]);
            flash('标签已删除');
            redirect(admin_url('tags'));

        case 'settings-save':
            $tab = (string)($_POST['tab'] ?? 'basic');
            $rows = function (string $prefix, array $keys): array {
                $list = [];
                $first = $_POST[$prefix . '_' . $keys[0]] ?? [];
                if (!is_array($first)) return [];
                foreach ($first as $i => $_) {
                    $row = [];
                    foreach ($keys as $k) $row[$k] = (string)($_POST[$prefix . '_' . $k][$i] ?? '');
                    if (array_filter($row)) $list[] = $row;
                }
                return $list;
            };

            switch ($tab) {
                case 'basic':
                    save_setting('site', [
                        'title' => trim((string)($_POST['title'] ?? '')),
                        'name' => trim((string)($_POST['name'] ?? '')),
                        'description' => trim((string)($_POST['description'] ?? '')),
                        'keywords' => trim((string)($_POST['keywords'] ?? '')),
                        'author' => trim((string)($_POST['author'] ?? '')),
                        'email' => trim((string)($_POST['email'] ?? '')),
                        'avatar' => trim((string)($_POST['avatar'] ?? '')),
                        'logo' => trim((string)($_POST['logo'] ?? '')),
                        'favicon' => trim((string)($_POST['favicon'] ?? '')),
                        'bg_image' => trim((string)($_POST['bg_image'] ?? '')),
                        'bg_repeat' => ($_POST['bg_repeat'] ?? 'repeat') === 'cover' ? 'cover' : 'repeat',
                    ]);
                    break;
                case 'home':
                    save_setting('home', [
                        'motto' => (string)($_POST['motto'] ?? ''),
                        'hero_tagline' => (string)($_POST['hero_tagline'] ?? ''),
                        'inspiring' => $rows('insp', ['content']),
                        'inspiring_timeout' => (int)($_POST['inspiring_timeout'] ?? 3500),
                        'page_size' => max(1, (int)($_POST['page_size'] ?? 6)),
                        'featured_count' => max(1, (int)($_POST['featured_count'] ?? 3)),
                        'show_featured' => !empty($_POST['show_featured']) ? 1 : 0,
                        'show_tags' => !empty($_POST['show_tags']) ? 1 : 0,
                        'hero_avatar' => !empty($_POST['hero_avatar']) ? 1 : 0,
                        'card_pin' => !empty($_POST['card_pin']) ? 1 : 0,
                        'card_author' => !empty($_POST['card_author']) ? 1 : 0,
                        'card_date' => !empty($_POST['card_date']) ? 1 : 0,
                        'card_date_top' => !empty($_POST['card_date_top']) ? 1 : 0,
                        'card_stats' => !empty($_POST['card_stats']) ? 1 : 0,
                        'card_category' => !empty($_POST['card_category']) ? 1 : 0,
                        'card_featured' => !empty($_POST['card_featured']) ? 1 : 0,
                        'card_author_text' => trim((string)($_POST['card_author_text'] ?? '')),
                    ]);
                    break;
                case 'appearance':
                    save_setting('appearance', [
                        'theme_color' => (string)($_POST['theme_color'] ?? '#4f7cff'),
                        'theme_preset' => (string)($_POST['theme_preset'] ?? 'blue'),
                        'radius' => (int)($_POST['radius'] ?? 14),
                        'default_dark' => !empty($_POST['default_dark']) ? 1 : 0,
                        'font_size' => max(12, min(22, (int)($_POST['font_size'] ?? 15))),
                        'post_width' => max(600, min(1400, (int)($_POST['post_width'] ?? 860))),
                        'custom_css' => (string)($_POST['custom_css'] ?? ''),
                    ]);
                    $siteCfg = setting('site');
                    $siteCfg['bg_image'] = trim((string)($_POST['bg_image'] ?? ''));
                    save_setting('site', $siteCfg);
                    break;
                case 'footer':
                    save_setting('footer', [
                        'copyright' => (string)($_POST['copyright'] ?? ''),
                        'message' => (string)($_POST['message'] ?? ''),
                        'icp_name' => trim((string)($_POST['icp_name'] ?? '')),
                        'icp_url' => trim((string)($_POST['icp_url'] ?? '')),
                        'police_name' => trim((string)($_POST['police_name'] ?? '')),
                        'police_url' => trim((string)($_POST['police_url'] ?? '')),
                    ]);
                    break;
                case 'announcement':
                    save_setting('announcement', [
                        'enabled' => !empty($_POST['enabled']) ? 1 : 0,
                        'title' => (string)($_POST['ann_title'] ?? '公告'),
                        'items' => $rows('ann', ['type', 'content', 'src', 'alt', 'link', 'style']),
                        'duration' => (int)($_POST['duration'] ?? 0),
                        'dismissible' => !empty($_POST['dismissible']) ? 1 : 0,
                    ]);
                    break;
                case 'nav':
                    $navRows = $rows('nav', ['text', 'link', 'target', 'children']);
                    foreach ($navRows as &$navItem) {
                        $kids = [];
                        foreach (preg_split('/\r\n|\r|\n/', (string)($navItem['children'] ?? '')) as $line) {
                            $line = trim($line);
                            if ($line === '') continue;
                            $parts = array_map('trim', explode('|', $line, 2));
                            $kids[] = ['text' => $parts[0], 'link' => $parts[1] ?? '#', 'target' => '_self'];
                        }
                        $navItem['children'] = $kids;
                    }
                    unset($navItem);
                    save_setting('navs', $navRows);
                    save_setting('navs_config', ['open_blank' => !empty($_POST['open_blank']) ? 1 : 0]);
                    break;
                case 'social':
                    save_setting('socials', $rows('social', ['icon', 'label', 'link']));
                    break;
                case 'links':
                    save_setting('links', $rows('friend', ['nickname', 'des', 'avatar', 'url']));
                    save_setting('links_page', ['description' => (string)($_POST['links_description'] ?? '')]);
                    break;
                case 'features':
                    save_setting('features', [
                        'search' => !empty($_POST['search']) ? 1 : 0,
                        'rss' => !empty($_POST['rss']) ? 1 : 0,
                        'toc' => !empty($_POST['toc']) ? 1 : 0,
                        'reading_time' => !empty($_POST['reading_time']) ? 1 : 0,
                        'related' => !empty($_POST['related']) ? 1 : 0,
                        'reward' => !empty($_POST['reward']) ? 1 : 0,
                        'reward_wechat' => trim((string)($_POST['reward_wechat'] ?? '')),
                        'reward_alipay' => trim((string)($_POST['reward_alipay'] ?? '')),
                        'sidebar' => !empty($_POST['sidebar']) ? 1 : 0,
                        'sidebar_recommend' => !empty($_POST['sidebar_recommend']) ? 1 : 0,
                        'sidebar_tags' => !empty($_POST['sidebar_tags']) ? 1 : 0,
                        'sidebar_friends' => !empty($_POST['sidebar_friends']) ? 1 : 0,
                        'sidebar_recommend_title' => trim((string)($_POST['sidebar_recommend_title'] ?? '精选文章')),
                        'sidebar_tags_title' => trim((string)($_POST['sidebar_tags_title'] ?? '标签')),
                        'stat_posts' => trim((string)($_POST['stat_posts'] ?? '')),
                        'stat_month' => trim((string)($_POST['stat_month'] ?? '')),
                        'stat_views' => trim((string)($_POST['stat_views'] ?? '')),
                        'stat_label_1' => trim((string)($_POST['stat_label_1'] ?? '博客文章')),
                        'stat_label_2' => trim((string)($_POST['stat_label_2'] ?? '本月更新')),
                        'stat_label_3' => trim((string)($_POST['stat_label_3'] ?? '累计浏览')),
                    ]);
                    break;
                case 'about':
                    save_setting('about', ['content' => (string)($_POST['about_content'] ?? '')]);
                    break;
            }
            flash('设置已保存');
            redirect(admin_url('settings', ['tab' => $tab]));

        case 'profile':
            $old = (string)($_POST['old_password'] ?? '');
            $new = (string)($_POST['new_password'] ?? '');
            $stmt = DB::get()->prepare('SELECT password_hash FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $hash = $stmt->fetchColumn();
            if (!password_verify($old, $hash)) {
                flash('原密码不正确', 'error');
            } elseif (strlen($new) < 6) {
                flash('新密码至少 6 位', 'error');
            } else {
                DB::get()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
                @unlink(dirname(DB_FILE) . '/initial-password.txt');
                flash('密码已修改');
            }
            redirect(admin_url('profile'));

        case 'backup-restore':
            if (!empty($_FILES['dbfile']['tmp_name']) && is_uploaded_file($_FILES['dbfile']['tmp_name'])) {
                $tmp = dirname(DB_FILE) . '/restore_tmp.db';
                if (($_FILES['dbfile']['size'] ?? 0) > 100 * 1024 * 1024) {
                    flash('备份文件不能超过 100MB', 'error');
                    redirect(admin_url('backup'));
                }
                if (move_uploaded_file($_FILES['dbfile']['tmp_name'], $tmp)) {
                    $header = file_get_contents($tmp, false, null, 0, 16);
                    if ($header === 'SQLite format 3' . "\0") {
                        copy(DB_FILE, dirname(DB_FILE) . '/backup-' . date('YmdHis') . '.db');
                        // 关闭旧连接并移除残留的 WAL/SHM，避免旧日志污染恢复后的新库
                        DB::close();
                        @unlink(DB_FILE . '-wal');
                        @unlink(DB_FILE . '-shm');
                        rename($tmp, DB_FILE);
                        @unlink($tmp);
                        flash('数据库已恢复，请刷新页面');
                    } else {
                        @unlink($tmp);
                        flash('不是有效的 SQLite 数据库文件', 'error');
                    }
                }
            } else {
                flash('请选择备份文件', 'error');
            }
            redirect(admin_url('backup'));

        case 'upload':
            header('Content-Type: application/json; charset=UTF-8');
            try {
                echo json_encode(['ok' => true, 'url' => upload_image($_FILES['file'] ?? [])], JSON_UNESCAPED_UNICODE);
            } catch (Throwable $e) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
            }
            exit;
    }
}

/* ---------- GET 页面路由 ---------- */
switch ($route) {
    case 'dashboard':
        $active = 'dashboard';
        $stats = [
            'posts'      => (int)DB::get()->query("SELECT COUNT(*) FROM posts WHERE status = 'published'")->fetchColumn(),
            'drafts'     => (int)DB::get()->query("SELECT COUNT(*) FROM posts WHERE status = 'draft'")->fetchColumn(),
            'categories' => (int)DB::get()->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
            'views'      => (int)DB::get()->query('SELECT COALESCE(SUM(views), 0) FROM posts')->fetchColumn(),
        ];
        $recentPosts = DB::get()->query('SELECT id, title, status, views, published_at FROM posts ORDER BY updated_at DESC LIMIT 6')->fetchAll();
        $title = '概览';
        $bodyFile = __DIR__ . '/views/admin/dashboard.php';
        break;

    case 'posts':
        $active = 'posts';
        $statusFilter = (string)($_GET['status'] ?? 'all');
        $opts = ['status' => 'all', 'page' => max(1, (int)($_GET['page'] ?? 1)), 'limit' => 12, 'order' => 'p.updated_at DESC, p.id DESC'];
        if ($statusFilter !== 'all') $opts['status'] = $statusFilter;
        if (!empty($_GET['q'])) $opts['search'] = trim((string)$_GET['q']);
        $result = get_posts($opts);
        $title = '文章管理';
        $bodyFile = __DIR__ . '/views/admin/posts.php';
        break;

    case 'post-new':
        $active = 'posts';
        $post = null;
        $categories = get_categories();
        $title = '新建文章';
        $bodyFile = __DIR__ . '/views/admin/post-form.php';
        break;

    case 'post-edit':
        $active = 'posts';
        $post = get_post((int)($_GET['id'] ?? 0));
        if (!$post) { flash('文章不存在', 'error'); redirect(admin_url('posts')); }
        $categories = get_categories();
        $title = '编辑文章';
        $bodyFile = __DIR__ . '/views/admin/post-form.php';
        break;

    case 'post-preview':
        $previewHtml = markdown_to_html((string)($_POST['content'] ?? ''));
        $previewTitle = (string)($_POST['title'] ?? '预览');
        require __DIR__ . '/views/admin/preview.php';
        exit;

    case 'categories':
        $active = 'categories';
        $categories = get_categories();
        $title = '分类管理';
        $bodyFile = __DIR__ . '/views/admin/categories.php';
        break;

    case 'tags':
        $active = 'tags';
        $tags = get_tags();
        $title = '标签管理';
        $bodyFile = __DIR__ . '/views/admin/tags.php';
        break;

    case 'settings':
        $active = 'settings';
        $tab = (string)($_GET['tab'] ?? 'basic');
        $title = '站点设置';
        $bodyFile = __DIR__ . '/views/admin/settings.php';
        break;

    case 'profile':
        $active = 'profile';
        $adminUser = current_admin_user();
        $title = '账号设置';
        $bodyFile = __DIR__ . '/views/admin/profile.php';
        break;

    case 'backup':
        $active = 'backup';
        $dbSize = file_exists(DB_FILE) ? filesize(DB_FILE) : 0;
        $title = '数据备份';
        $bodyFile = __DIR__ . '/views/admin/backup.php';
        break;

    case 'download-db':
        if (!file_exists(DB_FILE)) { flash('数据库文件不存在', 'error'); redirect(admin_url('backup')); }
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="blog-' . date('YmdHis') . '.db"');
        header('Content-Length: ' . filesize(DB_FILE));
        readfile(DB_FILE);
        exit;

    default:
        http_response_code(404);
        $title = '页面不存在';
        $bodyFile = __DIR__ . '/views/admin/404.php';
}

require __DIR__ . '/views/admin/layout.php';
