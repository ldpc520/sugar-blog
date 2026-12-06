<div class="page-head"><div><h1>分类管理</h1><p>分类会显示在前台导航与文章卡片上</p></div></div>

<div class="admin-two-col">
  <div class="card">
    <div class="card-head"><h2>全部分类</h2><span class="muted"><?= count($categories) ?> 个</span></div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>名称</th><th>别名</th><th>文章数</th><th>排序</th><th class="align-right">操作</th></tr></thead>
        <tbody>
          <?php foreach ($categories as $cat): ?>
          <tr>
            <td><strong><?= e($cat['name']) ?></strong><div class="cell-sub"><?= e($cat['description']) ?></div></td>
            <td><code><?= e($cat['slug']) ?></code></td>
            <td><?= (int)$cat['post_count'] ?></td>
            <td><?= (int)$cat['sort_order'] ?></td>
            <td class="align-right">
              <button class="table-action" type="button" onclick="fillCat(<?= (int)$cat['id'] ?>, <?= json_encode($cat['name'], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT) ?>, <?= json_encode($cat['slug'], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT) ?>, <?= json_encode($cat['description'], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT) ?>, <?= (int)$cat['sort_order'] ?>)">编辑</button>
              <form method="post" action="<?= e(admin_url('category-delete')) ?>" class="inline-form" onsubmit="return confirm('删除分类？其下文章将变为未分类')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$cat['id'] ?>"><button class="table-action danger" type="submit">删除</button></form>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$categories): ?><tr><td colspan="5" class="table-empty">暂无分类</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h2 id="cat-form-title">新增分类</h2></div>
    <form method="post" action="<?= e(admin_url('category-save')) ?>" class="simple-form" id="cat-form">
      <?= csrf_field() ?><input type="hidden" name="id" id="cat-id" value="0">
      <div class="field"><label>分类名称</label><input type="text" name="name" id="cat-name" required placeholder="例如：技术笔记"></div>
      <div class="field"><label>URL 别名</label><input type="text" name="slug" id="cat-slug" placeholder="留空自动生成"></div>
      <div class="field"><label>描述</label><textarea name="description" id="cat-desc" rows="3" placeholder="这个分类是做什么的"></textarea></div>
      <div class="field"><label>排序值</label><input type="number" name="sort_order" id="cat-order" value="0"></div>
      <button class="btn btn-primary btn-block" type="submit">保存分类</button>
      <button class="btn btn-ghost btn-block" type="button" id="cat-reset" style="display:none">取消编辑</button>
    </form>
  </div>
</div>

<script>
function fillCat(id, name, slug, desc, order){
  document.getElementById('cat-id').value = id;
  document.getElementById('cat-name').value = name;
  document.getElementById('cat-slug').value = slug;
  document.getElementById('cat-desc').value = desc;
  document.getElementById('cat-order').value = order;
  document.getElementById('cat-form-title').textContent = '编辑分类';
  document.getElementById('cat-reset').style.display = 'block';
  document.querySelector('[name=name]').focus();
}
document.getElementById('cat-reset').addEventListener('click', function(){
  document.getElementById('cat-form').reset();
  document.getElementById('cat-id').value = 0;
  document.getElementById('cat-form-title').textContent = '新增分类';
  this.style.display = 'none';
});
</script>
