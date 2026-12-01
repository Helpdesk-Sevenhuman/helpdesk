</main>
<footer class="site-footer">
  <div class="shell">
    <span>Helpdesk · Trung tâm hỗ trợ</span>
  </div>
</footer>
<?php if ($glassUi): ?>
  </div>
</div>
<?php endif; ?>
<?php if (($actor['role'] ?? '') === 'customer'): ?>
<?php require __DIR__ . '/chat_view.php'; ?>
<script src="<?= h(assetUrl('chat.js')) ?>" defer></script>
<?php endif; ?>
<?php if ($page==='dashboard' && http_response_code()<400): ?><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.js" integrity="sha384-zYPBGXwO4633CABX/5Spf6emCKUJCfoOkhOMYyxMsatqQZPnDblmmOewfjsIVWCM" crossorigin="anonymous" defer></script><?php endif; ?>
<script src="<?= h(assetUrl('app.js')) ?>" defer></script>
</body>
</html>
