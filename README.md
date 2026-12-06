# PHP Blog

> [!IMPORTANT]
> 本项目基于 [ATQQ/sugar-blog](https://github.com/ATQQ/sugar-blog)（VitePress 博客主题 `@sugarat/theme` + 博客系统 `blogpress`，即 [sugarat.top](https://sugarat.top) 的开源主题）**二次开发构建**，感谢原作者 [@粥里有勺糖](https://github.com/atqq) 的优秀开源作品。
> 本仓库是其页面体系与视觉风格在 **PHP 技术栈上的重实现**：原主题基于 Node.js/VitePress 构建，本项目改为 **PHP 7.3+ / SQLite、零依赖**，所有内容与样式均可在 Web 后台配置，无需 Node、无需构建、无需 Composer。

一个零依赖的 PHP 博客系统：前台 1:1 复刻 sugarat.top 的页面风格（手绘叶子平铺背景、白底极简文章卡片、右侧栏、公告弹窗），后台全可视化配置，开箱即用。

## ✨ 特性

- **零依赖**：PHP 7.3+ 原生实现，SQLite 单文件数据库，不需要 MySQL / Composer / npm / 任何框架
- **全后台配置**：站点信息、首页文案、导航、公告、友链、评论、页脚备案……全部在 `admin.php` 里点选即可，不用改一行代码
- **视觉复刻**：按 sugarat.top 真实 DOM/CSS 逐项对齐；每个视觉元素（图钉角标、分类徽标、日期、标签等）都是后台独立开关
- **Markdown 写作**：内置无依赖 Markdown 解析器（自带 HTML 标签白名单过滤）+ 在线编辑器（工具栏 / 实时预览 / 图片上传）
- **明暗模式**：一键切换并记忆，主题色 / 卡片圆角 / 正文字号 / 背景图均可后台调整
- **安全加固**：CSRF 防护、登录失败 IP 锁定、XSS 白名单过滤、SQL 参数化查询、协议白名单链接

## 📋 功能一览

| 能力 | 说明 | 后台可控 |
| --- | --- | --- |
| 首页 | 居中标题 + 轮播副标题 + 文章卡片列表 | ✅ |
| 文章 | 草稿/发布、封面图、精选、排序、分页 | ✅ |
| 分类 / 标签 | 标签云、标签归档、分类页 | ✅ |
| 归档 | 按年月时间线 | 自动 |
| 搜索 | 标题 + 正文全文搜索，支持 `Ctrl/Cmd + K` | ✅ |
| 评论 | Giscus 或任意自定义代码 | ✅ |
| 公告弹窗 | 文字 / 图片 / 按钮，支持关闭记忆 | ✅ |
| 主题 | 色板 + 自定义色 + 自定义 CSS | ✅ |
| 导航 | 多级下拉菜单 | ✅ |
| 友链 / 社交 | 卡片页 + 图标链接 | ✅ |
| 页脚 | 版权 / ICP / 公安备案 | ✅ |
| RSS | `/?r=rss` | ✅ |
| 文章页 | 目录（带跟随滚动的蓝色高亮指示器）、阅读时间、相关文章、打赏 | ✅ |
| 数据 | 一键备份 / 恢复（单文件 SQLite） | ✅ |

## 🚀 快速开始

### 环境要求

- PHP **7.3+**，需启用 `pdo_sqlite`（phpStudy、宝塔、LNMP 等常见环境均可）
- 无其他依赖

### 部署

1. 将整个目录上传到站点根目录
2. 给 `data/` 和 `uploads/` 目录**读写**权限，其余目录保持只读
3. 访问站点即可 —— 首次访问自动建库并写入默认配置与示例文章

```bash
# 或者本地直接跑 PHP 内置服务器调试
php -S 127.0.0.1:8000 -t /path/to/php-blog
```

- 前台：`http://你的域名/`
- 后台：`http://你的域名/admin.php`
- 初始账号：`admin` / `admin123`（**上线后请立刻在「账号设置」修改**）

### Nginx 加固（可选但推荐）

```nginx
location ~ ^/(data|includes|views)/ { deny all; }
location ~ ^/data/.*\.(db|db-wal|db-shm)$ { deny all; }
```

Apache 环境已附带 `.htaccess` 保护。

## 📁 目录结构

```
php-blog/
├── index.php              前台入口（路由）
├── admin.php              后台入口（页面路由 + 动作处理）
├── includes/
│   ├── bootstrap.php      会话 / 时区初始化
│   ├── database.php       SQLite 建表、默认设置、示例数据
│   ├── functions.php      设置读写、文章查询、URL、上传、分页等
│   └── markdown.php       Markdown 解析器（无依赖，含 HTML 白名单过滤）
├── views/front/           前台页面模板
├── views/admin/           后台页面模板
├── assets/                CSS / JS / 背景图等静态资源
├── uploads/               图片上传目录（可写）
└── data/                  SQLite 数据库（自动生成，可写）
```

## 🔧 技术要点

- **路由**：单入口 `?r=xxx`（前台）/ GET 页面 + POST 动作两段式（后台）
- **配置存储**：全部设置存于 `settings` 表的 JSON 分组，后台改完前台立即生效
- **Markdown 安全**：裸 HTML 走标签白名单 + 属性过滤，链接/图片地址走协议白名单；强调语法走占位符机制
- **样式版本化**：CSS/JS 引用带文件修改时间版本号，改完即生效（浏览器强刷 `Ctrl + F5` 一次即可）
- **暗色适配**：`<html data-theme>` 切换，用户选择存浏览器本地

## 🙏 致谢

- [ATQQ/sugar-blog](https://github.com/ATQQ/sugar-blog) —— 本项目的视觉与功能蓝本，页面体系、首页布局、卡片样式均参考其 `@sugarat/theme` 主题与 `blogpress` 博客系统复刻
- [sugarat.top](https://sugarat.top) —— 原作者线上示例站，样式对齐的参照来源

本项目视觉与功能层面受益于上述开源作品，若本项目的复刻实现给你带来帮助，也请先给原作者的仓库点个 Star ⭐
