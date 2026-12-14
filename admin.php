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
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
        redirect(admin_url('dashboard'));
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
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
            $username = trim(post_str('username', ''));
            $locked = login_lock_remaining($ip, $username);
            if ($locked > 0) {
                $error = '尝试次数过多，请 ' . ceil($locked / 60) . ' 分钟后再试';
            } else {
                $stmt = DB::get()->prepare('SELECT * FROM users WHERE username = ?');
                $stmt->execute([$username]);
                $user = $stmt->fetch();
                if ($user && password_verify(post_str('password', ''), $user['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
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
            $title = trim(post_str('title', ''));
            if ($title === '') { flash('标题不能为空', 'error'); redirect(admin_url($id ? 'post-edit' : 'post-new', ['id' => $id])); }
            $data = [
                'title'       => $title,
                'slug'        => unique_slug('posts', slugify((string)($_POST['slug'] ?? $title)), $id),
                'content'     => post_str('content', ''),
                'excerpt'     => trim(post_str('excerpt', '')),
                'cover'       => trim(post_str('cover', '')),
                'category_id' => (int)($_POST['category_id'] ?? 0),
                'tags'        => json_encode(array_values(array_filter(array_map('trim', explode(',', post_str('tags', ''))))), JSON_UNESCAPED_UNICODE),
                'status'      => post_str('status', 'draft') === 'published' ? 'published' : 'draft',
                'featured'    => !empty($_POST['featured']) ? 1 : 0,
                'sort_order'  => (int)($_POST['sort_order'] ?? 0),
                'published_at'=> (function () { $ts = strtotime(post_str('published_at')); return $ts ? date('Y-m-d H:i:s', $ts) : date('Y-m-d H:i:s'); })(),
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
                flash('保存失败，请检查标题与别名是否重复后重试', 'error');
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
            $name = trim(post_str('name', ''));
            if ($name === '') { flash('分类名不能为空', 'error'); redirect(admin_url('categories')); }
            $id = (int)($_POST['id'] ?? 0);
            $data = [$name, unique_slug('categories', slugify(is_string($_POST['slug'] ?? null) && $_POST['slug'] !== '' ? $_POST['slug'] : $name), $id), trim(post_str('description', '')), (int)($_POST['sort_order'] ?? 0)];
            try {
                if ($id) {
                    DB::get()->prepare('UPDATE categories SET name=?, slug=?, description=?, sort_order=? WHERE id=?')->execute(array_merge($data, [$id]));
                } else {
                    DB::get()->prepare('INSERT INTO categories (name, slug, description, sort_order) VALUES (?, ?, ?, ?)')->execute($data);
                }
                flash('分类已保存');
            } catch (Throwable $e) { flash('操作失败，名称可能已存在', 'error'); }
            redirect(admin_url('categories'));

        case 'category-delete':
            $id = (int)($_POST['id'] ?? 0);
            $db = DB::get(); $db->beginTransaction();
            try {
                $db->prepare('UPDATE posts SET category_id = 0 WHERE category_id = ?')->execute([$id]);
                $db->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
                $db->commit();
            } catch (Throwable $e) { $db->rollBack(); flash('删除失败，请重试', 'error'); redirect(admin_url('categories')); }
            flash('分类已删除，其下文章已转为未分类');
            redirect(admin_url('categories'));

        case 'tag-save':
            $name = trim(post_str('name'));
            if ($name === '') { flash('标签名不能为空', 'error'); redirect(admin_url('tags')); }
            $id = (int)($_POST['id'] ?? 0);
            $data = [$name, unique_slug('tags', slugify(post_str('slug', $name)), $id), trim(post_str('description')), (int)($_POST['sort_order'] ?? 0)];
            try {
                $db = DB::get(); $db->beginTransaction();
                $oldName = null;
                if ($id) {
                    $q = $db->prepare('SELECT name FROM tags WHERE id = ?'); $q->execute([$id]);
                    $oldName = $q->fetchColumn();
                    $db->prepare('UPDATE tags SET name=?, slug=?, description=?, sort_order=? WHERE id=?')->execute(array_merge($data, [$id]));
                } else {
                    $db->prepare('INSERT INTO tags (name, slug, description, sort_order) VALUES (?, ?, ?, ?)')->execute($data);
                }
                // 改名时同步文章里的标签 JSON，避免新旧标签并存
                if ($oldName && $oldName !== $name) {
                    $upd = $db->prepare('UPDATE posts SET tags = ? WHERE id = ?');
                    foreach ($db->query('SELECT id, tags FROM posts')->fetchAll() as $p) {
                        $tags = parse_tags($p['tags']);
                        if (in_array($oldName, $tags, true)) {
                            $tags = array_values(array_unique(array_map(function ($t) use ($oldName, $name) { return $t === $oldName ? $name : $t; }, $tags)));
                            $upd->execute([json_encode($tags, JSON_UNESCAPED_UNICODE), $p['id']]);
                        }
                    }
                }
                $db->commit();
                flash('标签已保存');
            } catch (Throwable $e) {
                if (DB::get()->inTransaction()) DB::get()->rollBack();
                flash('操作失败，标签名可能已存在', 'error');
            }
            redirect(admin_url('tags'));

        case 'tag-delete':
            $id = (int)($_POST['id'] ?? 0);
            $tag = DB::get()->prepare('SELECT name FROM tags WHERE id = ?');
            $tag->execute([$id]);
            $name = $tag->fetchColumn();
            DB::get()->beginTransaction();
            DB::get()->beginTransaction();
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
            DB::get()->commit();
            flash('标签已删除');
            redirect(admin_url('tags'));

        case 'settings-save':
            $tab = post_str('tab', 'basic');
            $rows = function (string $prefix, array $keys): array {
                $list = [];
                $first = $_POST[$prefix . '_' . $keys[0]] ?? [];
                if (!is_array($first)) return [];
                foreach ($first as $i => $_) {
                    $row = [];
                    foreach ($keys as $k) { $v = $_POST[$prefix . '_' . $k][$i] ?? ''; $row[$k] = is_string($v) ? $v : ''; }
                    if (array_filter($row)) $list[] = $row;
                }
                return $list;
            };

            switch ($tab) {
                case 'basic':
                    $oldSite = setting('site');
                    save_setting('site', array_merge(is_array($oldSite) ? $oldSite : [], [
                        'title' => trim(post_str('title', '')),
                        'name' => trim(post_str('name', '')),
                        'description' => trim(post_str('description', '')),
                        'keywords' => trim(post_str('keywords', '')),
                        'author' => trim(post_str('author', '')),
                        'email' => trim(post_str('email', '')),
                        'avatar' => trim(post_str('avatar', '')),
                        'logo' => trim(post_str('logo', '')),
                        'favicon' => trim(post_str('favicon', '')),
                        'site_url' => rtrim(trim(post_str('site_url', '')), '/'),
                    ]));
                    break;
                case 'home':
                    save_setting('home', [
                        'motto' => post_str('motto', ''),
                        'hero_tagline' => post_str('hero_tagline', ''),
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
                        'card_author_text' => trim(post_str('card_author_text', '')),
                    ]);
                    break;
                case 'appearance':
                    save_setting('appearance', [
                        'theme_color' => post_str('theme_color', '#4f7cff'),
                        'theme_preset' => post_str('theme_preset', 'blue'),
                        'radius' => (int)($_POST['radius'] ?? 14),
                        'default_dark' => !empty($_POST['default_dark']) ? 1 : 0,
                        'font_size' => max(12, min(22, (int)($_POST['font_size'] ?? 15))),
                        'post_width' => max(600, min(1400, (int)($_POST['post_width'] ?? 860))),
                        'custom_css' => post_str('custom_css', ''),
                    ]);
                    $siteCfg = setting('site');
                    $siteCfg['bg_image'] = trim(post_str('bg_image', ''));
                    $siteCfg['bg_repeat'] = post_str('bg_repeat', 'repeat') === 'cover' ? 'cover' : 'repeat';
                    save_setting('site', $siteCfg);
                    break;
                case 'footer':
                    save_setting('footer', [
                        'copyright' => post_str('copyright', ''),
                        'message' => post_str('message', ''),
                        'icp_name' => trim(post_str('icp_name', '')),
                        'icp_url' => trim(post_str('icp_url', '')),
                        'police_name' => trim(post_str('police_name', '')),
                        'police_url' => trim(post_str('police_url', '')),
                    ]);
                    break;
                case 'announcement':
                    save_setting('announcement', [
                        'enabled' => !empty($_POST['enabled']) ? 1 : 0,
                        'title' => post_str('ann_title', '公告'),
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
                    save_setting('links_page', ['description' => post_str('links_description', '')]);
                    break;
                case 'features':
                    save_setting('features', [
                        'search' => !empty($_POST['search']) ? 1 : 0,
                        'rss' => !empty($_POST['rss']) ? 1 : 0,
                        'toc' => !empty($_POST['toc']) ? 1 : 0,
                        'reading_time' => !empty($_POST['reading_time']) ? 1 : 0,
                        'related' => !empty($_POST['related']) ? 1 : 0,
                        'reward' => !empty($_POST['reward']) ? 1 : 0,
                        'reward_wechat' => trim(post_str('reward_wechat', '')),
                        'reward_alipay' => trim(post_str('reward_alipay', '')),
                        'sidebar' => !empty($_POST['sidebar']) ? 1 : 0,
                        'sidebar_recommend' => !empty($_POST['sidebar_recommend']) ? 1 : 0,
                        'sidebar_tags' => !empty($_POST['sidebar_tags']) ? 1 : 0,
                        'sidebar_friends' => !empty($_POST['sidebar_friends']) ? 1 : 0,
                        'sidebar_recommend_title' => trim(post_str('sidebar_recommend_title', '精选文章')),
                        'sidebar_tags_title' => trim(post_str('sidebar_tags_title', '标签')),
                        'stat_posts' => trim(post_str('stat_posts', '')),
                        'stat_month' => trim(post_str('stat_month', '')),
                        'stat_views' => trim(post_str('stat_views', '')),
                        'stat_label_1' => trim((string)($_POST['stat_label_1'] ?? '博客文章')),
                        'stat_label_2' => trim((string)($_POST['stat_label_2'] ?? '本月更新')),
                        'stat_label_3' => trim((string)($_POST['stat_label_3'] ?? '累计浏览')),
                    ]);
                    break;
                case 'comment':
                    save_setting('comment', [
                        'enabled' => !empty($_POST['comment_enabled']) ? 1 : 0,
                        'provider' => post_str('comment_provider', 'giscus') === 'custom' ? 'custom' : 'giscus',
                        'giscus_repo' => trim(post_str('giscus_repo')),
                        'giscus_repo_id' => trim(post_str('giscus_repo_id')),
                        'giscus_category' => trim(post_str('giscus_category', 'General')) ?: 'General',
                        'giscus_category_id' => trim(post_str('giscus_category_id')),
                        'giscus_theme' => trim(post_str('giscus_theme', 'preferred_color_scheme')) ?: 'preferred_color_scheme',
                        'custom_code' => post_str('comment_custom_code'),
                    ]);
                    break;
                case 'about':
                    save_setting('about', ['content' => post_str('about_content', '')]);
                    break;
                default:
                    flash('未知的设置页，未保存任何内容', 'error');
                    redirect(admin_url('settings'));
            }
            flash('设置已保存');
            redirect(admin_url('settings', ['tab' => $tab]));

        case 'profile':
            $old = post_str('old_password', '');
            $new = post_str('new_password', '');
            $confirmPw = post_str('confirm_password');
            $stmt = DB::get()->prepare('SELECT password_hash FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $hash = $stmt->fetchColumn();
            if (!password_verify($old, $hash)) {
                flash('原密码不正确', 'error');
            } elseif (strlen($new) < 8) {
                flash('新密码至少 8 位', 'error');
            } elseif ($new !== $confirmPw) {
                flash('两次输入的新密码不一致', 'error');
            } else {
                DB::get()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
                session_regenerate_id(true);
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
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
                    $valid = $header === 'SQLite format 3' . "\0";
                    if ($valid) {
                        try {
                            $check = new PDO('sqlite:' . $tmp, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                            $integrity = $check->query('PRAGMA integrity_check')->fetchColumn();
                            $tables = $check->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
                            $valid = $integrity === 'ok' && count(array_intersect(['posts','settings','users','categories','tags'], $tables)) === 5;
                            $check = null;
                        } catch (Throwable $e) { $valid = false; }
                    }
                    if ($valid) {
                        DB::get()->exec('PRAGMA wal_checkpoint(TRUNCATE)');
                        copy(DB_FILE, dirname(DB_FILE) . '/backup-' . date('YmdHis') . '.db');
                        // 关闭旧连接并移除残留的 WAL/SHM，避免旧日志污染恢复后的新库
                        DB::close();
                        @unlink(DB_FILE . '-wal');
                        @unlink(DB_FILE . '-shm');
                        rename($tmp, DB_FILE);
                        @unlink($tmp);
                        $_SESSION = [];
                        session_regenerate_id(true);
                        flash('数据库已恢复，请重新登录');
                    } else {
                        @unlink($tmp);
                        flash('不是有效的博客备份文件（需包含 posts/settings/users 等表）', 'error');
                    }
                }
            } else {
                flash('请选择备份文件', 'error');
            }
            redirect(admin_url('backup'));

        case 'upgrade-upload':
            $fail = function (string $msg): void {
                flash('升级失败：' . $msg, 'error');
                redirect(admin_url('upgrade'));
            };
            if (!class_exists('ZipArchive')) $fail('服务器未启用 ZipArchive 扩展，请在宝塔 PHP 设置里开启 zip 扩展');
            if (empty($_FILES['package']['tmp_name']) || !is_uploaded_file($_FILES['package']['tmp_name'])) $fail('请选择升级包文件');
            if (!empty($_FILES['package']['error'])) $fail('上传失败（错误码 ' . (int)$_FILES['package']['error'] . '），文件可能超过服务器限制');
            if (filesize($_FILES['package']['tmp_name']) > 50 * 1024 * 1024) $fail('升级包不能超过 50MB');

            $zip = new ZipArchive();
            if ($zip->open($_FILES['package']['tmp_name']) !== true) $fail('不是有效的 zip 压缩包');
            if ($zip->numFiles > 2000) { $zip->close(); $fail('压缩包文件数量异常'); }

            // 识别根目录前缀（支持 zip 内套一层文件夹）并校验结构与路径安全
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $n = str_replace('\\', '/', (string)$zip->getNameIndex($i));
                if ($n === '' || $n[0] === '/' || strpos($n, '../') !== false || strpos($n, ':') !== false) {
                    $zip->close(); $fail('压缩包包含不安全路径：' . $n);
                }
                $names[] = $n;
            }
            $prefix = '';
            if (!in_array('index.php', $names, true)) {
                foreach ($names as $n) {
                    if (preg_match('#^([^/]+)/index\.php$#', $n, $m)) { $prefix = $m[1] . '/'; break; }
                }
            }
            foreach (['index.php', 'admin.php', 'includes/bootstrap.php'] as $need) {
                if (!in_array($prefix . $need, $names, true)) { $zip->close(); $fail('压缩包结构不对，缺少 ' . $need); }
            }

            $root = __DIR__;
            $staging = dirname(DB_FILE) . '/upgrade_tmp_' . date('YmdHis');
            if (!mkdir($staging, 0755, true) && !is_dir($staging)) { $zip->close(); $fail('无法创建临时目录，请检查 data/ 权限'); }
            if (!$zip->extractTo($staging)) { $zip->close(); $fail('解压失败'); }
            $zip->close();
            $srcRoot = $prefix !== '' ? $staging . '/' . rtrim($prefix, '/') : $staging;

            // 升级前备份当前程序文件（不含 data/uploads 内容）
            $backupFile = dirname(DB_FILE) . '/backup-code-' . date('YmdHis') . '.zip';
            $bz = new ZipArchive();
            if ($bz->open($backupFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                $it = new RecursiveIteratorIterator(
                    new RecursiveCallbackFilterIterator(
                        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
                        function ($cur) use ($root) {
                            $rel = str_replace('\\', '/', substr($cur->getPathname(), strlen($root) + 1));
                            return !preg_match('#^(data|uploads|\.git)(/|$)#', $rel);
                        }
                    ),
                    RecursiveIteratorIterator::LEAVES_ONLY
                );
                foreach ($it as $f) {
                    if ($f->isFile()) $bz->addFile($f->getPathname(), str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1)));
                }
                $bz->close();
            }

            // 覆盖程序文件：跳过 data/、uploads/（保留数据库与图片）、.user.ini、.git
            $copied = 0;
            $failed = [];
            $it = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($srcRoot, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($it as $f) {
                $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($srcRoot) + 1));
                if (preg_match('#^(data|uploads|\.git)(/|$)#', $rel) && $rel !== 'uploads/.htaccess' && $rel !== 'data/.htaccess') continue;
                if ($rel === '.user.ini') continue;
                $dest = $root . '/' . $rel;
                if ($f->isDir()) {
                    if (!is_dir($dest)) mkdir($dest, 0755, true);
                } elseif ($f->isFile()) {
                    if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0755, true);
                    @chmod($dest, 0644);
                    if (@copy($f->getPathname(), $dest)) { @chmod($dest, 0644); $copied++; }
                    else $failed[] = $rel;
                }
            }

            // 清理临时目录
            $clean = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($staging, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($clean as $f) { $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); }
            @rmdir($staging);

            if ($failed) {
                $fail('有 ' . count($failed) . ' 个文件写入失败（' . implode('、', array_slice($failed, 0, 5)) . ' 等），多半是文件属主不是 www。请在服务器执行 chown -R www:www ' . $root . ' 后重试');
            }
            if ($copied === 0) $fail('没有文件被更新，请检查站点目录写入权限');
            flash('升级完成，共更新 ' . $copied . ' 个文件。旧版程序已备份到 data/' . basename($backupFile));
            redirect(admin_url('upgrade'));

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
        $opts = ['status' => 'all', 'include_future' => true, 'page' => max(1, (int)($_GET['page'] ?? 1)), 'limit' => 12, 'order' => 'p.updated_at DESC, p.id DESC'];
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
        $previewHtml = markdown_to_html(post_str('content', ''));
        $previewTitle = post_str('title', '预览');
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

    case 'upgrade':
        $active = 'upgrade';
        $title = '系统升级';
        $bodyFile = __DIR__ . '/views/admin/upgrade.php';
        break;

    case 'download-db':
        if (!file_exists(DB_FILE)) { flash('数据库文件不存在', 'error'); redirect(admin_url('backup')); }
        DB::get()->exec('PRAGMA wal_checkpoint(TRUNCATE)');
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
