<?php
$isEdit = (bool)$post;
$formAction = admin_url('post-save');
$publishedValue = !empty($post['published_at']) ? date('Y-m-d\TH:i', strtotime($post['published_at'])) : date('Y-m-d\TH:i');
?>
<div class="page-head">
  <div><h1><?= $isEdit ? '编辑文章' : '新建文章' ?></h1><p>支持 Markdown 写作，所有改动保存后立即在前台生效</p></div>
  <div class="head-actions">
    <button class="btn btn-ghost" type="button" id="preview-btn">👁 预览</button>
    <a class="btn btn-ghost" href="<?= e(admin_url('posts')) ?>">返回列表</a>
  </div>
</div>

<form method="post" action="<?= e($formAction) ?>" id="post-form">
  <?= csrf_field() ?>
  <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int)$post['id'] ?>"><?php endif; ?>
  <input type="hidden" name="published_at" id="published_at" value="<?= e($publishedValue) ?>">

  <div class="editor-layout">
    <div class="editor-main card">
      <div class="editor-title-row">
        <input type="text" name="title" class="title-input" value="<?= e($post['title'] ?? '') ?>" placeholder="文章标题" required autofocus>
      </div>
      <div class="editor-toolbar">
        <button type="button" data-md="bold" title="粗体"><b>B</b></button>
        <button type="button" data-md="italic" title="斜体"><i>I</i></button>
        <button type="button" data-md="strike" title="删除线"><s>S</s></button>
        <span class="tool-sep"></span>
        <button type="button" data-md="h2" title="二级标题">H2</button>
        <button type="button" data-md="h3" title="三级标题">H3</button>
        <span class="tool-sep"></span>
        <button type="button" data-md="link" title="链接">🔗</button>
        <button type="button" data-md="image" title="图片">🖼</button>
        <button type="button" data-md="code" title="代码块">&lt;/&gt;</button>
        <button type="button" data-md="quote" title="引用">❝</button>
        <button type="button" data-md="list" title="列表">☰</button>
        <button type="button" data-md="table" title="表格">▦</button>
        <span class="tool-sep"></span>
        <button type="button" id="upload-btn" title="上传图片">⬆ 上传图片</button>
        <input type="file" id="upload-input" accept="image/*" hidden>
        <span class="tool-status" id="upload-status"></span>
      </div>
      <textarea name="content" id="content" class="markdown-editor" placeholder="在这里用 Markdown 写作…" spellcheck="false"><?= e($post['content'] ?? '') ?></textarea>
      <div class="editor-footer"><span id="char-count">0 字符</span><span>Markdown 语法 · 支持代码高亮语言标记</span></div>
    </div>

    <aside class="editor-side">
      <div class="card side-card">
        <div class="side-card-head">发布设置</div>
        <div class="field">
          <label>发布状态</label>
          <select name="status">
            <option value="published" <?= ($post['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>发布</option>
            <option value="draft" <?= ($post['status'] ?? '') === 'draft' ? 'selected' : '' ?>>草稿</option>
          </select>
        </div>
        <div class="field">
          <label>发布时间</label>
          <input type="datetime-local" id="published_at_input" value="<?= e($publishedValue) ?>">
        </div>
        <label class="check-row"><input type="checkbox" name="featured" value="1" <?= !empty($post['featured']) ? 'checked' : '' ?>> 设为精选文章</label>
        <div class="field">
          <label>排序值（越小越靠前）</label>
          <input type="number" name="sort_order" value="<?= (int)($post['sort_order'] ?? 0) ?>">
        </div>
        <button class="btn btn-primary btn-block" type="submit">💾 保存文章</button>
      </div>

      <div class="card side-card">
        <div class="side-card-head">文章属性</div>
        <div class="field"><label>分类</label>
          <select name="category_id">
            <option value="0">未分类</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>" <?= (int)($post['category_id'] ?? 0) === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label>标签（逗号分隔）</label><input type="text" name="tags" value="<?= e(implode(', ', parse_tags($post['tags'] ?? '[]'))) ?>" placeholder="PHP, 前端, 随笔"></div>
        <div class="field"><label>URL 别名</label><input type="text" name="slug" value="<?= e($post['slug'] ?? '') ?>" placeholder="留空自动生成"></div>
        <div class="field"><label>封面图 URL</label><input type="text" name="cover" value="<?= e($post['cover'] ?? '') ?>" placeholder="/uploads/202612/xxx.jpg"></div>
        <div class="field"><label>摘要（留空自动截取）</label><textarea name="excerpt" rows="3" placeholder="文章列表显示的摘要"><?= e($post['excerpt'] ?? '') ?></textarea></div>
      </div>
    </aside>
  </div>
</form>

<form id="preview-form" method="post" action="<?= e(admin_url('post-preview')) ?>" target="_blank">
  <?= csrf_field() ?>
  <input type="hidden" name="title" id="preview-title">
  <input type="hidden" name="content" id="preview-content">
</form>

<script>
(function(){
  var editor = document.getElementById('content');
  var count = document.getElementById('char-count');
  function updateCount(){ count.textContent = editor.value.length + ' 字符'; }
  editor.addEventListener('input', updateCount); updateCount();

  document.getElementById('published_at_input').addEventListener('change', function(){
    document.getElementById('published_at').value = this.value;
  });

  function wrap(before, after, placeholder){
    var s = editor.selectionStart, e = editor.selectionEnd;
    var text = editor.value.slice(s, e) || placeholder || '';
    editor.value = editor.value.slice(0, s) + before + text + after + editor.value.slice(e);
    editor.focus(); editor.setSelectionRange(s + before.length, s + before.length + text.length);
    updateCount();
  }
  function linePrefix(prefix){
    var s = editor.selectionStart;
    var lineStart = editor.value.lastIndexOf('\n', s - 1) + 1;
    editor.value = editor.value.slice(0, lineStart) + prefix + editor.value.slice(lineStart);
    editor.focus(); editor.setSelectionRange(s + prefix.length, s + prefix.length);
    updateCount();
  }
  document.querySelectorAll('[data-md]').forEach(function(btn){
    btn.addEventListener('click', function(){
      var act = this.dataset.md;
      if (act === 'bold') wrap('**','**','粗体文字');
      else if (act === 'italic') wrap('*','*','斜体文字');
      else if (act === 'strike') wrap('~~','~~','删除线');
      else if (act === 'h2') linePrefix('## ');
      else if (act === 'h3') linePrefix('### ');
      else if (act === 'link') wrap('[','](https://)','链接文字');
      else if (act === 'image') wrap('![','](/uploads/xxx.jpg)','图片描述');
      else if (act === 'code') wrap('\n```js\n','\n```\n','console.log("hello");');
      else if (act === 'quote') linePrefix('> ');
      else if (act === 'list') linePrefix('- ');
      else if (act === 'table') wrap('\n| 列1 | 列2 |\n| --- | --- |\n| 内容 | 内容 |\n','','');
    });
  });

  var uploadInput = document.getElementById('upload-input');
  var status = document.getElementById('upload-status');
  document.getElementById('upload-btn').addEventListener('click', function(){ uploadInput.click(); });
  uploadInput.addEventListener('change', function(){
    if (!this.files[0]) return;
    status.textContent = '上传中…';
    var fd = new FormData(); fd.append('file', this.files[0]);
    fetch(<?= json_encode(admin_url('upload')) ?>, {method:'POST', body:fd, credentials:'same-origin', headers:{'X-CSRF-Token':document.querySelector('meta[name=csrf-token]').content}})
      .then(function(r){ return r.json(); })
      .then(function(res){
        if (res.ok) {
          wrap('![' + '图片' + '](' + res.url + ')', '', '');
          status.textContent = '上传成功';
        } else { status.textContent = '失败：' + res.error; }
        setTimeout(function(){ status.textContent=''; }, 3000);
      }).catch(function(err){ status.textContent = '上传失败：' + err; });
    this.value = '';
  });

  document.getElementById('preview-btn').addEventListener('click', function(){
    document.getElementById('preview-title').value = document.querySelector('[name=title]').value;
    document.getElementById('preview-content').value = editor.value;
    document.getElementById('preview-form').submit();
  });
})();
</script>
