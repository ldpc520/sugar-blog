<?php
/**
 * 数据库层：PDO + SQLite，零外部依赖
 */

define('DB_FILE', dirname(__DIR__) . '/data/blog.db');

class DB
{
    /** @var PDO|null */
    private static $pdo = null;

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            if (!is_dir(dirname(DB_FILE))) {
                mkdir(dirname(DB_FILE), 0755, true);
            }
            self::$pdo = new PDO('sqlite:' . DB_FILE, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            self::$pdo->exec('PRAGMA journal_mode = WAL');
            self::$pdo->exec('PRAGMA foreign_keys = ON');
            self::init();
        }
        return self::$pdo;
    }

    /** 关闭当前连接（恢复数据库前调用，确保释放 WAL 文件句柄） */
    public static function close(): void
    {
        if (self::$pdo !== null) {
            self::$pdo->exec('PRAGMA wal_checkpoint(TRUNCATE)');
            self::$pdo = null;
        }
    }

    public static function init(): void
    {
        $db = self::$pdo;
        $db->exec("
            CREATE TABLE IF NOT EXISTS posts (
                id           INTEGER PRIMARY KEY AUTOINCREMENT,
                title        TEXT NOT NULL,
                slug         TEXT UNIQUE,
                content      TEXT NOT NULL DEFAULT '',
                excerpt      TEXT NOT NULL DEFAULT '',
                cover        TEXT NOT NULL DEFAULT '',
                category_id  INTEGER NOT NULL DEFAULT 0,
                tags         TEXT NOT NULL DEFAULT '[]',
                status       TEXT NOT NULL DEFAULT 'published',
                featured     INTEGER NOT NULL DEFAULT 0,
                views        INTEGER NOT NULL DEFAULT 0,
                created_at   TEXT NOT NULL,
                updated_at   TEXT NOT NULL,
                published_at TEXT NOT NULL,
                sort_order   INTEGER NOT NULL DEFAULT 0
            );
            CREATE TABLE IF NOT EXISTS categories (
                id          INTEGER PRIMARY KEY AUTOINCREMENT,
                name        TEXT NOT NULL UNIQUE,
                slug        TEXT NOT NULL DEFAULT '',
                description TEXT NOT NULL DEFAULT '',
                sort_order  INTEGER NOT NULL DEFAULT 0
            );
            CREATE TABLE IF NOT EXISTS tags (
                id          INTEGER PRIMARY KEY AUTOINCREMENT,
                name        TEXT NOT NULL UNIQUE,
                slug        TEXT NOT NULL DEFAULT '',
                description TEXT NOT NULL DEFAULT '',
                sort_order  INTEGER NOT NULL DEFAULT 0
            );
            CREATE TABLE IF NOT EXISTS settings (
                key   TEXT PRIMARY KEY,
                value TEXT NOT NULL
            );
            CREATE TABLE IF NOT EXISTS users (
                id            INTEGER PRIMARY KEY AUTOINCREMENT,
                username      TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                created_at    TEXT NOT NULL
            );
            CREATE TABLE IF NOT EXISTS login_attempts (
                ip           TEXT NOT NULL,
                username     TEXT NOT NULL,
                fail_count   INTEGER NOT NULL DEFAULT 0,
                first_try_at INTEGER NOT NULL,
                last_try_at  INTEGER NOT NULL
            );
            CREATE INDEX IF NOT EXISTS idx_posts_status ON posts(status);
            CREATE INDEX IF NOT EXISTS idx_posts_category ON posts(category_id);
            CREATE INDEX IF NOT EXISTS idx_posts_status_pub ON posts(status, published_at);
            CREATE INDEX IF NOT EXISTS idx_posts_status_cat ON posts(status, category_id);
            CREATE UNIQUE INDEX IF NOT EXISTS idx_login_attempts_ip_user ON login_attempts(ip, username);
        ");

        // 迁移只跑一次：schema_version 达标后请求路径不再写库、不再播种示例文章
        $verStmt = $db->query("SELECT value FROM settings WHERE key = 'schema_version'");
        $schemaVer = (int)json_decode((string)$verStmt->fetchColumn(), true);
        if ($schemaVer >= 2) {
            return;
        }

        // 默认设置（后台所有可修改项）
        foreach (default_settings() as $key => $value) {
            $stmt = $db->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)');
            $stmt->execute([$key, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        }

        // 老库迁移：补默认背景图与平铺方式
        $stmt = $db->query("SELECT value FROM settings WHERE key = 'site'");
        $siteCfg = json_decode((string)$stmt->fetchColumn(), true);
        if (is_array($siteCfg)) {
            $siteChanged = false;
            if (empty($siteCfg['bg_image']) || $siteCfg['bg_image'] === '/assets/bg.webp') {
                $siteCfg['bg_image'] = '/assets/leaf-bg.webp';
                $siteChanged = true;
            }
            if (!isset($siteCfg['bg_repeat'])) {
                $siteCfg['bg_repeat'] = 'repeat';
                $siteChanged = true;
            }
            if ($siteChanged) {
                $upd = $db->prepare("UPDATE settings SET value = ? WHERE key = 'site'");
                $upd->execute([json_encode($siteCfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
            }
        }

        // 老库迁移：首页副标题字段与标语
        $stmt = $db->query("SELECT value FROM settings WHERE key = 'home'");
        $homeCfg = json_decode((string)$stmt->fetchColumn(), true);
        if (is_array($homeCfg)) {
            $homeChanged = false;
            if (!isset($homeCfg['hero_tagline'])) {
                $homeCfg['hero_tagline'] = '记录技术，也记录生活';
                $homeChanged = true;
            }
            if (($homeCfg['motto'] ?? '') === '记录技术，也记录生活') {
                $homeCfg['motto'] = '千万不要因为走得太久，而忘记了为什么出发';
                $homeChanged = true;
            }
            if ($homeChanged) {
                $upd = $db->prepare("UPDATE settings SET value = ? WHERE key = 'home'");
                $upd->execute([json_encode($homeCfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
            }
        }

        // 复刻参考站风格：仅在仍是初始占位内容时替换为参考站默认文案
        $defaults = default_settings();
        $migrate = function (string $key, array $oldMarkers) use ($db, $defaults): void {
            $stmt = $db->query('SELECT value FROM settings WHERE key = ?');
            $stmt->execute([$key]);
            $cfg = json_decode((string)$stmt->fetchColumn(), true);
            if (!is_array($cfg)) return;
            $hit = false;
            foreach ($oldMarkers as $field => $oldValue) {
                if (($cfg[$field] ?? null) === $oldValue) { $hit = true; break; }
            }
            if (!$hit) return;
            $cfg = array_merge($cfg, $defaults[$key] ?? []);
            $upd = $db->prepare('UPDATE settings SET value = ? WHERE key = ?');
            $upd->execute([json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $key]);
        };
        $migrate('site', ['name' => 'My Blog', 'description' => '一个用 PHP 搭建的简约博客']);
        $migrate('home', ['hero_tagline' => '记录技术，也记录生活', 'motto' => '千万不要因为走得太久，而忘记了为什么出发']);
        $migrate('footer', ['copyright' => '© 2026 我的博客']);
        $migrate('announcement', ['items' => [['type' => 'text', 'content' => '欢迎来到我的博客，文章现已支持后台在线创作。', 'src' => '', 'alt' => '', 'link' => '', 'style' => '']]]);
        $stmt = $db->query("SELECT value FROM settings WHERE key = 'navs'");
        $navCfg = json_decode((string)$stmt->fetchColumn(), true);
        if (is_array($navCfg) && isset($navCfg[0]['text']) && $navCfg[0]['text'] === '首页') {
            $upd = $db->prepare("UPDATE settings SET value = ? WHERE key = 'navs'");
            $upd->execute([json_encode($defaults['navs'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        }
        // features 新增字段补齐（不覆盖已有开关）
        $stmt = $db->query("SELECT value FROM settings WHERE key = 'features'");
        $featCfg = json_decode((string)$stmt->fetchColumn(), true);
        if (is_array($featCfg)) {
            $merged = array_merge($defaults['features'], $featCfg);
            if ($merged !== $featCfg) {
                $upd = $db->prepare("UPDATE settings SET value = ? WHERE key = 'features'");
                $upd->execute([json_encode($merged, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
            }
        }

        // 一次性迁移到 sugarat 复刻样式：补齐卡片元素开关、关闭参考站没有的元素、对齐默认文案
        $stmt = $db->query("SELECT value FROM settings WHERE key = 'home'");
        $homeStyle = json_decode((string)$stmt->fetchColumn(), true);
        if (is_array($homeStyle) && !array_key_exists('card_pin', $homeStyle)) {
            $homeStyle = array_merge($defaults['home'], $homeStyle);
            $homeStyle['show_tags']   = 0;
            $homeStyle['hero_avatar'] = 0;
            $upd = $db->prepare("UPDATE settings SET value = ? WHERE key = 'home'");
            $upd->execute([json_encode($homeStyle, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);

            $stmt2 = $db->query("SELECT value FROM settings WHERE key = 'features'");
            $featStyle = json_decode((string)$stmt2->fetchColumn(), true);
            if (is_array($featStyle)) {
                $featStyle['sidebar_tags'] = 0;
                $upd2 = $db->prepare("UPDATE settings SET value = ? WHERE key = 'features'");
                $upd2->execute([json_encode($featStyle, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
            }
        }

        // 一次性对齐参考站默认文案与统计数字（仅当仍是旧占位值时，用户改过就不再覆盖）
        $taglineOld = '· 你的梨，有点改变世界的力量';
        $stmt = $db->query("SELECT value FROM settings WHERE key = 'home'");
        $homeText = json_decode((string)$stmt->fetchColumn(), true);
        if (is_array($homeText) && ($homeText['hero_tagline'] ?? '') === $taglineOld) {
            $homeText['hero_tagline'] = '你的指尖，拥有改变世界的力量';
            $upd = $db->prepare("UPDATE settings SET value = ? WHERE key = 'home'");
            $upd->execute([json_encode($homeText, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);

            $stmt2 = $db->query("SELECT value FROM settings WHERE key = 'site'");
            $siteText = json_decode((string)$stmt2->fetchColumn(), true);
            if (is_array($siteText) && ($siteText['description'] ?? '') === '你的梨，有点改变世界的力量') {
                $siteText['description'] = '你的指尖，拥有改变世界的力量';
                $upd2 = $db->prepare("UPDATE settings SET value = ? WHERE key = 'site'");
                $upd2->execute([json_encode($siteText, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
            }
        }
        // 示例文章封面
        $stmt = $db->query("SELECT id, cover FROM posts WHERE title = '欢迎使用 PHP Blog' LIMIT 1");
        $sample = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($sample && empty($sample['cover'])) {
            $db->prepare('UPDATE posts SET cover = ? WHERE id = ?')->execute(['/assets/sample-cover.webp', $sample['id']]);
        }

        // 管理员账号由 install.php 安装向导创建；users 表为空即视为未安装

        // 示例文章
        $stmt = $db->query('SELECT COUNT(*) FROM posts');
        if ((int)$stmt->fetchColumn() === 0) {
            $now = date('Y-m-d H:i:s');
            $stmt = $db->prepare("INSERT INTO posts (title, slug, content, excerpt, cover, category_id, tags, status, featured, sort_order, created_at, updated_at, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'published', 1, ?, ?, ?, ?)");
            $samples = [
                ['【免费】Node.js 入门教程', 'nodejs-intro', '黄金小哥《Node.js 入门教程》视频地址，这是一本完全免费的小册，覆盖了软件安装、环境搭建、基础API知识、模块编程等。', '黄金小哥《Node.js 入门教程》视频地址：这是一本完全免费的小册，覆盖了软件的安装、环境搭建、基础 API 知识、模块化开发。', '/assets/cover-node.webp', '["Node.js","教程"]', '2023-12-17 10:00:00'],
                ['分享一下笔者的 Mac 装机必备软件', 'mac-apps', '分享一下笔者电脑常用的 Mac 软件，都是日常高频使用、能切实提升效率的工具。', '分享一下笔者电脑常用的 Mac 软件。', '/assets/cover-mac.webp', '["Mac","效率"]', '2025-06-01 10:00:00'],
                ['VitePress 插件开发计划', 'vitepress-plugin', '主要在前几年积累了很多插件的能力，接下来计划将这些能力拆分成独立插件，以便更方便地与其他主题集成。', '主要在前几年积累了很多插件的能力，接下来计划将这些能力拆分成独立插件，以便更方便地与其他主题集成。', '/assets/cover-vitepress.webp', '["VitePress","插件"]', '2024-03-09 10:00:00'],
                ['视频剪辑第139期 | AI 不会让时间变多', 'video-139', 'Ripple 10 - 不再是 node_modules，AI 带来的便利是趋势，但 AI 可以让事情变得简单，也会带来新的问题。', 'Ripple 10 - 不再是 node_modules，AI 带来的便利是趋势，但 AI 可以让事情变得简单。', '/assets/cover-video.webp', '["剪辑","AI"]', '2026-05-28 10:00:00'],
                ['2025年度总结', 'year-2025', '一年的时间很短，回头看却有很多值得记录的瞬间。把零散的想法整理成文字，作为新的起点。', '一年的时间很短，回头看却有很多值得记录的瞬间。', '/assets/cover-summary.webp', '["总结"]', '2025-04-16 10:00:00'],
                ['【2020】预览下的前端', 'frontend-2020', '2020 年前端领域回顾：框架、工具链与新标准的演进。', '2020 年前端领域回顾：框架、工具链与新标准的演进。', '/assets/cover-2020.webp', '["前端"]', '2020-12-13 10:00:00'],
            ];
            foreach ($samples as $idx => $s) {
                $stmt->execute([$s[0], $s[1], "# {$s[0]}\n\n{$s[2]}\n\n> 这是一篇示例文章，内容可在后台在线修改。", $s[3], $s[4], 0, $s[5], 6 - $idx, $s[6], $s[6], $s[6]]);
            }
            $db->exec("INSERT OR IGNORE INTO categories (name, slug, description, sort_order) VALUES ('技术笔记', 'tech', '记录技术学习心得', 1)");
            $db->exec("INSERT OR IGNORE INTO categories (name, slug, description, sort_order) VALUES ('生活随笔', 'life', '记录生活点滴', 2)");
        }

        $db->prepare("INSERT INTO settings (key, value) VALUES ('schema_version', '2') ON CONFLICT(key) DO UPDATE SET value = '2'")->execute();
    }
}

function default_settings(): array
{
    return [
        'site' => [
            'title'       => '粥里有勺糖',
            'name'        => '粥里有勺糖',
            'description' => '你的梨，有点改变世界的力量',
            'keywords'    => '粥里有勺糖,前端,后端,技术博客',
            'author'      => '粥里有勺糖',
            'email'       => '',
            'avatar'      => '/assets/sugarat-avatar.jpeg',
            'logo'        => '/assets/sugarat-avatar.jpeg',
            'favicon'     => '/assets/sugarat-avatar.jpeg',
            'bg_image'    => '/assets/leaf-bg.webp',
            'bg_repeat'   => 'repeat',
            'site_url'    => '',
        ],
        'home' => [
            'motto'            => '只要坚持自己的目标，没有什么不可能',
            'hero_tagline'     => '你的指尖，拥有改变世界的力量',
            'inspiring'        => [
                ['content' => '只要坚持自己的目标，没有什么不可能'],
                ['content' => '生活的真谛不在繁华，而在于淡泊'],
                ['content' => '无论多么沉重的负担，也不要忘记微笑'],
            ],
            'inspiring_timeout' => 3500,
            'page_size'         => 6,
            'featured_count'    => 3,
            'show_featured'     => 1,
            'show_tags'         => 0,
            'hero_avatar'       => 0,
            'card_pin'          => 1,
            'card_author'       => 1,
            'card_date'         => 1,
            'card_stats'        => 0,
            'card_category'     => 0,
            'card_featured'     => 0,
            'card_date_top'     => 0,
            'card_author_text'  => '',
        ],
        'appearance' => [
            'theme_color'  => '#4f7cff',
            'theme_preset' => 'blue',
            'radius'       => 14,
            'default_dark' => 0,
            'font_size'    => 15,
            'post_width'   => 860,
            'custom_css'   => '',
        ],
        'footer' => [
            'copyright'   => '© 2026 粥里有勺糖',
            'message'     => '用心记录每一次思考',
            'icp_name'    => '',
            'icp_url'     => 'https://beian.miit.gov.cn/',
            'police_name' => '',
            'police_url'  => 'https://www.beian.gov.cn/portal/index.do',
        ],
        'announcement' => [
            'enabled'    => 1,
            'title'      => '公告',
            'items'      => [
                ['type' => 'text', 'content' => '👇公众号👇---👇 微信 👇', 'src' => '', 'alt' => '', 'link' => '', 'style' => 'text-align:center;font-size:12px'],
                ['type' => 'image', 'content' => '', 'src' => '/assets/sugarat-qr.webp', 'alt' => '公众号与微信二维码', 'link' => '', 'style' => 'text-align:center'],
                ['type' => 'text', 'content' => '欢迎大家私信&加群', 'src' => '', 'alt' => '', 'link' => '', 'style' => 'text-align:center;font-size:12px'],
                ['type' => 'button', 'content' => '关于作者', 'src' => '', 'alt' => '', 'link' => '/?r=about', 'style' => 'display:inline-block;width:48%;text-align:center'],
                ['type' => 'button', 'content' => '文章收藏', 'src' => '', 'alt' => '', 'link' => '/?r=archive', 'style' => 'display:inline-block;width:48%;text-align:center'],
            ],
            'duration'   => 0,
            'dismissible' => 1,
        ],
        'navs' => [
            ['text' => '关于我', 'link' => '/?r=about', 'target' => '_self'],
            ['text' => '技术笔记', 'link' => '/?r=categories', 'target' => '_self', 'children' => [
                ['text' => '前端', 'link' => '/?r=categories', 'target' => '_self'],
                ['text' => '后端', 'link' => '/?r=tags', 'target' => '_self'],
                ['text' => '随笔', 'link' => '/?r=archive', 'target' => '_self'],
            ]],
            ['text' => '大前端', 'link' => '/?r=tags', 'target' => '_self'],
            ['text' => '面试', 'link' => '/?r=archive', 'target' => '_self'],
            ['text' => '个人作品', 'link' => '/?r=links', 'target' => '_self'],
            ['text' => '头图生成', 'link' => '/', 'target' => '_self'],
        ],
        'socials' => [
            ['icon' => 'github', 'label' => 'GitHub', 'link' => 'https://github.com'],
            ['icon' => 'rss', 'label' => 'RSS', 'link' => '/?r=rss'],
        ],
        'links' => [
            ['nickname' => 'Vitepress', 'des' => 'Vite & Vue Powered Static Site Generator', 'avatar' => 'https://vitepress.dev/vitepress-logo-large.webp', 'url' => 'https://vitepress.dev/'],
        ],
        'comment' => [
            'enabled'         => 0,
            'provider'        => 'giscus',
            'giscus_repo'     => '',
            'giscus_repo_id'  => '',
            'giscus_category' => 'General',
            'giscus_category_id' => '',
            'giscus_theme'    => 'preferred_color_scheme',
            'custom_code'     => '',
        ],
        'features' => [
            'search'        => 1,
            'rss'           => 1,
            'toc'           => 1,
            'reading_time'  => 1,
            'related'       => 1,
            'reward'        => 0,
            'reward_wechat' => '',
            'reward_alipay' => '',
            'sidebar'       => 1,
            'sidebar_recommend' => 1,
            'sidebar_tags'  => 0,
            'sidebar_recommend_title' => '精选文章',
            'sidebar_tags_title' => '标签',
            'stat_posts'    => '',
            'stat_month'    => '',
            'stat_views'    => '',
            'stat_label_1'  => '博客文章',
            'stat_label_2'  => '本月更新',
            'stat_label_3'  => '累计浏览',
        ],
        'about' => [
            'content' => "# 关于我\n\n你好，欢迎来到我的博客。\n\n这里记录技术学习、生活感悟和一些有趣的尝试。\n\n这段内容可以在 **后台 → 页面设置 → 关于页面** 中自由编辑。",
        ],
        'links_page' => [
            'description' => '一些不错的站点，欢迎互换友链。',
        ],
    ];
}
