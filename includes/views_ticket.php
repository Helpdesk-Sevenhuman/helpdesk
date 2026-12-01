<?php
declare(strict_types=1);

function statusBadge(string $status, ?string $label=null): string
{
    return '<span class="status status-'.h($status).'">'.h($label??STATUSES[$status]).'</span>';
}

function customerTicketStatus(array $ticket): string
{
    return match ($ticket['status']) {
        'new'=>$ticket['assignee_id'] ? 'Đã có người xử lý' : 'Chưa giao',
        'waiting'=>'Cần bạn phản hồi',
        default=>STATUSES[$ticket['status']],
    };
}

function priorityBadge(array $t): string
{
    return '<span class="status priority-'.h($t['priority_id']).'">'.h($t['priority']).'</span>';
}

function slaBadge(array $t): string
{
    [$label,$tone]=slaLabel($t);
    return '<span class="status sla-'.h($tone).'">'.h($label).'</span>';
}

function ticketListView(string $page, array $actor): void
{
    $view=filterTickets($page,$actor);
    if ($page==='tickets') {
        customerTicketList($view);
        return;
    }
    $f=$view['filters'];
    $queue=$page==='queue';
    $canClaim=$queue && ($f['queue']??'')==='unassigned';
    heading($queue ? 'Hàng đợi' : 'Tất cả yêu cầu',$queue ? 'Yêu cầu được sắp theo hạn SLA gần nhất.' : 'Tra cứu và quản lý các yêu cầu hỗ trợ.');
    if ($queue): ?>
      <nav class="tabs" aria-label="Hàng đợi">
        <?php foreach (['mine'=>'Của tôi','unassigned'=>'Chưa giao'] as $key=>$label): ?>
          <a href="<?= h(url('queue',['queue'=>$key])) ?>"<?= ($f['queue']??'')===$key ? ' aria-current="page"' : '' ?>><?= h($label) ?> <span><?= h($view['counter'][$key]) ?></span></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
    <section class="panel list-panel">
      <form id="ticket-filters" method="get" action="<?= h(basePath()) ?>/index.php" class="filter-grid" aria-label="Bộ lọc yêu cầu">
        <input type="hidden" name="page" value="<?= h($page) ?>">
        <?php if ($queue): ?><input type="hidden" name="queue" value="<?= h($f['queue']) ?>"><?php endif; ?>
        <?php if (($f['sla']??'')==='overdue'): ?><input type="hidden" name="sla" value="overdue"><?php endif; ?>
        <?php
        textField('q','Tìm theo mã, tiêu đề hoặc mô tả',[],$f['q']??'','search',['maxlength'=>150,'placeholder'=>'Tìm yêu cầu']);
        selectField('status','Trạng thái',[''=>'Tất cả']+STATUSES,$f['status']??'');
        selectField('priority','Ưu tiên',[''=>'Tất cả']+priorities(),$f['priority']??'');
        selectField('category','Danh mục',[''=>'Tất cả']+catalog(false),$f['category']??'');
        if (!$queue) {
            $agents=sql("SELECT id,full_name FROM users WHERE role='agent' OR id IN (SELECT assignee_id FROM tickets) ORDER BY full_name")->fetchAll(PDO::FETCH_KEY_PAIR);
            selectField('assignee','Người xử lý',[''=>'Tất cả','none'=>'Chưa giao']+$agents,$f['assignee']??'');
        }
        textField('from','Từ ngày',[],$f['from']??'','date');
        textField('to','Đến ngày',[],$f['to']??'','date');
        ?>
        <div class="filter-actions"><button class="btn btn-primary" type="submit"><?= uiIcon('filter') ?> Lọc</button><a class="btn btn-quiet" href="<?= h(url($page,$queue ? ['queue'=>$f['queue']] : [])) ?>"><?= uiIcon('reset') ?> Bỏ lọc</a></div>
      </form>
      <div class="list-summary"><strong><?= h($view['total']) ?> yêu cầu</strong><?php if (($f['sla']??'')==='overdue'): ?><span class="status sla-late">Quá hạn SLA</span><?php endif; ?></div>
      <?php if (!$view['records']): ?>
        <div class="empty"><h2>Không có yêu cầu phù hợp</h2>
        </div>
      <?php else: ?>
        <div class="table-wrap" role="region" aria-label="Danh sách yêu cầu hỗ trợ" tabindex="0"><table class="data-table">
          <thead><tr><th scope="col">Mã</th><th scope="col">Tiêu đề</th><th scope="col">Danh mục</th><th scope="col">Ưu tiên</th><th scope="col">Trạng thái</th><th scope="col">Người xử lý</th><th scope="col">SLA</th><th scope="col">Cập nhật</th><?php if ($canClaim): ?><th scope="col">Thao tác</th><?php endif; ?></tr></thead>
          <tbody><?php foreach ($view['records'] as $t): ?>
            <tr><td><a class="ticket-code" href="<?= h(url('ticket',['id'=>$t['id']])) ?>"><?= h($t['code']) ?></a></td>
              <td class="ticket-title"><a href="<?= h(url('ticket',['id'=>$t['id']])) ?>"><?= h($t['title']) ?></a></td>
              <td><?= h($t['category']) ?></td><td><?= priorityBadge($t) ?></td><td><?= statusBadge($t['status']) ?></td>
              <td><?= h($t['assignee']??'Chưa giao') ?></td>
              <td><?= slaBadge($t) ?></td><td class="muted nowrap"><?= h(formatDate($t['updated_at'])) ?></td>
              <?php if ($canClaim): ?><td><?php if ($t['status']==='new'): ?>
                <form method="post" action="<?= h(url('ticket',['id'=>$t['id']])) ?>"><?= csrfField() ?><input type="hidden" name="action" value="claim"><button class="btn btn-outline-secondary" type="submit"><?= uiIcon('check') ?> Nhận</button></form>
              <?php endif; ?></td><?php endif; ?></tr>
          <?php endforeach; ?></tbody>
        </table></div>
      <?php endif; ?>
      <?php ticketPagination($page,$view); ?>
    </section>
    <?php
}

