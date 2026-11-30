<?php
declare(strict_types=1);

function createView(array $errors): void
{
    heading('Tạo yêu cầu','Mô tả vấn đề để đội hỗ trợ có thể xử lý.');
    ?>
    <section class="panel form-panel"><form method="post" enctype="multipart/form-data" class="form-stack">
      <?= csrfField() ?>
      <?php textField('title','Tiêu đề',$errors,posted('title'),'text',['maxlength'=>150]); ?>
      <?php textareaField('description','Mô tả',$errors,posted('description'),7); ?>
      <div class="field-pair">
        <?php selectField('category_id','Danh mục',[''=>'Chọn danh mục']+catalog(),posted('category_id'),$errors); ?>
        <?php selectField('priority_id','Ưu tiên',[''=>'Chọn ưu tiên']+priorities(),posted('priority_id'),$errors); ?>
      </div>
      <?php filesField($errors); ?>
      <div class="action-row"><button class="btn btn-primary" type="submit"><?= uiIcon('send') ?> Gửi yêu cầu</button><a class="btn btn-quiet" href="<?= h(url('tickets')) ?>"><?= uiIcon('cancel') ?> Hủy</a></div>
    </form></section>
    <?php
}
