<div class="page-head"><div><h1>标签管理</h1><p>直接在文章编辑页输入标签名即可自动关联</p></div></div>

<div class="admin-two-col">
  <div class="card">
    <div class="card-head"><h2>全部标签</h2><span class="muted"><?= count($tags) ?> 个</span></div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>标签</th><th>描述</th><th>文章数</th><th>排序</th><th class="align-right">操作</th></tr></thead>
        <tbody>
          <?php foreach ($tags as $tag): ?>
          <tr>
            <td><strong>#<?= e($tag['name']) ?></strong><?php if (empty($tag['id'])): ?><span class="pill pill-blue">自动</span><?php endif; ?></td>
            <td class="cell-sub"><?= e($tag['description'] ?? '') ?></td>
            <td><?= (int)($tag['count'] ?? 0) ?></td>
            <td><?= (int)($tag['sort_order'] ?? 0) ?></td>
            <td class="align-right">
              <?php if (!empty($tag['id'])): ?>
                <button class="table-action" type="button" onclick="fillTag(<?= (int)$tag['id'] ?>, <?= json_encode($tag['name'], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT) ?>, <?= json_encode($tag['slug'], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT) ?>, <?= json_encode($tag['description'] ?? '', JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT) ?>, <?= (int)$tag['sort_order'] ?>)">编辑</button>
                <form method="post" action="<?= e(admin_url('tag-delete')) ?>" class="inline-form" onsubmit="return confirm('删除标签？文章上的该标签也会移除')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$tag['id'] ?>"><button class="table-action danger" type="submit">删除</button></form>
              <?php else: ?><span class="muted">未建档</span><?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$tags): ?><tr><td colspan="5" class="table-empty">暂无标签</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h2 id="tag-form-title">新增标签</h2></div>
    <form method="post" action="<?= e(admin_url('tag-save')) ?>" class="simple-form" id="tag-form">
      <?= csrf_field() ?><input type="hidden" name="id" id="tag-id" value="0">
      <div class="field"><label>标签名称</label><input type="text" name="name" id="tag-name" required placeholder="例如：PHP"></div>
      <div class="field"><label>URL 别名</label><input type="text" name="slug" id="tag-slug" placeholder="留空自动生成"></div>
      <div class="field"><label>描述</label><textarea name="description" id="tag-desc" rows="3"></textarea></div>
      <div class="field"><label>排序值</label><input type="number" name="sort_order" id="tag-order" value="0"></div>
      <button class="btn btn-primary btn-block" type="submit">保存标签</button>
      <button class="btn btn-ghost btn-block" type="button" id="tag-reset" style="display:none">取消编辑</button>
    </form>
  </div>
</div>

<script>
function fillTag(id, name, slug, desc, order){
  document.getElementById('tag-id').value = id;
  document.getElementById('tag-name').value = name;
  document.getElementById('tag-slug').value = slug;
  document.getElementById('tag-desc').value = desc;
  document.getElementById('tag-order').value = order;
  document.getElementById('tag-form-title').textContent = '编辑标签';
  document.getElementById('tag-reset').style.display = 'block';
  document.querySelector('[name=name]').focus();
}
document.getElementById('tag-reset').addEventListener('click', function(){
  document.getElementById('tag-form').reset();
  document.getElementById('tag-id').value = 0;
  document.getElementById('tag-form-title').textContent = '新增标签';
  this.style.display = 'none';
});
</script>
