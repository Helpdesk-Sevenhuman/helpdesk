<?php
declare(strict_types=1);

function adminHomeView(): void
{
    $users=(int)sql('SELECT COUNT(*) FROM users WHERE is_active=1')->fetchColumn();
    $categories=(int)sql('SELECT COUNT(*) FROM categories WHERE is_active=1')->fetchColumn();
    $priorities=(int)sql('SELECT COUNT(*) FROM priorities')->fetchColumn();
    $sections=[
        ['users','Người dùng','Tạo tài khoản hỗ trợ, đổi vai trò và quản lý quyền đăng nhập.',$users,'tài khoản đang hoạt động'],
        ['categories','Danh mục','Thêm, chỉnh sửa và ẩn danh mục yêu cầu.',$categories,'danh mục đang hoạt động'],
        ['sla','Cấu hình SLA','Đặt hạn phản hồi và giải quyết cho từng mức ưu tiên.',$priorities,'mức ưu tiên'],
    ];
    heading('Quản trị hệ thống','Quản lý tài khoản, danh mục hỗ trợ và cam kết dịch vụ.');
    ?>
    <div class="admin-section-grid">
      <?php foreach ($sections as [$page,$name,$description,$count,$unit]): ?>
        <a class="panel admin-destination" href="<?= h(url($page)) ?>">
          <span class="admin-destination-heading"><strong><?= h($name) ?></strong><span class="glass-arrow" aria-hidden="true"></span></span>
          <span class="muted"><?= h($description) ?></span>
          <span class="admin-destination-metric"><b><?= h($count) ?></b> <?= h($unit) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
    <?php
}

function managementView(string $page, array $actor, array $errors): void
{
    if ($page==='users') {
        usersView($actor,$errors);
    } elseif ($page==='categories') {
        categoriesView($errors);
    } else {
        heading('Cấu hình SLA','Thời hạn dùng giờ lịch 24/7. Cấu hình mới áp dụng cho yêu cầu tạo sau khi lưu.');
        ?>
        <div class="settings-grid"><?php foreach (sql('SELECT * FROM priorities ORDER BY level')->fetchAll() as $p):
            $editing=number(posted('id'))===(int)$p['id']; ?>
          <section class="panel"><h2><?= h($p['name']) ?></h2><form method="post" class="form-stack">
            <?= csrfField() ?><input type="hidden" name="id" value="<?= h($p['id']) ?>">
            <?php textField('response_hours','Giờ phản hồi',[],$editing ? posted('response_hours') : (string)$p['response_hours'],'number',['min'=>'1']);
            textField('resolve_hours','Giờ giải quyết',[],$editing ? posted('resolve_hours') : (string)$p['resolve_hours'],'number',['min'=>'1']);
            if ($editing) { fieldError($errors,'sla'); } ?>
            <button class="btn btn-primary" type="submit"><?= uiIcon('check') ?> Lưu thời hạn</button>
          </form></section>
        <?php endforeach; ?></div>
        <?php
    }
}

function toggleForm(int $id, bool $isActive, string $label, string $icon): void
{
    ?>
    <form method="post" class="inline-form"><?= csrfField() ?>
      <input type="hidden" name="id" value="<?= h($id) ?>"><input type="hidden" name="action" value="active">
      <input type="hidden" name="active" value="<?= $isActive ? '0' : '1' ?>">
      <button class="btn btn-outline-secondary btn-row" type="submit"><?= uiIcon($icon) ?> <?= h($label) ?></button>
    </form>
    <?php
}

