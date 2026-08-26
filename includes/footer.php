</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  window.APP_BASE = <?= json_encode(BASE_PATH) ?>;
  window.CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;
</script>
<script src="<?= e(BASE_PATH) ?>/assets/js/common.js"></script>
<?php if (!empty($extraScripts)): ?>
    <?php foreach ((array)$extraScripts as $src): ?>
        <script src="<?= e($src) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