function customerTicketList(array $view): void
{
    $f=$view['filters'];
    $active=count(array_intersect_key($f,array_flip(['status','priority','category','from','to','sla','assignee'])));
    ?>
    <div class="page-heading customer-ticket-heading" data-enter>
      <div><h1>Ticket của tôi</h1><p><?= h($view['total']) ?> yêu cầu</p></div>
      <div class="customer-ticket-actions">
        <div class="ticket-search" role="search" aria-label="Tìm yêu cầu">
          <input class="form-control" type="search" name="q" form="ticket-filters" maxlength="150" value="<?= h($f['q']??'') ?>" aria-label="Tìm theo mã, tiêu đề hoặc mô tả" placeholder="Mã, tiêu đề…">
          <button class="btn btn-outline-secondary" type="submit" form="ticket-filters" aria-label="Tìm kiếm"><?= uiIcon('search') ?><span class="ticket-search-label">Tìm kiếm</span></button>
        </div>
        <a class="btn btn-primary ticket-create" href="<?= h(url('new')) ?>"><?= uiIcon('new') ?> Tạo yêu cầu</a>
      </div>
    </div>
    <section class="panel customer-ticket-panel" aria-label="Danh sách yêu cầu">
      <form id="ticket-filters" method="get" action="<?= h(basePath()) ?>/index.php" class="customer-ticket-filters" aria-label="Bộ lọc yêu cầu">
        <input type="hidden" name="page" value="tickets">
        <?php foreach (array_intersect_key($f,['sla'=>true,'assignee'=>true]) as $key=>$value): ?>
          <input type="hidden" name="<?= h($key) ?>" value="<?= h($value) ?>">
        <?php endforeach; ?>
        <details class="customer-filter-disclosure">
          <summary class="btn btn-outline-secondary"><?= uiIcon('filter') ?> Bộ lọc<?= $active ? ' ('.h($active).')' : '' ?></summary>
          <div class="filter-grid customer-filter-fields">
            <?php selectField('status','Trạng thái',[''=>'Tất cả']+array_replace(STATUSES,['waiting'=>'Cần bạn phản hồi']),$f['status']??'');
            selectField('priority','Ưu tiên',[''=>'Tất cả']+priorities(),$f['priority']??'');
            selectField('category','Danh mục',[''=>'Tất cả']+catalog(false),$f['category']??'');
            textField('from','Từ ngày',[],$f['from']??'','date');
            textField('to','Đến ngày',[],$f['to']??'','date'); ?>
            <div class="filter-actions"><button class="btn btn-primary" type="submit">Áp dụng</button></div>
          </div>
        </details>
        <?php if ($f): ?><a class="btn btn-quiet customer-filter-reset" href="<?= h(url('tickets')) ?>">Bỏ lọc</a><?php endif; ?>
      </form>
      <?php if (!$view['records']): ?>
        <div class="empty"><h2><?= $f ? 'Không có yêu cầu phù hợp' : 'Bạn chưa có yêu cầu nào' ?></h2></div>
      <?php else: ?>
        <ul class="customer-ticket-list" role="list">
          <?php foreach ($view['records'] as $t): [$sla,$tone]=slaLabel($t); ?>
            <li><a class="customer-ticket-row" href="<?= h(url('ticket',['id'=>$t['id']])) ?>">
              <span class="customer-ticket-main"><strong><?= h($t['title']) ?></strong>
                <span class="customer-ticket-meta"><span><?= h($t['code']) ?></span><span><?= h($t['category']) ?></span><span><?= h($t['priority']) ?></span></span>
              </span>
              <span class="customer-ticket-state">
                <span class="customer-ticket-badges"><?= statusBadge($t['status'],customerTicketStatus($t)) ?>
                  <?php if (in_array($tone,['late','soon'],true)): ?><span class="status sla-<?= h($tone) ?>"><?= h($sla) ?></span><?php endif; ?>
                </span>
                <?php if ($t['assignee']): ?><span class="customer-ticket-owner"><span class="visually-hidden">Người xử lý </span><?= h($t['assignee']) ?></span><?php endif; ?>
              </span>
              <span class="customer-ticket-updated"><span>Cập nhật</span><time datetime="<?= h(str_replace(' ','T',$t['updated_at'])) ?>+07:00"><?= h(formatDate($t['updated_at'])) ?></time></span>
              <?= uiIcon('next','customer-ticket-arrow') ?>
            </a></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <?php ticketPagination('tickets',$view); ?>
    </section>
    <?php
}

