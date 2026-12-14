<?php
$tabs = [
    'basic'        => '站点信息',
    'home'         => '首页设置',
    'appearance'   => '外观主题',
    'footer'       => '页脚备案',
    'announcement' => '公告弹窗',
    'nav'          => '导航菜单',
    'social'       => '社交链接',
    'links'        => '友情链接',
    'features'     => '功能开关',
    'comment'      => '评论系统',
    'about'        => '关于页面',
];
$site    = setting('site');
$home    = setting('home');
$appear  = setting('appearance');
$footer  = setting('footer');
$ann     = setting('announcement');
$navs    = setting('navs') ?: [];
$socials = setting('socials') ?: [];
$friends = setting('links') ?: [];
$about   = setting('about', 'content', '');
$feats   = setting('features');
$comment = setting('comment');

function s_text(string $name, string $label, $value, string $placeholder = '', string $hint = ''): void
{
    echo '<div class="field"><label>' . e($label) . '</label><div class="input-with-upload">'
       . '<input type="text" name="' . e($name) . '" value="' . e($value) . '" placeholder="' . e($placeholder) . '">'
       . '<button type="button" class="upload-pick" data-target="' . e($name) . '" title="上传图片">⬆</button></div>'
       . ($hint ? '<small class="field-hint">' . e($hint) . '</small>' : '') . '</div>';
}
function s_plain(string $name, string $label, $value, string $placeholder = ''): void
{
    echo '<div class="field"><label>' . e($label) . '</label><input type="text" name="' . e($name) . '" value="' . e($value) . '" placeholder="' . e($placeholder) . '"></div>';
}
function s_check(string $name, string $label, $checked, string $hint = ''): void
{
    echo '<label class="check-row"><input type="checkbox" name="' . e($name) . '" value="1" ' . ($checked ? 'checked' : '') . '> <span>' . e($label) . '</span>' . ($hint ? '<small class="field-hint">' . e($hint) . '</small>' : '') . '</label>';
}
function s_number(string $name, string $label, $value, int $min = 0, int $max = 99999): void
{
    echo '<div class="field"><label>' . e($label) . '</label><input type="number" name="' . e($name) . '" value="' . e($value) . '" min="' . $min . '" max="' . $max . '"></div>';
}
?>
<div class="page-head"><div><h1>站点设置</h1><p>前台所有可修改的内容都集中在这里，保存后立即生效</p></div></div>

<div class="settings-tabs">
  <?php foreach ($tabs as $key => $label): ?>
    <a class="settings-tab<?= $tab === $key ? ' active' : '' ?>" href="<?= e(admin_url('settings', ['tab' => $key])) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</div>

