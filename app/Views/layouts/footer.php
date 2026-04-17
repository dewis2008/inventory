<script src="<?php echo $baseUrl; ?>/js/sidenav.js"></script>
<?php if (!empty($showSyncWidget)): ?>
  <script src="<?php echo $baseUrl; ?>/js/sync-status-widget.js"></script>
<?php endif; ?>

<!-- Page Specific Scripts -->
<?php if (isset($pageScripts) && is_array($pageScripts)): ?>
  <?php foreach ($pageScripts as $script): ?>
    <script src="<?php echo $baseUrl . $script; ?>"></script>
  <?php endforeach; ?>
<?php endif; ?>
</body>

</html>