function ticketPagination(string $page, array $view): void
{
    $f=$view['filters'];
    if ($view['pages']>1): ?><nav class="pagination-bar" aria-label="Phân trang">
        <?php if ($view['current']>1): ?><a class="btn btn-outline-secondary" href="<?= h(url($page,$f+['p'=>$view['current']-1])) ?>"><?= uiIcon('back') ?> Trang trước</a><?php endif; ?>
        <span>Trang <?= h($view['current']) ?> / <?= h($view['pages']) ?></span>
        <?php if ($view['current']<$view['pages']): ?><a class="btn btn-outline-secondary" href="<?= h(url($page,$f+['p'=>$view['current']+1])) ?>">Trang sau <?= uiIcon('next') ?></a><?php endif; ?>
    </nav><?php endif; ?>
    <?php
}

function filesField(array $errors): void
{
    ?>
    <label class="form-field"><span>Tệp đính kèm</span><input class="form-control" type="file" name="files[]" multiple accept=".jpg,.png,.pdf,.docx,.txt">
      <small>Tối đa 3 tệp, 5 MB mỗi tệp. JPG, PNG, PDF, DOCX hoặc TXT.</small>
      <?php fieldError($errors,'files'); ?>
    </label>
    <?php
}

function attachmentLinks(array $files): void
{
    if (!$files) {
        return;
    }
    echo '<ul class="attachment-list">';
    foreach ($files as $file) {
        echo '<li><a href="'.h(url('download',['id'=>$file['id']])).'">'.h($file['original_name']).'</a> <small>'.h(max(1,(int)ceil($file['size']/1024))).' KB</small></li>';
    }
    echo '</ul>';
}

function describeHistory(array $row, array $categories, array $priorities): string
{
    $old=$row['old_value'];
    $new=$row['new_value'];
    [$label,$from,$to]=match($row['field']) {
        'status'=>['Trạng thái',STATUSES[$old]??$old,STATUSES[$new]??$new],
        'priority'=>['Ưu tiên',$priorities[$old]??$old,$priorities[$new]??$new],
        'category'=>['Danh mục',$categories[$old]??$old,$categories[$new]??$new],
        'assignee'=>['Người xử lý',$row['old_agent']??$old,$row['new_agent']??$new],
        default=>[$row['field'],$old,$new],
    };
    return $row['field']==='created' ? 'Tạo ticket' : $label.' · '.($from??'—').' → '.($to??'—');
}