<form method="post" action="<?= e(admin_url('settings-save')) ?>" class="settings-form">
  <?= csrf_field() ?><input type="hidden" name="tab" value="<?= e($tab) ?>">

  <?php if ($tab === 'basic'): ?>
  <div class="card settings-card">
    <div class="card-head"><h2>站点信息</h2><span class="muted">显示在浏览器标题、首页和页脚</span></div>
    <div class="settings-grid two">
      <?php s_plain('title', '站点标题', $site['title'] ?? '', '我的博客'); ?>
      <?php s_plain('name', '首页大标题', $site['name'] ?? '', 'My Blog'); ?>
      <div class="field full"><label>站点描述</label><textarea name="description" rows="2"><?= e($site['description'] ?? '') ?></textarea></div>
      <div class="field full"><label>关键词（逗号分隔）</label><input type="text" name="keywords" value="<?= e($site['keywords'] ?? '') ?>"></div>
      <?php s_plain('author', '默认作者', $site['author'] ?? '', '博主'); ?>
      <?php s_plain('email', '联系邮箱', $site['email'] ?? '', 'you@example.com'); ?>
      <?php s_plain('site_url', '站点根地址（RSS/站点地图用，留空自动）', $site['site_url'] ?? '', 'https://example.com'); ?>
      <?php s_text('avatar', '作者头像 URL', $site['avatar'] ?? '', '/uploads/xxx.jpg'); ?>
      <?php s_text('logo', '站点 Logo URL', $site['logo'] ?? '', '/uploads/xxx.png'); ?>
      <?php s_text('favicon', '网站图标 URL', $site['favicon'] ?? '', '/uploads/favicon.ico'); ?>
    </div>
  </div>

  <?php elseif ($tab === 'home'): ?>
  <div class="card settings-card">
    <div class="card-head"><h2>首页文案与布局</h2><span class="muted">首页 Hero 区与文章列表</span></div>
    <div class="settings-grid two">
      <div class="field full"><label>首页副标题（标题下方那排字）</label><input type="text" name="motto" value="<?= e($home['motto'] ?? '') ?>" placeholder="千万不要因为走得太久，而忘记了为什么出发"><span class="field-hint">这里改完首页第一行副标题立即变化；轮播语会接在后面依次切换</span></div>
      <div class="field full"><label>标题旁小字（标语）</label><input type="text" name="hero_tagline" value="<?= e($home['hero_tagline'] ?? '') ?>" placeholder="记录技术，也记录生活"><span class="field-hint">显示在首页大标题右侧，参考站同款；留空则不显示</span></div>
      <?php s_number('page_size', '每页文章数', $home['page_size'] ?? 6, 1, 100); ?>
      <?php s_number('featured_count', '精选文章数量', $home['featured_count'] ?? 3, 1, 20); ?>
      <?php s_number('inspiring_timeout', '轮播语切换间隔（毫秒，0 为不切换）', $home['inspiring_timeout'] ?? 3500, 0, 60000); ?>
      <?php s_check('show_featured', '显示精选文章区', !empty($home['show_featured'])); ?>
      <?php s_check('hero_avatar', '标题上方显示头像', !empty($home['hero_avatar']), '参考站默认不显示'); ?>
    </div>
    <div class="card-head sub"><h2>文章卡片元素</h2><span class="muted">逐项控制首页/列表页卡片显示内容，默认按参考站精简样式</span></div>
    <div class="switch-grid">
      <?php s_check('card_pin', '左上角斜角图钉', (bool)setting('home', 'card_pin', 1)); ?>
      <?php s_check('card_author', '显示作者名', (bool)setting('home', 'card_author', 1)); ?>
      <?php s_check('card_date', '底部显示日期', (bool)setting('home', 'card_date', 1)); ?>
      <?php s_check('card_date_top', '顶部显示日期', (bool)setting('home', 'card_date_top', 0)); ?>
      <?php s_check('card_stats', '显示阅读时间 / 浏览数', (bool)setting('home', 'card_stats', 0)); ?>
      <?php s_check('show_tags', '显示文章标签', (bool)setting('home', 'show_tags', 0)); ?>
      <?php s_check('card_category', '显示分类徽标', (bool)setting('home', 'card_category', 0)); ?>
      <?php s_check('card_featured', '显示精选徽标', (bool)setting('home', 'card_featured', 0)); ?>
    </div>
    <div class="settings-grid two" style="padding-top:6px">
      <div class="field full"><label>卡片作者名称（留空用站点作者）</label><input type="text" name="card_author_text" value="<?= e($home['card_author_text'] ?? '') ?>" placeholder="留空自动使用站点作者名"></div>
    </div>
    <div class="card-head sub"><h2>副标题轮播语（可选，会接在副标题后面轮播）</h2><button type="button" class="btn btn-ghost btn-sm" data-add="insp-row">＋ 添加一条</button></div>
    <div class="repeater" id="insp-row">
      <?php foreach (($home['inspiring'] ?? []) as $item): ?>
        <div class="repeat-row"><input type="text" name="insp_content[]" value="<?= e($item['content'] ?? '') ?>" placeholder="输入一句轮播语"><button type="button" class="row-del" data-del>✕</button></div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php elseif ($tab === 'appearance'): ?>
  <div class="card settings-card">
    <div class="card-head"><h2>外观主题</h2><span class="muted">主题色会应用到全站按钮、链接与强调元素</span></div>
    <div class="settings-grid two">
      <div class="field"><label>主题色</label><div class="color-row"><input type="color" id="color-picker" value="<?= e($appear['theme_color'] ?? '#4f7cff') ?>"><input type="text" name="theme_color" id="theme-color" value="<?= e($appear['theme_color'] ?? '#4f7cff') ?>"></div>
        <div class="preset-colors">
          <?php foreach (['#4f7cff' => '蓝', '#e05a5a' => '红', '#22a06b' => '绿', '#9b59b6' => '紫', '#e67e22' => '橙', '#0ea5a5' => '青'] as $c => $n): ?>
            <button type="button" class="color-dot" data-color="<?= $c ?>" style="background:<?= $c ?>" title="<?= $n ?>"></button>
          <?php endforeach; ?>
        </div>
      </div>
      <?php s_number('radius', '卡片圆角（px）', $appear['radius'] ?? 14, 0, 40); ?>
      <?php s_number('font_size', '正文字号（px）', $appear['font_size'] ?? 15, 12, 22); ?>
      <?php s_number('post_width', '文章正文宽度（px）', $appear['post_width'] ?? 860, 600, 1400); ?>
      <?php s_check('default_dark', '默认使用暗色模式', !empty($appear['default_dark']), '访客仍可通过右上角按钮切换，浏览器会记住选择'); ?>
    </div>
    <?php s_text('bg_image', '首页背景图 URL', $site['bg_image'] ?? '', '/assets/bg.webp', '点击右侧 ⬆ 上传新背景图，保存后首页立即生效；清空则使用纯色渐变'); ?>
    <div class="settings-grid two">
      <div class="field full"><label>背景显示方式</label>
        <select name="bg_repeat">
          <option value="repeat" <?= ($site['bg_repeat'] ?? 'repeat') === 'repeat' ? 'selected' : '' ?>>原图尺寸平铺（推荐，与参考站一致）</option>
          <option value="cover" <?= ($site['bg_repeat'] ?? '') === 'cover' ? 'selected' : '' ?>>放大铺满屏幕</option>
        </select>
        <span class="field-hint">默认按图片原始尺寸重复平铺，不放大、不拉伸</span>
      </div>
    </div>
    <div class="field full"><label>自定义 CSS（覆盖前台样式）</label><textarea name="custom_css" rows="8" class="code-area" placeholder=".site-header { ... }"><?= e($appear['custom_css'] ?? '') ?></textarea></div>
  </div>

  <?php elseif ($tab === 'footer'): ?>
  <div class="card settings-card">
    <div class="card-head"><h2>页脚与备案信息</h2></div>
    <div class="settings-grid two">
      <div class="field full"><label>版权信息</label><input type="text" name="copyright" value="<?= e($footer['copyright'] ?? '') ?>"></div>
      <div class="field full"><label>页脚一句话</label><input type="text" name="message" value="<?= e($footer['message'] ?? '') ?>"></div>
      <?php s_plain('icp_name', 'ICP 备案号', $footer['icp_name'] ?? '', '粤ICP备xxxxxxxx号'); ?>
      <?php s_plain('icp_url', 'ICP 备案链接', $footer['icp_url'] ?? '', 'https://beian.miit.gov.cn/'); ?>
      <?php s_plain('police_name', '公安备案号', $footer['police_name'] ?? '', '粤公网安备 xxxxxx'); ?>
      <?php s_plain('police_url', '公安备案链接', $footer['police_url'] ?? '', 'https://www.beian.gov.cn/'); ?>
    </div>
  </div>

  <?php elseif ($tab === 'announcement'): ?>
  <div class="card settings-card">
    <div class="card-head"><h2>公告弹窗</h2><span class="muted">首页右上角弹出，访客关闭后记住选择</span></div>
    <div class="settings-grid two">
      <?php s_check('enabled', '启用公告弹窗', !empty($ann['enabled'])); ?>
      <?php s_plain('ann_title', '公告标题', $ann['title'] ?? '公告', '公告'); ?>
      <?php s_number('duration', '自动关闭时间（毫秒，0 为不自动关闭）', $ann['duration'] ?? 0, 0, 600000); ?>
      <?php s_check('dismissible', '允许关闭', !empty($ann['dismissible'])); ?>
    </div>
    <div class="card-head sub"><h2>公告内容</h2><button type="button" class="btn btn-ghost btn-sm" data-add="ann-row">＋ 添加一条</button></div>
    <div class="repeater repeater-ann" id="ann-row">
      <?php foreach (($ann['items'] ?? []) as $item): ?>
        <div class="repeat-row ann-row">
          <select name="ann_type[]"><option value="text" <?= ($item['type'] ?? '') === 'text' ? 'selected' : '' ?>>文字</option><option value="image" <?= ($item['type'] ?? '') === 'image' ? 'selected' : '' ?>>图片</option><option value="button" <?= ($item['type'] ?? '') === 'button' ? 'selected' : '' ?>>按钮</option></select>
          <input type="text" name="ann_content[]" value="<?= e($item['content'] ?? '') ?>" placeholder="文字内容 / 按钮文字">
          <input type="text" name="ann_src[]" value="<?= e($item['src'] ?? '') ?>" placeholder="图片 URL">
          <input type="text" name="ann_alt[]" value="<?= e($item['alt'] ?? '') ?>" placeholder="图片说明">
          <input type="text" name="ann_link[]" value="<?= e($item['link'] ?? '') ?>" placeholder="链接">
          <input type="text" name="ann_style[]" value="<?= e($item['style'] ?? '') ?>" placeholder="内联样式">
          <button type="button" class="row-del" data-del>✕</button>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php elseif ($tab === 'nav'): ?>
  <div class="card settings-card">
    <div class="card-head"><h2>顶部导航菜单</h2><button type="button" class="btn btn-ghost btn-sm" data-add="nav-row">＋ 添加菜单项</button></div>
    <?php s_check('open_blank', '所有导航链接从新窗口打开', !empty(setting('navs_config', 'open_blank')), '开启后一级菜单与子菜单的跳转全部使用新窗口，忽略下方每一项单独的窗口设置'); ?>
    <div class="repeater repeater-nav" id="nav-row">
      <?php foreach ($navs as $nav): ?>
        <div class="repeat-row nav-row">
          <input type="text" name="nav_text[]" value="<?= e($nav['text'] ?? '') ?>" placeholder="菜单名称">
          <input type="text" name="nav_link[]" value="<?= e($nav['link'] ?? '') ?>" placeholder="/?r=about 或 https://…">
          <select name="nav_target[]"><option value="_self" <?= ($nav['target'] ?? '_self') === '_self' ? 'selected' : '' ?>>当前窗口</option><option value="_blank" <?= ($nav['target'] ?? '') === '_blank' ? 'selected' : '' ?>>新窗口</option></select>
          <button type="button" class="row-del" data-del>✕</button>
          <textarea name="nav_children[]" rows="2" placeholder="子菜单（可选），每行一条：名称|链接"><?= e(implode("\n", array_map(function ($c) { return ($c['text'] ?? '') . '|' . ($c['link'] ?? ''); }, (array)($nav['children'] ?? [])))) ?></textarea>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="field-hint pad">站内链接以 / 开头，例如 /?r=archive；外链写完整 https 地址。子菜单每行一条，格式「名称|链接」，填写后前台该菜单自动显示下拉箭头。</p>
  </div>

  <?php elseif ($tab === 'social'): ?>
  <div class="card settings-card">
    <div class="card-head"><h2>社交链接</h2><button type="button" class="btn btn-ghost btn-sm" data-add="social-row">＋ 添加链接</button></div>
    <div class="repeater repeater-social" id="social-row">
      <?php foreach ($socials as $s): ?>
        <div class="repeat-row social-row">
          <select name="social_icon[]">
            <?php foreach (['github' => 'GitHub', 'rss' => 'RSS', 'email' => '邮箱', 'twitter' => 'Twitter/X', 'weibo' => '微博', 'link' => '通用链接'] as $k => $v): ?>
              <option value="<?= $k ?>" <?= ($s['icon'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
          <input type="text" name="social_label[]" value="<?= e($s['label'] ?? '') ?>" placeholder="名称 / 提示文字">
          <input type="text" name="social_link[]" value="<?= e($s['link'] ?? '') ?>" placeholder="链接地址">
          <button type="button" class="row-del" data-del>✕</button>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php elseif ($tab === 'links'): ?>
  <div class="card settings-card">
    <div class="card-head"><h2>友情链接</h2><button type="button" class="btn btn-ghost btn-sm" data-add="friend-row">＋ 添加友链</button></div>
    <div class="field"><label>友链页面说明</label><input type="text" name="links_description" value="<?= e(setting('links_page', 'description', '')) ?>"></div>
    <div class="repeater repeater-friend" id="friend-row">
      <?php foreach ($friends as $f): ?>
        <div class="repeat-row friend-row">
          <input type="text" name="friend_nickname[]" value="<?= e($f['nickname'] ?? '') ?>" placeholder="站点名称">
          <input type="text" name="friend_des[]" value="<?= e($f['des'] ?? '') ?>" placeholder="站点描述">
          <input type="text" name="friend_avatar[]" value="<?= e($f['avatar'] ?? '') ?>" placeholder="头像 URL">
          <input type="text" name="friend_url[]" value="<?= e($f['url'] ?? '') ?>" placeholder="站点地址">
          <button type="button" class="row-del" data-del>✕</button>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php elseif ($tab === 'features'): ?>
  <div class="card settings-card">
    <div class="card-head"><h2>功能开关</h2></div>
    <div class="switch-grid">
      <?php s_check('search', '全站搜索', !empty($feats['search']), '前台顶部搜索入口与搜索页'); ?>
      <?php s_check('rss', 'RSS 订阅', !empty($feats['rss']), '输出 /?r=rss'); ?>
      <?php s_check('toc', '文章目录', !empty($feats['toc']), '文章页右侧悬浮目录'); ?>
      <?php s_check('reading_time', '阅读时间', !empty($feats['reading_time']), '显示预计阅读分钟数'); ?>
      <?php s_check('related', '相关文章', !empty($feats['related']), '文章底部推荐'); ?>
      <?php s_check('reward', '打赏按钮', !empty($feats['reward']), '配置下方二维码后显示'); ?>
      <?php s_check('sidebar', '首页右侧栏', (bool)setting('features', 'sidebar', 1), '作者卡片 / 推荐文章 / 标签云'); ?>
      <?php s_check('sidebar_recommend', '侧栏推荐文章', (bool)setting('features', 'sidebar_recommend', 1)); ?>
      <?php s_check('sidebar_tags', '侧栏标签云', (bool)setting('features', 'sidebar_tags', 1)); ?>
      <?php s_check('sidebar_friends', '首页右侧栏显示友情链接', !empty($feats['sidebar_friends']), '在首页右侧栏推荐文章下方展示友情链接列表'); ?>
    </div>
    <div class="settings-grid two">
      <?php s_text('reward_wechat', '微信收款码 URL', $feats['reward_wechat'] ?? '', '/uploads/wechat.png'); ?>
      <?php s_text('reward_alipay', '支付宝收款码 URL', $feats['reward_alipay'] ?? '', '/uploads/alipay.png'); ?>
    </div>
    <div class="card-head sub"><h2>右侧栏文案与数据</h2><span class="muted">数字留空则自动统计，填写后以前台展示为准</span></div>
    <div class="settings-grid two">
      <?php s_plain('sidebar_recommend_title', '推荐文章模块标题', $feats['sidebar_recommend_title'] ?? '精选文章'); ?>
      <?php s_plain('sidebar_tags_title', '标签模块标题', $feats['sidebar_tags_title'] ?? '标签'); ?>
      <?php s_plain('stat_posts', '文章数（留空自动）', $feats['stat_posts'] ?? ''); ?>
      <?php s_plain('stat_month', '本月更新（留空自动）', $feats['stat_month'] ?? ''); ?>
      <?php s_plain('stat_views', '累计浏览（留空自动）', $feats['stat_views'] ?? ''); ?>
      <?php s_plain('stat_label_1', '统计项 1 名称', $feats['stat_label_1'] ?? '博客文章'); ?>
      <?php s_plain('stat_label_2', '统计项 2 名称', $feats['stat_label_2'] ?? '本月更新'); ?>
      <?php s_plain('stat_label_3', '统计项 3 名称', $feats['stat_label_3'] ?? '累计浏览'); ?>
    </div>
  </div>

  <?php elseif ($tab === 'comment'): ?>
  <div class="card settings-card">
    <div class="card-head"><h2>评论系统</h2><span class="muted">显示在文章页底部</span></div>
    <div class="switch-grid">
      <?php s_check('comment_enabled', '启用评论', !empty($comment['enabled'])); ?>
    </div>
    <div class="settings-grid two">
      <div class="field"><label>评论方式</label>
        <select name="comment_provider">
          <option value="giscus" <?= ($comment['provider'] ?? 'giscus') === 'giscus' ? 'selected' : '' ?>>Giscus（GitHub Discussions）</option>
          <option value="custom" <?= ($comment['provider'] ?? '') === 'custom' ? 'selected' : '' ?>>自定义代码</option>
        </select>
      </div>
      <?php s_plain('giscus_repo', 'Giscus 仓库（owner/repo）', $comment['giscus_repo'] ?? '', 'owner/repo'); ?>
      <?php s_plain('giscus_repo_id', 'Giscus Repo ID', $comment['giscus_repo_id'] ?? '', 'R_kgDO...'); ?>
      <?php s_plain('giscus_category', 'Giscus 分类名', $comment['giscus_category'] ?? 'General', 'General'); ?>
      <?php s_plain('giscus_category_id', 'Giscus Category ID', $comment['giscus_category_id'] ?? '', 'DIC_kwDO...'); ?>
      <?php s_plain('giscus_theme', 'Giscus 主题', $comment['giscus_theme'] ?? 'preferred_color_scheme', 'preferred_color_scheme'); ?>
    </div>
    <div class="field full"><label>自定义评论代码（选择「自定义代码」时生效，原样输出到文章页）</label><textarea name="comment_custom_code" rows="6" class="code-area" placeholder="粘贴评论系统提供的 HTML/JS 代码"><?= e($comment['custom_code'] ?? '') ?></textarea></div>
    <p class="field-hint pad">Giscus 参数在 giscus.app 配置页生成；仓库需开启 Discussions 并安装 giscus app。</p>
  </div>

  <?php elseif ($tab === 'about'): ?>
  <div class="card settings-card">
    <div class="card-head"><h2>关于页面</h2><span class="muted">支持 Markdown 语法</span></div>
    <div class="field"><textarea name="about_content" rows="20" class="code-area"><?= e($about) ?></textarea></div>
  </div>
  <?php endif; ?>

  <div class="settings-actions"><button class="btn btn-primary" type="submit">💾 保存设置</button><a class="btn btn-ghost" href="<?= e(url('home')) ?>" target="_blank">查看前台效果 ↗</a></div>
</form>

<h3 class="sr-only">动态行模板</h3>
<template id="tpl-insp-row"><div class="repeat-row"><input type="text" name="insp_content[]" placeholder="输入一句轮播语"><button type="button" class="row-del" data-del>✕</button></div></template>
<template id="tpl-ann-row"><div class="repeat-row ann-row">
  <select name="ann_type[]"><option value="text">文字</option><option value="image">图片</option><option value="button">按钮</option></select>
  <input type="text" name="ann_content[]" placeholder="文字内容 / 按钮文字"><input type="text" name="ann_src[]" placeholder="图片 URL"><input type="text" name="ann_alt[]" placeholder="图片说明"><input type="text" name="ann_link[]" placeholder="链接"><input type="text" name="ann_style[]" placeholder="内联样式"><button type="button" class="row-del" data-del>✕</button>
</div></template>
<template id="tpl-nav-row"><div class="repeat-row nav-row"><input type="text" name="nav_text[]" placeholder="菜单名称"><input type="text" name="nav_link[]" placeholder="/?r=about 或 https://…"><select name="nav_target[]"><option value="_self">当前窗口</option><option value="_blank">新窗口</option></select><button type="button" class="row-del" data-del>✕</button><textarea name="nav_children[]" rows="2" placeholder="子菜单（可选），每行一条：名称|链接"></textarea></div></template>
<template id="tpl-social-row"><div class="repeat-row social-row"><select name="social_icon[]"><option value="github">GitHub</option><option value="rss">RSS</option><option value="email">邮箱</option><option value="twitter">Twitter/X</option><option value="weibo">微博</option><option value="link">通用链接</option></select><input type="text" name="social_label[]" placeholder="名称"><input type="text" name="social_link[]" placeholder="链接地址"><button type="button" class="row-del" data-del>✕</button></div></template>
<template id="tpl-friend-row"><div class="repeat-row friend-row"><input type="text" name="friend_nickname[]" placeholder="站点名称"><input type="text" name="friend_des[]" placeholder="站点描述"><input type="text" name="friend_avatar[]" placeholder="头像 URL"><input type="text" name="friend_url[]" placeholder="站点地址"><button type="button" class="row-del" data-del>✕</button></div></template>
