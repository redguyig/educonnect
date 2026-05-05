  </main><!-- .ec-content -->
</div><!-- .ec-main -->

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- EduConnect JS -->
<script>
  window.EC = {
    baseUrl:   '<?= defined("BASE_URL") ? BASE_URL : "http://localhost/educonnect" ?>',
    userId:    <?= (int)($userId ?? 0) ?>,
    role:      '<?= $role ?>',
    pollMs:    <?= defined("NOTIF_POLL_MS") ? NOTIF_POLL_MS : 30000 ?>
  };
</script>
<script src="<?= $assetBase ?>js/main.js" defer></script>
</body>
</html>
