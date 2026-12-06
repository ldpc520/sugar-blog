<div class="page-head"><div><h1>账号设置</h1><p>当前登录账号：<?= e($adminUser['username'] ?? '') ?></p></div></div>

<div class="card settings-card narrow">
  <div class="card-head"><h2>修改密码</h2></div>
  <form method="post" action="<?= e(admin_url('profile')) ?>" class="simple-form">
    <?= csrf_field() ?>
    <div class="field"><label>原密码</label><input type="password" name="old_password" required autocomplete="current-password"></div>
    <div class="field"><label>新密码（至少 6 位）</label><input type="password" name="new_password" required minlength="6" autocomplete="new-password"></div>
    <button class="btn btn-primary" type="submit">修改密码</button>
  </form>
</div>
