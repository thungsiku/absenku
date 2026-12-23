</main>

<nav class="tabbar" aria-label="Navigasi cepat">
    <?php foreach ($_tab as [$href, $ik, $teks]):
        $attr = $_tandai($href);
        $is_cur = $attr !== '';
    ?>
        <a href="<?= e($href) ?>"<?= $attr ?>>
            <?= ikon($ik, 'ikon', $is_cur) ?><span><?= e($teks) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

</div><!-- /.app -->

<div id="page-spinner" class="page-spinner" hidden aria-hidden="true">
  <div class="page-spinner-box">
    <img src="<?= url('dist/img/logo-absen-splash.png') ?>" alt="" width="220" height="220">
  </div>
</div>

<script src="<?= url('assets/js/absenku.js') ?>?v=<?= e($versi) ?>-n36" defer></script>
<script src="<?= url('assets/js/mobile-native.js') ?>?v=1.0.1" defer></script>
<script src="<?= url('assets/js/tipografi.js') ?>?v=1.0.0" defer></script>
<script src="<?= url('assets/js/subnav-scroll.js') ?>?v=1.0.5" defer></script>
<script src="<?= url('assets/js/notification-sound.js') ?>?v=1.0.0" defer></script>
<?php if (in_array(peran(), ['Admin', 'Staff'], true)): ?>
<script src="<?= url('assets/js/admin-activity-notif.js') ?>?v=1.0.1" defer></script>
<?php endif; ?>
</body>
</html>
