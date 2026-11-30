</main>
<footer class="site-footer"><div class="shell">Helpdesk · Trung tâm hỗ trợ</div></footer>
<?php if ($glassUi): ?>
  </div>
</div>
<?php endif; ?>
<?php if ($page==='dashboard' && http_response_code()<400): ?><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.js" defer></script><?php endif; ?>
<script src="<?= h(basePath()) ?>/assets/app.js" defer></script>
</body>
</html>
