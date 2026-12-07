<?php
/**
 * 通用工具函数
 */

/** 可信反向代理 IP 列表：仅当直连地址在此列表内才采信 X-Forwarded-For，防止伪造头绕过登录锁定 */
if (!defined('TRUSTED_PROXIES')) {
    define('TRUSTED_PROXIES', []);
}

/* PHP 7.x 兼容：PHP 8 内置的 str_* 函数 */
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}
if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) === 0;
    }
}
if (!function_exists('str_ends_with')) {
    function str_ends_with(string $haystack, string $needle): bool
    {
        return $needle === '' || substr($haystack, -strlen($needle)) === $needle;
    }
}

/** 设置缓存句柄：保存配置时可按分组失效 */
function &setting_cache(): array
{
    static $cache = [];
    return $cache;
}

function setting(string $group, ?string $key = null, $default = null)
{
    $cache = &setting_cache();
    if (!array_key_exists($group, $cache)) {
        try {
            $stmt = DB::get()->prepare('SELECT value FROM settings WHERE key = ?');
            $stmt->execute([$group]);
            $val = $stmt->fetchColumn();
            $cache[$group] = $val !== false ? (json_decode($val, true) ?: []) : [];
        } catch (Throwable $e) {
            $cache[$group] = default_settings()[$group] ?? [];
        }
    }
    if ($key === null) {
        return $cache[$group];
    }
    return array_key_exists($key, $cache[$group]) ? $cache[$group][$key] : $default;
}

