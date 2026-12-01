<?php
declare(strict_types=1);

function dashboardView(array $actor): void
{
    ['range'=>$range,'stats'=>$stats,'statuses'=>$statuses,'categories'=>$categories,'recent'=>$recent]=dashboard($actor);
    $tiles=['opened'=>'Yêu cầu đang mở','fresh'=>'Yêu cầu mới','overdue'=>'Quá hạn SLA','today'=>'Giải quyết hôm nay','satisfaction'=>'Điểm hài lòng'];
    ?>
    <div class="dashboard-heading">
      <?php heading('Tổng quan hỗ trợ',$actor['role']==='agent' ? 'Các yêu cầu được giao cho bạn.' : 'Theo dõi khối lượng yêu cầu và chất lượng hỗ trợ.'); ?>
      <nav class="tabs glass-period" aria-label="Khoảng thời gian">
        <?php foreach ([7,30] as $days): ?><a href="<?= h(url('dashboard',['days'=>$days])) ?>"<?= $days===$range ? ' aria-current="page"' : '' ?>><?= h($days) ?> ngày</a><?php endforeach; ?>
      </nav>
    </div>
    <div class="stats-grid glass-metrics">
      <?php foreach ($tiles as $key=>$label):
        $target=$key==='overdue' ? url($actor['role']==='agent' ? 'queue' : 'all',['sla'=>'overdue','from'=>date('Y-m-d',strtotime('-'.($range-1).' days'))]) : '';
        $value=$stats[$key]===null ? '—' : ($key==='satisfaction' ? number_format((float)$stats[$key],2,',','.').' / 5' : (string)$stats[$key]); ?>
        <section class="panel stat glass-metric metric-<?= h($key) ?>">
          <h2><?= h($label) ?></h2>
          <?php if ($target): ?><a class="metric-link" aria-label="<?= h($label . ': ' . $value . '. Xem danh sách') ?>" href="<?= h($target) ?>"><?= h($value) ?><span class="glass-arrow" aria-hidden="true"></span></a><?php else: ?><strong><?= h($value) ?></strong><?php endif; ?>
        </section>
      <?php endforeach; ?>
    </div>
    <div class="settings-grid charts">
      <?php
      $statusData=[];
      foreach (STATUSES as $key=>$label) {
          $statusData[$label]=(int)($statuses[$key]??0);
      }
      chartPanel('Yêu cầu theo trạng thái','bar',$statusData);
      chartPanel('Yêu cầu theo danh mục','doughnut',$categories);
      ?>
    </div>
    <section class="panel glass-recent" aria-labelledby="recent-title">
      <div class="glass-section-heading">
        <h2 id="recent-title">Yêu cầu cập nhật gần đây</h2>
        <a href="<?= h(url($actor['role']==='agent' ? 'queue' : 'all')) ?>">Xem danh sách <span class="glass-arrow" aria-hidden="true"></span></a>
      </div>
      <?php if ($recent): ?>
        <div class="table-wrap" role="region" aria-label="Yêu cầu cập nhật gần đây" tabindex="0"><table class="data-table">
          <thead><tr><th scope="col">Mã yêu cầu</th><th scope="col">Tiêu đề</th><th scope="col">Trạng thái</th><th scope="col">Cập nhật</th></tr></thead>
          <tbody><?php foreach ($recent as $record): ?><tr>
            <td><a class="ticket-code" href="<?= h(url('ticket',['id'=>$record['id']])) ?>"><?= h($record['code']) ?></a></td>
            <td class="ticket-title"><a href="<?= h(url('ticket',['id'=>$record['id']])) ?>"><?= h($record['title']) ?></a></td>
            <td><?= statusBadge($record['status']) ?></td>
            <td class="muted nowrap"><?= h(formatDate($record['updated_at'])) ?></td>
          </tr><?php endforeach; ?></tbody>
        </table></div>
      <?php else: ?><p class="muted">Chưa có yêu cầu trong khoảng thời gian này.</p><?php endif; ?>
    </section>
    <?php
}

function chartPanel(string $label, string $kind, array $data): void
{
    ?>
    <section class="panel chart-panel chart-<?= h($kind) ?>"><h2><?= h($label) ?></h2>
      <?php if (array_sum($data)>0): ?>
        <div class="chart-area"><canvas role="img" aria-label="<?= h($label) ?>" data-chart="<?= h($kind) ?>" data-values="<?= h(json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)) ?>"></canvas></div>
        <ul class="chart-values"><?php foreach ($data as $key=>$value): ?><li><span aria-hidden="true"></span><?= h($key) ?> <strong><?= h($value) ?></strong></li><?php endforeach; ?></ul>
      <?php else: ?><p class="muted">Chưa có dữ liệu trong khoảng thời gian này.</p><?php endif; ?>
    </section>
    <?php
}

function reportView(): void
{
    heading('Hiệu suất nhân viên','Theo dõi khối lượng, thời gian giải quyết, SLA và điểm hài lòng.',url('csv'),'Xuất CSV','download');
    ?>
    <section class="panel"><div class="table-wrap" role="region" aria-label="Bảng hiệu suất nhân viên" tabindex="0"><table class="data-table">
      <thead><tr><th>Nhân viên</th><th>Được giao</th><th>Đã giải quyết</th><th>Giờ xử lý trung bình</th><th>Đạt SLA</th><th>Điểm hài lòng</th></tr></thead>
      <tbody><?php foreach (report() as $row): ?><tr>
        <td><?= h($row['full_name']) ?></td><td><?= h($row['assigned']) ?></td><td><?= h($row['resolved']) ?></td>
        <td><?= h($row['hours']??'—') ?></td><td><?= h($row['sla']===null ? '—' : $row['sla'].'%') ?></td><td><?= h($row['satisfaction']??'—') ?></td>
      </tr><?php endforeach; ?></tbody>
    </table></div></section>
    <?php
}
