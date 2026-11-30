</main>
<footer class="site-footer">
  <div class="shell">
    <span>Helpdesk · Trung tâm hỗ trợ</span>
    <?php if ($splitAuth): ?>
      <a href="https://unsplash.com/photos/antelope-canyon-arizona-skEJRVJT7Dk">Ảnh Antelope Canyon của Meriç Dağlı</a>
    <?php endif; ?>
  </div>
</footer>
<?php if ($glassUi): ?>
  </div>
</div>
<?php endif; ?>
<?php if ($page==='dashboard' && http_response_code()<400): ?><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.js" defer></script><?php endif; ?>
<script src="<?= h(basePath()) ?>/assets/app.js" defer></script>
</body>
</html>