function save_setting(string $group, array $values): void
{
    $stmt = DB::get()->prepare('INSERT INTO settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value');
    $stmt->execute([$group, json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    $cache = &setting_cache();
    unset($cache[$group]);
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** 站点根路径，支持子目录部署 */
function base_url(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    return rtrim($dir === '.' ? '' : $dir, '/');
}

/** 静态资源地址，带文件修改时间版本号，避免浏览器缓存旧样式 */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = dirname(__DIR__) . '/' . $path;
    $ver = is_file($file) ? filemtime($file) : filemtime(__FILE__);
    return base_url() . '/' . $path . '?v=' . $ver;
}

function url(string $route = 'home', array $params = []): string
{
    $base = base_url();
    if ($route === 'home' || $route === '/') {
        $path = $base . '/';
    } else {
        $params = array_merge(['r' => $route], $params);
        $path = $base . '/?' . http_build_query($params);
    }
    return $path;
}

function admin_url(string $route = 'dashboard', array $params = []): string
{
    $base = base_url();
    $params = array_merge(['r' => $route], $params);
    return $base . '/admin.php?' . http_build_query($params);
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function flash_get(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_check(): bool
{
    $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || $token === '') {
        return false;
    }
    $expected = $_SESSION['csrf_token'] ?? '';
    if (!is_string($expected) || $expected === '') {
        return false;
    }
    return hash_equals($expected, $token);
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\x{4e00}-\x{9fa5}]+/u', '-', $text) ?? '';
    return trim($text, '-') ?: 'post-' . date('YmdHis') . mt_rand(10, 99);
}

function excerpt(string $content, int $length = 120): string
{
    // 只移除真正的 HTML 标签，保留 Markdown 语法（如图片语法）
    $text = preg_replace('/<[^>]+>/', '', $content); // 只移除 HTML 标签
    // 先删非图片的 Markdown 链接与裸 URL，避免它们出现在摘要里
    $text = preg_replace('/\[[^\]]+\]\([^)]*\)/', ' ', $text); // 删普通链接
    $text = preg_replace('/https?:\/\/[^\s]+/', ' ', $text); // 删裸URL
    $text = preg_replace('/\s+/', ' ', $text) ?? '';
    $text = trim($text, " \t\n\r\0\x0B#*->`");
    return mb_strlen($text) > $length ? mb_substr($text, 0, $length) . '…' : $text;
}

/**
 * 取文章封面：优先用 cover 字段，没有则回退到正文里第一张图片。
 * 支持 Markdown 图片语法 ![alt](url) 与裸 <img src="url">。
 */
function post_cover(array $post): string
{
    if (!empty($post['cover'])) {
        return (string)$post['cover'];
    }
    $content = (string)($post['content'] ?? '');
    // Markdown 图片
    if (preg_match('/!\[[^\]]*\]\(\s*([^)\s]+)/', $content, $m)) {
        return $m[1];
    }
    // 裸 HTML img
    if (preg_match('/<img[^>]+src\s*=\s*["\']([^"\']+)["\']/i', $content, $m)) {
        return $m[1];
    }
    return '';
}

function reading_time(string $content): int
{
    $chars = mb_strlen(strip_tags($content));
    return max(1, (int)ceil($chars / 400));
}

function format_date(?string $date, string $format = 'Y-m-d'): string
{
    if (!$date || $date === '0000-00-00 00:00:00') return '';
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : '';
}

function time_ago(?string $date): string
{
    if (!$date) return '';
    $diff = time() - strtotime($date);
    if ($diff < 60) return '刚刚';
    if ($diff < 3600) return floor($diff / 60) . ' 分钟前';
    if ($diff < 86400) return floor($diff / 3600) . ' 小时前';
    if ($diff < 2592000) return floor($diff / 86400) . ' 天前';
    return format_date($date);
}

function parse_tags(string $tags): array
{
    $arr = json_decode($tags, true);
    return is_array($arr) ? array_values(array_filter($arr, 'strlen')) : [];
}

function post_url(array $post): string
{
    return url('post', ['id' => $post['id']]);
}

function category_url(array $cat): string
{
    return url('category', ['id' => $cat['id']]);
}

function tag_url(string $tag): string
{
    return url('tag', ['name' => $tag]);
}

/** 文章查询封装 */
function get_posts(array $opts = []): array
{
    $db = DB::get();
    $where = ['1=1'];
    $args = [];

    $status = $opts['status'] ?? 'published';
    if ($status !== 'all') {
        $where[] = 'p.status = ?';
        $args[] = $status;
    }
    if (!empty($opts['category'])) {
        $where[] = 'p.category_id = ?';
        $args[] = (int)$opts['category'];
    }
    if (!empty($opts['tag'])) {
        $where[] = "p.tags LIKE ? ESCAPE '\\'";
        $args[] = '%"' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $opts['tag']) . '"%';
    }
    if (!empty($opts['featured'])) {
        $where[] = 'p.featured = 1';
    }
    if (!empty($opts['search'])) {
        $where[] = "(p.title LIKE ? ESCAPE '\\' OR p.content LIKE ? ESCAPE '\\' OR p.excerpt LIKE ? ESCAPE '\\')";
        $kw = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $opts['search']) . '%';
        $args[] = $kw; $args[] = $kw; $args[] = $kw;
    }
    if (isset($opts['year']) && $opts['year']) {
        $where[] = 'substr(p.published_at, 1, 4) = ?';
        $args[] = (string)$opts['year'];
    }
    if (isset($opts['month']) && $opts['month']) {
        $where[] = 'substr(p.published_at, 6, 2) = ?';
        $args[] = sprintf('%02d', (int)$opts['month']);
    }

    $sqlWhere = implode(' AND ', $where);
    // ORDER BY 走白名单，避免拼接注入
    $allowedOrder = [
        'p.featured DESC, p.sort_order DESC, p.published_at DESC, p.id DESC',
        'p.updated_at DESC, p.id DESC',
        'p.published_at DESC, p.id DESC',
        'p.views DESC, p.id DESC',
        'p.sort_order DESC, p.id DESC',
        'p.id ASC',
        'p.id DESC',
    ];
    $order = $opts['order'] ?? $allowedOrder[0];
    if (!in_array($order, $allowedOrder, true)) {
        $order = $allowedOrder[0];
    }
    $limit = max(1, (int)($opts['limit'] ?? 10));
    $page  = max(1, (int)($opts['page'] ?? 1));
    $offset = ($page - 1) * $limit;

    $stmt = $db->prepare("SELECT COUNT(*) FROM posts p WHERE $sqlWhere");
    $stmt->execute($args);
    $total = (int)$stmt->fetchColumn();

    $stmt = $db->prepare("SELECT p.* FROM posts p WHERE $sqlWhere ORDER BY $order LIMIT $limit OFFSET $offset");
    $stmt->execute($args);
    $items = $stmt->fetchAll();

    return [
        'items' => $items,
        'total' => $total,
        'page'  => $page,
        'pages' => max(1, (int)ceil($total / $limit)),
    ];
}

