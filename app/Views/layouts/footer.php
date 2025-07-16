<script src="<?php echo $baseUrl; ?>/js/sidenav.js"></script>
<script src="<?php echo $baseUrl; ?>/js/account-switcher.js"></script>

<!-- Page Specific Scripts -->
<?php if (isset($pageScripts) && is_array($pageScripts)): ?>
  <?php foreach ($pageScripts as $script): ?>
    <script src="<?php echo $baseUrl . $script; ?>"></script>
  <?php endforeach; ?>
<?php endif; ?>
</body>

</html>