function usersView(array $actor, array $errors): void
{
    $q=input('q',$_GET);
    $role=input('role',$_GET);
    $where=['1=1'];
    $args=[];
    if ($q!=='') {
        $where[]="(full_name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!')";
        array_push($args,likeLiteral($q),likeLiteral($q));
    }
    if (isset(ROLES[$role])) {
        $where[]='role=?';
        $args[]=$role;
    }
    $editId=number(input('edit',$_GET));
    $edited=$editId ? sql('SELECT id,full_name,email,role FROM users WHERE id=?',[$editId])->fetch() : null;
    if ($editId && !$edited) {
        fail(404,'Không tìm thấy tài khoản.');
    }
    $changed=posted('action')==='save';
    heading('Quản lý người dùng','Tạo tài khoản hỗ trợ, chỉnh sửa vai trò và khóa tài khoản.');
    ?>
    <div class="detail-grid">
      <section class="panel">
        <?php fieldError($errors,'account'); ?>
        <form method="get" class="filter-grid">
          <input type="hidden" name="page" value="users">
          <?php textField('q','Tìm theo tên hoặc email',[],$q,'search'); selectField('role','Vai trò',[''=>'Tất cả']+ROLES,$role); ?>
          <div class="filter-actions"><button class="btn btn-primary" type="submit"><?= uiIcon('filter') ?> Lọc</button></div>
        </form>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Họ tên</th><th>Email</th><th>Vai trò</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
        <?php foreach (sql('SELECT id,full_name,email,role,is_active FROM users WHERE '.implode(' AND ',$where).' ORDER BY full_name,id',$args)->fetchAll() as $row): ?>
          <tr><td><?= h($row['full_name']) ?></td><td class="account-email"><?= h($row['email']) ?></td><td><?= h(ROLES[$row['role']]) ?></td>
            <td><span class="status <?= $row['is_active'] ? 'record-active' : 'record-inactive' ?>"><?= $row['is_active'] ? 'Đang hoạt động' : 'Đã khóa' ?></span></td>
            <td><div class="table-actions"><a class="btn btn-quiet btn-row" href="<?= h(url('users',['edit'=>$row['id']])) ?>"><?= uiIcon('edit') ?> Sửa</a>
              <?php if ((int)$row['id']!==(int)$actor['id']) { toggleForm((int)$row['id'],(bool)$row['is_active'],$row['is_active'] ? 'Khóa' : 'Mở khóa',$row['is_active'] ? 'lock' : 'unlock'); } ?>
            </div></td></tr>
        <?php endforeach; ?></tbody></table></div>
      </section>
      <section class="panel">
        <h2><?= $edited ? 'Sửa tài khoản' : 'Tạo tài khoản hỗ trợ' ?></h2>
        <form method="post" class="form-stack">
          <?= csrfField() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= h($edited['id']??'') ?>">
          <?php textField('full_name','Họ và tên',$errors,$changed ? posted('full_name') : ($edited['full_name']??''),'text',['maxlength'=>100]);
          textField('email','Email',$errors,$changed ? posted('email') : ($edited['email']??''),'email',['maxlength'=>150]);
          selectField('role','Vai trò',$edited ? ROLES : array_intersect_key(ROLES,['agent'=>true,'lead'=>true]),$changed ? posted('role') : ($edited['role']??'agent'),$errors);
          authPasswordField('password',$edited ? 'Mật khẩu mới (không bắt buộc)' : 'Mật khẩu',$errors,'new-password'); ?>
          <div class="action-row"><button class="btn btn-primary" type="submit"><?= uiIcon('check') ?> Lưu tài khoản</button><?php if ($edited): ?><a class="btn btn-quiet" href="<?= h(url('users')) ?>"><?= uiIcon('cancel') ?> Hủy</a><?php endif; ?></div>
        </form>
      </section>
    </div>
    <?php
}

function categoriesView(array $errors): void
{
    $rows=sql('SELECT id,name,is_active FROM categories ORDER BY id')->fetchAll();
    $edit=number(input('edit',$_GET));
    $current=$edit ? sql('SELECT id,name FROM categories WHERE id=?',[$edit])->fetch() : null;
    if ($edit && !$current) {
        fail(404,'Không tìm thấy danh mục.');
    }
    heading('Quản lý danh mục','Danh mục đang hoạt động xuất hiện khi khách hàng tạo yêu cầu.');
    ?>
    <div class="detail-grid">
      <section class="panel"><div class="table-wrap"><table class="data-table"><thead><tr><th>Danh mục</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
      <?php foreach ($rows as $row): ?>
        <tr><td><?= h($row['name']) ?></td><td><span class="status <?= $row['is_active'] ? 'record-active' : 'record-inactive' ?>"><?= $row['is_active'] ? 'Đang hoạt động' : 'Đã ẩn' ?></span></td>
        <td><div class="table-actions"><a class="btn btn-quiet btn-row" href="<?= h(url('categories',['edit'=>$row['id']])) ?>"><?= uiIcon('edit') ?> Sửa</a>
        <?php toggleForm((int)$row['id'],(bool)$row['is_active'],$row['is_active'] ? 'Ẩn' : 'Hiện',$row['is_active'] ? 'hide' : 'show'); ?></div></td></tr>
      <?php endforeach; ?></tbody></table></div></section>
      <section class="panel"><h2><?= $current ? 'Sửa danh mục' : 'Thêm danh mục' ?></h2>
        <form method="post" class="form-stack"><?= csrfField() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= h($current['id']??'') ?>">
          <?php textField('name','Tên danh mục',$errors,posted('action')==='save' ? posted('name') : ($current['name']??''),'text',['maxlength'=>100]); ?>
          <div class="action-row"><button class="btn btn-primary" type="submit"><?= uiIcon('check') ?> Lưu danh mục</button><?php if ($current): ?><a class="btn btn-quiet" href="<?= h(url('categories')) ?>"><?= uiIcon('cancel') ?> Hủy</a><?php endif; ?></div>
        </form>
      </section>
    </div>
    <?php
}