function customerTicketProgress(array $ticket, string $assignee, string $category): void
{
    [$next,$target,$label]=match ($ticket['status']) {
        'new'=>[$ticket['assignee_id'] ? 'Nhân viên hỗ trợ sẽ kiểm tra yêu cầu và cập nhật tại đây.' : 'Bạn sẽ nhận thông báo khi có nhân viên tiếp nhận yêu cầu.',null,null],
        'in_progress'=>['Nhân viên hỗ trợ đang xử lý. Bạn có thể bổ sung thông tin nếu cần.','ticket-reply','Bổ sung thông tin'],
        'waiting'=>['Xem câu hỏi trong dòng thời gian và gửi thông tin để nhân viên tiếp tục xử lý.','ticket-reply','Gửi phản hồi'],
        'resolved'=>['Xem giải pháp trong dòng thời gian, sau đó xác nhận hoặc mở lại nếu lỗi còn xảy ra.','ticket-status','Kiểm tra và xác nhận'],
        'closed'=>['Yêu cầu đã kết thúc. Các phản hồi và giải pháp vẫn có trong dòng thời gian.',null,null],
    };
    ?>
    <section class="panel ticket-progress" aria-labelledby="ticket-progress-heading">
      <div class="ticket-progress-heading"><h2 id="ticket-progress-heading">Tiến độ yêu cầu</h2><?= statusBadge($ticket['status'],customerTicketStatus($ticket)) ?></div>
      <dl class="ticket-progress-facts">
        <div><dt>Đã tiếp nhận</dt><dd><?= h(formatDate($ticket['created_at'])) ?></dd></div>
        <div><dt>Người xử lý</dt><dd><?= h($assignee) ?></dd></div>
        <div><dt>Hạn phản hồi đầu tiên (SLA)</dt><dd><?= h(formatDate($ticket['sla_response_due'])) ?></dd></div>
        <div><dt>Hạn giải quyết</dt><dd><?= h(formatDate($ticket['sla_resolve_due'])) ?></dd></div>
      </dl>
      <dl class="ticket-progress-meta">
        <div><dt>Danh mục</dt><dd><?= h($category) ?></dd></div>
        <div><dt>Ưu tiên</dt><dd><?= priorityBadge($ticket) ?></dd></div>
        <div><dt>SLA</dt><dd><?= slaBadge($ticket) ?></dd></div>
      </dl>
      <div class="ticket-progress-next"><p><?= h($next) ?></p>
        <?php if ($target): ?><a href="#<?= h($target) ?>" class="btn btn-outline-secondary"><?= h($label) ?> <?= uiIcon('next') ?></a><?php endif; ?>
      </div>
    </section>
    <?php
}

