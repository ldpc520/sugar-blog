(function () {
  'use strict';

  /* 侧边栏折叠（移动端） */
  document.getElementById('sidebar-toggle')?.addEventListener('click', function () {
    document.getElementById('sidebar')?.classList.toggle('open');
  });

  /* 动态行：添加 / 删除 */
  document.querySelectorAll('[data-add]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var tpl = document.getElementById('tpl-' + btn.dataset.add);
      var box = document.getElementById(btn.dataset.add);
      if (tpl && box) box.appendChild(tpl.content.cloneNode(true));
    });
  });
  document.addEventListener('click', function (e) {
    var del = e.target.closest('[data-del]');
    if (del) {
      var row = del.closest('.repeat-row');
      if (row) row.remove();
    }
  });

  /* 设置页字段上传图片 */
  document.querySelectorAll('.upload-pick').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.createElement('input');
      input.type = 'file';
      input.accept = 'image/*';
      input.addEventListener('change', function () {
        if (!input.files[0]) return;
        var old = btn.textContent;
        btn.textContent = '…';
        var fd = new FormData();
        fd.append('file', input.files[0]);
        var token = document.querySelector('meta[name="csrf-token"]')?.content || '';
        fetch(window.location.pathname + '?r=upload', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': token } })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (res.ok) {
              var target = document.querySelector('[name="' + btn.dataset.target + '"]');
              if (target) { target.value = res.url; target.dispatchEvent(new Event('change')); }
            } else { alert('上传失败：' + res.error); }
            btn.textContent = old;
          })
          .catch(function (err) { btn.textContent = old; alert('上传失败：' + err); });
      });
      input.click();
    });
  });

  /* 主题色选择器 */
  var picker = document.getElementById('color-picker');
  var colorText = document.getElementById('theme-color');
  picker?.addEventListener('input', function () { if (colorText) colorText.value = picker.value; });
  colorText?.addEventListener('input', function () { if (/^#[0-9a-f]{6}$/i.test(colorText.value)) picker.value = colorText.value; });
  document.querySelectorAll('.color-dot').forEach(function (dot) {
    dot.addEventListener('click', function () {
      if (colorText) colorText.value = dot.dataset.color;
      if (picker) picker.value = dot.dataset.color;
    });
  });
})();
