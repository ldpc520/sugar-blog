<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>预览：<?= e($previewTitle) ?></title>
<link rel="stylesheet" href="<?= e(asset('assets/front.css')) ?>">
<style>body{background:var(--bg);color:var(--text)}.preview-wrap{max-width:860px;margin:0 auto;padding:40px 24px}.preview-banner{background:#f59e0b;color:#1a1a1a;padding:8px 16px;border-radius:8px;margin-bottom:24px;font-size:13px}</style>
</head>
<body>
<div class="preview-wrap">
  <div class="preview-banner">文章预览（未保存的内容）</div>
  <h1><?= e($previewTitle) ?></h1>
  <div class="markdown-body"><?= $previewHtml ?></div>
</div>
</body>
</html>