function detailView(int $id, array $actor, array $errors): void
{
    ['t'=>$t,'byComment'=>$files,'history'=>$history,'rating'=>$rating,'timeline'=>$timeline]=ticketDetail($id,$actor);
    $customer=$actor['role']==='customer';
    $manager=in_array($actor['role'],['lead','admin'],true);
    $categories=catalog(false);
    $priorities=priorities();
    $assignee=$t['assignee_id'] ? sql('SELECT full_name FROM users WHERE id=?',[(int)$t['assignee_id']])->fetchColumn() : 'Chưa giao';
    $t['priority']=$priorities[$t['priority_id']];
    $transitions=allowedTransitions($t,$actor);
    $showRating=$rating || ($customer && in_array($t['status'],['resolved','closed'],true));
    $action=posted('action');
    ?>
    <a class="back-link" href="<?= h(url($customer ? 'tickets' : ($actor['role']==='agent' ? 'queue' : 'all'))) ?>"><?= uiIcon('back') ?> Danh sách yêu cầu</a>
    <div class="detail-head"><div class="eyebrow"><?= h($t['code']) ?></div><?php heading($t['title']); ?></div>
    <?php if ($customer): customerTicketProgress($t,(string)$assignee,$categories[$t['category_id']]); endif; ?>
    <div class="detail-grid<?= $customer ? ' customer-ticket-detail' : '' ?>">
      <div class="detail-main">
        <section class="panel">
          <h2>Nội dung yêu cầu</h2><p class="user-text"><?= h($t['description']) ?></p>
          <?php attachmentLinks($files[0]??[]); ?>
        </section>
        <section class="panel">
          <h2>Dòng thời gian</h2>
          <ol class="timeline">
            <?php foreach ($timeline as $row): ?>
              <li class="<?= !empty($row['is_internal']) ? 'internal' : '' ?>">
                <div class="entry-meta"><strong><?= h($row['full_name']??'Hệ thống') ?></strong>
                  <?php if (!empty($row['is_internal'])): ?><span class="status sla-soon">Nội bộ</span><?php endif; ?>
                  <time><?= h(formatDate($row['created_at'])) ?></time></div>
                <?php if ($row['kind']==='history'): ?><p><?= h(describeHistory($row,$categories,$priorities)) ?></p>
                <?php else: ?><p class="user-text"><?= h($row['body']) ?></p><?php attachmentLinks($files[$row['id']]??[]); endif; ?>
              </li>
            <?php endforeach; ?>
          </ol>
          <?php $commentErrors=$action==='comment' ? $errors : []; ?>
          <?php if (!$customer || $t['status']!=='closed'): ?>
          <form id="ticket-reply" method="post" enctype="multipart/form-data" class="form-stack comment-form">
            <?= csrfField() ?><input type="hidden" name="action" value="comment">
            <?php if ($t['status']==='closed'): ?>
              <label class="form-field"><span>Bình luận</span><textarea class="form-control" rows="2" disabled placeholder="Yêu cầu đã đóng"></textarea></label>
            <?php else: ?>
              <?php textareaField('body',$customer ? 'Phản hồi' : 'Bình luận',$commentErrors,$action==='comment' ? posted('body') : '',$customer ? 3 : 4); ?>
              <?php if ($customer): ?>
                <div class="customer-reply-actions">
                  <details class="customer-reply-attachments"<?= isset($commentErrors['files']) ? ' open' : '' ?>>
                    <summary class="btn btn-outline-secondary"><?= uiIcon('upload') ?> Đính kèm tệp</summary>
                    <?php filesField($commentErrors); ?>
                  </details>
                  <button class="btn btn-primary" type="submit"><?= uiIcon('send') ?> Gửi phản hồi</button>
                </div>
              <?php else: ?>
              <label class="check-field"><input type="checkbox" name="internal" value="1"<?= $action==='comment' && posted('internal')==='1' ? ' checked' : '' ?>> Ghi chú nội bộ</label>
              <?php filesField($commentErrors); ?>
              <div><button class="btn btn-primary" type="submit"><?= uiIcon('send') ?> Gửi bình luận</button></div>
              <?php endif; ?>
            <?php endif; ?>
          </form>
          <?php endif; ?>
        </section>
        <?php if (!$customer): ?>
        <details class="panel history-panel"><summary>Lịch sử thay đổi</summary>
          <ol class="timeline">
            <?php foreach ($history as $row): ?><li><div class="entry-meta"><strong><?= h($row['full_name']??'Hệ thống') ?></strong><time><?= h(formatDate($row['created_at'])) ?></time></div><p><?= h(describeHistory($row,$categories,$priorities)) ?></p></li><?php endforeach; ?>
          </ol>
        </details>
        <?php endif; ?>
      </div>
      <?php if (!$customer || $transitions || $showRating): ?>
      <aside class="detail-side">
        <?php if (!$customer): ?>
        <section class="panel">
          <h2>Thông tin</h2>
          <dl class="facts"><dt>Trạng thái</dt><dd><?= statusBadge($t['status']) ?></dd>
            <dt>Ưu tiên</dt><dd><?= priorityBadge($t) ?></dd>
            <dt>Danh mục</dt><dd><?= h($categories[$t['category_id']]) ?></dd>
            <dt>Người xử lý</dt><dd><?= h($assignee) ?></dd>
            <dt>Ngày tạo</dt><dd><?= h(formatDate($t['created_at'])) ?></dd>
            <dt>SLA</dt><dd><?= slaBadge($t) ?></dd>
            <dt>Hạn phản hồi</dt><dd><?= h(formatDate($t['sla_response_due'])) ?></dd>
            <dt>Hạn giải quyết</dt><dd><?= h(formatDate($t['sla_resolve_due'])) ?></dd>
          </dl>
        </section>
        <?php endif; ?>
        <?php if ($transitions): ?>
          <section class="panel" id="ticket-status"><h2>Cập nhật trạng thái</h2>
            <?php if ($customer): ?>
            <form method="post" class="form-stack">
              <?= csrfField() ?><input type="hidden" name="action" value="status">
              <input type="hidden" name="status" value="closed">
              <button class="btn btn-primary" type="submit"><?= uiIcon('check') ?> Xác nhận đã xong</button>
            </form>
            <?php if (in_array('in_progress',$transitions,true)): ?>
            <details class="mt-3"<?= isset($errors['note']) ? ' open' : '' ?>>
              <summary>Mở lại yêu cầu</summary>
              <form method="post" class="form-stack mt-2">
                <?= csrfField() ?><input type="hidden" name="action" value="status">
                <input type="hidden" name="status" value="in_progress">
                <?php textareaField('note','Lý do mở lại',$errors,posted('note'),3); ?>
                <button class="btn btn-outline-secondary" type="submit"><?= uiIcon('reset') ?> Mở lại</button>
              </form>
            </details>
            <?php endif; ?>
            <?php else: ?>
            <form method="post" class="form-stack">
              <?= csrfField() ?><input type="hidden" name="action" value="status">
              <?php $labels=array_intersect_key(STATUSES,array_flip($transitions));
              selectField('status','Chuyển trạng thái',$labels,posted('status'));
              if ($transitions!==['closed'] && ($t['status']!=='new')) {
                  textareaField('note','Câu hỏi hoặc giải pháp',$errors,posted('note'),3);
              } ?>
              <button class="btn btn-primary" type="submit"><?= uiIcon($t['status']==='new' ? 'start' : 'check') ?> <?= $t['status']==='new' ? 'Bắt đầu xử lý' : 'Cập nhật' ?></button>
            </form>
            <?php endif; ?>
          </section>
        <?php endif; ?>
        <?php if ($manager && $t['status']!=='closed'): ?>
          <section class="panel"><h2>Phân công</h2>
            <form method="post" class="form-stack">
              <?= csrfField() ?><input type="hidden" name="action" value="assign">
              <?php $choices=[''=>'Chọn nhân viên']; foreach (agents() as $agent) { $choices[$agent['id']]=$agent['full_name'].' · '.$agent['open_count'].' đang mở'; }
              selectField('assignee_id','Nhân viên hỗ trợ',$choices,$action==='assign' ? posted('assignee_id') : (string)$t['assignee_id'],$errors); ?>
              <button class="btn btn-primary" type="submit"><?= uiIcon('assign') ?> Giao yêu cầu</button>
            </form>
          </section>
          <section class="panel"><h2>Phân loại</h2>
            <form method="post" class="form-stack">
              <?= csrfField() ?><input type="hidden" name="action" value="classify">
              <?php selectField('category_id','Danh mục',catalog()+[$t['category_id']=>$categories[$t['category_id']]],$action==='classify' ? posted('category_id') : (string)$t['category_id'],$errors); ?>
              <?php selectField('priority_id','Ưu tiên',$priorities,$action==='classify' ? posted('priority_id') : (string)$t['priority_id'],$errors); ?>
              <button class="btn btn-outline-secondary" type="submit"><?= uiIcon('check') ?> Lưu phân loại</button>
            </form>
          </section>
        <?php elseif ($actor['role']==='agent' && !$t['assignee_id'] && $t['status']==='new'): ?>
          <section class="panel"><h2>Phân công</h2><form method="post"><?= csrfField() ?><input type="hidden" name="action" value="claim"><button class="btn btn-primary" type="submit"><?= uiIcon('check') ?> Nhận xử lý</button></form></section>
        <?php endif; ?>
        <?php if ($showRating): ?>
          <section class="panel"><h2>Đánh giá hỗ trợ</h2>
            <?php if ($rating): ?><p class="rating"><?= h($rating['stars']) ?> / 5 sao</p><?php if ($rating['comment']): ?><p class="user-text"><?= h($rating['comment']) ?></p><?php endif; ?>
            <?php else: ?>
              <form method="post" class="form-stack">
                <?= csrfField() ?><input type="hidden" name="action" value="rate">
                <?php selectField('stars','Mức độ hài lòng',[''=>'Chọn số sao',1=>'1 sao',2=>'2 sao',3=>'3 sao',4=>'4 sao',5=>'5 sao'],posted('stars'),$errors); ?>
                <?php textareaField('rating_comment','Nhận xét (không bắt buộc)',$errors,posted('rating_comment'),3); ?>
                <button class="btn btn-primary" type="submit"><?= uiIcon('star') ?> Gửi đánh giá</button>
              </form>
            <?php endif; ?>
          </section>
        <?php endif; ?>
      </aside>
      <?php endif; ?>
    </div>
    <?php
}