function get_post(int $id): ?array
{
    $stmt = DB::get()->prepare('SELECT * FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_category(int $id): ?array
{
    $stmt = DB::get()->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_categories(): array
{
    return DB::get()->query('SELECT c.*, (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id AND p.status = "published") AS post_count FROM categories c ORDER BY c.sort_order ASC, c.id ASC')->fetchAll();
}

function get_tags(): array
{
    $tags = DB::get()->query('SELECT * FROM tags ORDER BY sort_order ASC, id ASC')->fetchAll();
    $used = [];
    $stmt = DB::get()->query("SELECT tags FROM posts WHERE status = 'published'");
    foreach ($stmt->fetchAll() as $row) {
        foreach (parse_tags($row['tags']) as $t) {
            $used[$t] = ($used[$t] ?? 0) + 1;
        }
    }
    foreach ($tags as &$tag) {
        $tag['count'] = $used[$tag['name']] ?? 0;
    }
    unset($tag);
    foreach ($used as $name => $count) {
        if (!in_array($name, array_column($tags, 'name'), true)) {
            $tags[] = ['id' => 0, 'name' => $name, 'slug' => slugify($name), 'description' => '', 'sort_order' => 0, 'count' => $count];
        }
    }
    return $tags;
}

/** 上一篇 / 下一篇 */
function adjacent_post(array $post, bool $prev = true): ?array
{
    $op = $prev ? '<' : '>';
    $order = $prev ? 'DESC' : 'ASC';
    $stmt = DB::get()->prepare("SELECT * FROM posts WHERE status = 'published' AND published_at $op ? ORDER BY published_at $order LIMIT 1");
    $stmt->execute([$post['published_at']]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/** 图片上传，返回可访问路径 */
function upload_image(array $file): string
{
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('没有选择文件');
    }
    $tmp = $file['tmp_name'];
    $ext = detect_image_ext($tmp);
    if ($ext === '') {
        throw new RuntimeException('仅支持 JPG / PNG / GIF / WEBP 图片');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('图片不能超过 5MB');
    }
    $dir = '/uploads/' . date('Ym');
    $full = dirname(__DIR__) . $dir;
    if (!is_dir($full)) mkdir($full, 0755, true);
    $name = date('His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($tmp, $full . '/' . $name)) {
        throw new RuntimeException('保存图片失败，请检查 uploads 目录权限');
    }
    return $dir . '/' . $name;
}

/**
 * 识别图片类型并返回扩展名。
 * 不依赖 getimagesize 的类型常量：PHP 7.3 对 webp 的类型判定不稳定
 * （同一格式可能返回 18 / 120 / 650 等不同值），此处改为读取文件头判定。
 */
function detect_image_ext(string $path): string
{
    // JPEG / PNG / GIF 走标准文件头
    $info = @getimagesize($path);
    if ($info) {
        $map = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG  => 'png',
            IMAGETYPE_GIF  => 'gif',
        ];
        if (isset($map[$info[2]])) {
            return $map[$info[2]];
        }
    }

    // WEBP：RIFF....WEBP
    $head = @file_get_contents($path, false, null, 0, 16);
    if (is_string($head) && strlen($head) >= 12
        && substr($head, 0, 4) === 'RIFF'
        && substr($head, 8, 4) === 'WEBP') {
        return 'webp';
    }

    return '';
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/** 是否已完成安装：users 表存在管理员账号即视为已安装 */
function is_installed(): bool
{
    static $installed = null;
    if ($installed !== null) return $installed;
    try {
        $installed = (int)DB::get()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
    } catch (Throwable $e) {
        $installed = false;
    }
    return $installed;
}

/** 客户端 IP：默认只信直连 REMOTE_ADDR；仅可信代理来源才采信转发头，避免伪造 XFF 绕过登录锁定 */
function client_ip(): string
{
    $remote = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    $trusted = is_array(TRUSTED_PROXIES) ? TRUSTED_PROXIES : [];
    if (filter_var($remote, FILTER_VALIDATE_IP) && in_array($remote, $trusted, true)) {
        foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP'] as $key) {
            if (empty($_SERVER[$key])) continue;
            // 从右往左取最后一个不可信跳之前的可信 IP：简化为取第一个合法字面量
            foreach (explode(',', (string)$_SERVER[$key]) as $part) {
                $ip = trim($part);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
    }
    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '0.0.0.0';
}

/**
 * 记录一次登录失败
 * 按 IP + 用户名累计，窗口 10 分钟，超过阈值即锁定，避免清 Cookie 绕过。
 */
function record_login_failure(string $ip, string $username): int
{
    $now = time();
    $window = 600;
    $max = 6;
    $db = DB::get();

    $stmt = $db->prepare('SELECT fail_count, first_try_at FROM login_attempts WHERE ip = ? AND username = ?');
    $stmt->execute([$ip, $username]);
    $row = $stmt->fetch();

    if (!$row) {
        $ins = $db->prepare('INSERT INTO login_attempts (ip, username, fail_count, first_try_at, last_try_at) VALUES (?, ?, 1, ?, ?)');
        $ins->execute([$ip, $username, $now, $now]);
        return 1;
    }

    // 超过窗口则重新计数
    if ($now - (int)$row['first_try_at'] > $window) {
        $upd = $db->prepare('UPDATE login_attempts SET fail_count = 1, first_try_at = ?, last_try_at = ? WHERE ip = ? AND username = ?');
        $upd->execute([$now, $now, $ip, $username]);
        return 1;
    }

    $count = (int)$row['fail_count'] + 1;
    $upd = $db->prepare('UPDATE login_attempts SET fail_count = ?, last_try_at = ? WHERE ip = ? AND username = ?');
    $upd->execute([$count, $now, $ip, $username]);
    return $count;
}

/** 是否处于锁定期；返回剩余秒数，0 表示未锁定 */
function login_lock_remaining(string $ip, string $username): int
{
    $stmt = DB::get()->prepare('SELECT fail_count, last_try_at FROM login_attempts WHERE ip = ? AND username = ?');
    $stmt->execute([$ip, $username]);
    $row = $stmt->fetch();
    if (!$row || (int)$row['fail_count'] < 6) {
        return 0;
    }
    $elapsed = time() - (int)$row['last_try_at'];
    $remain = 600 - $elapsed;
    return $remain > 0 ? $remain : 0;
}

/** 登录成功后清除该 IP + 用户名的失败记录 */
function clear_login_failures(string $ip, string $username): void
{
    DB::get()->prepare('DELETE FROM login_attempts WHERE ip = ? AND username = ?')->execute([$ip, $username]);
}

function require_login(): void
{
    if (!is_logged_in()) redirect(admin_url('login'));
}

function current_admin_user(): ?array
{
    if (!is_logged_in()) return null;
    $stmt = DB::get()->prepare('SELECT id, username, created_at FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function pager(int $page, int $pages, string $baseLink): string
{
    if ($pages <= 1) return '';
    $html = '<nav class="pager" aria-label="分页">';
    $from = max(1, $page - 2);
    $to = min($pages, $page + 2);
    if ($page > 1) $html .= '<a class="pager-item" href="' . e(sprintf($baseLink, $page - 1)) . '">‹</a>';
    if ($from > 1) $html .= '<a class="pager-item" href="' . e(sprintf($baseLink, 1)) . '">1</a><span class="pager-gap">…</span>';
    for ($i = $from; $i <= $to; $i++) {
        $html .= '<a class="pager-item' . ($i === $page ? ' active' : '') . '" href="' . e(sprintf($baseLink, $i)) . '">' . $i . '</a>';
    }
    if ($to < $pages) $html .= '<span class="pager-gap">…</span><a class="pager-item" href="' . e(sprintf($baseLink, $pages)) . '">' . $pages . '</a>';
    if ($page < $pages) $html .= '<a class="pager-item" href="' . e(sprintf($baseLink, $page + 1)) . '">›</a>';
    return $html . '</nav>';
}

function hex_to_rgb(string $hex): string
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    if (!preg_match('/^[0-9a-f]{6}$/i', $hex)) return '79,124,255';
    return hexdec(substr($hex, 0, 2)) . ',' . hexdec(substr($hex, 2, 2)) . ',' . hexdec(substr($hex, 4, 2));
}

/** 兼容子目录部署：把站内绝对路径补上根前缀 */
function resolve_link(string $link): string
{
    $link = trim($link);
    if ($link === '') return '#';
    // 协议白名单：拦截 javascript: / data: 等可执行协议
    if (preg_match('#^([a-z][a-z0-9+.\-]*):#i', $link, $m)) {
        $scheme = strtolower($m[1]);
        if (!in_array($scheme, ['http', 'https', 'mailto', 'tel', 'ftp'], true)) {
            return '#';
        }
        return $link;
    }
    if ($link[0] === '#') return $link;
    $base = base_url();
    if ($base !== '' && str_starts_with($link, '/') && !str_starts_with($link, $base . '/')) {
        return $base . $link;
    }
    return $link;
}

/** 安全输出 CSS url()：转义引号、括号、反斜杠与控制字符，阻断后台字段的 CSS 注入 */
function css_url(string $url): string
{
    $url = resolve_link($url);
    $url = str_replace(['\\', '"', "'", '(', ')', "\n", "\r", "\t", '<', '>'], '', $url);
    if ($url === '') return 'none';
    return 'url("' . $url . '")';
}

function icon_svg(string $name): string
{
    $icons = [
        'github'  => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 .3a12 12 0 0 0-3.8 23.4c.6.1.8-.3.8-.6v-2.2c-3.3.7-4-1.6-4-1.6-.6-1.4-1.4-1.8-1.4-1.8-1.1-.8.1-.8.1-.8 1.2.1 1.8 1.3 1.8 1.3 1.1 1.9 2.9 1.4 3.6 1 .1-.8.4-1.4.8-1.7-2.7-.3-5.5-1.3-5.5-6 0-1.3.5-2.4 1.2-3.2-.1-.3-.5-1.6.1-3.2 0 0 1-.3 3.3 1.2a11.4 11.4 0 0 1 6 0c2.3-1.5 3.3-1.2 3.3-1.2.6 1.6.2 2.9.1 3.2.8.8 1.2 1.9 1.2 3.2 0 4.7-2.8 5.7-5.5 6 .4.4.8 1.1.8 2.2v3.3c0 .3.2.7.8.6A12 12 0 0 0 12 .3z"/></svg>',
        'rss'     => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M4 11a9 9 0 0 1 9 9h-2a7 7 0 0 0-7-7v-2zm0-4a13 13 0 0 1 13 13h-2A11 11 0 0 0 4 9V7zm1-3a16 16 0 0 1 16 16h-2A14 14 0 0 0 5 6V4zm2.5 14a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3z"/></svg>',
        'email'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>',
        'twitter' => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3l-4.9-6.4L6.3 22H3.2l7.3-8.3L2.8 2h6.4l4.4 5.9L18.9 2zm-1.1 18h1.7L7.4 3.9H5.6L17.8 20z"/></svg>',
        'link'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg>',
        'weibo'   => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M9.8 4.3c3.6-.6 7.4.7 8.5 3.6 1 2.7-.9 5.6-4.4 6.5-3.5.9-7.2-.7-8.2-3.4-1-2.7.8-5.9 4.1-6.7zm-.6 4.4c-1 .5-1.3 1.6-.7 2.4.6.8 1.8 1 2.8.5 1-.5 1.4-1.5.8-2.3-.6-.8-1.9-1-2.9-.6zm3.9 2.3c-.5.3-.6.9-.2 1.3.4.4 1 .5 1.5.2.5-.3.6-.9.2-1.3-.4-.4-1.1-.5-1.5-.2zM20 15.3c1.3.5 1.7 1.7 1 2.7-.8 1.1-2.8 1.6-4.8 1.2-2-.4-3.2-1.5-3-2.5.2-1 1.7-1.4 3.7-1s3.2 1.4 3.1 2.4c-.1.6-.9.9-1.8.8"/><path d="M3.2 18.5c1.8-1.3 4.4-1.5 6.4-.6 2 1 2.7 2.9 1.7 4.3-1 1.4-3.4 1.8-5.5.9-2.1-.9-3.3-2.9-2.6-4.6z"/></svg>',
    ];
    return $icons[$name] ?? $icons['link'];
}
