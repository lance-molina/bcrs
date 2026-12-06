<?php
// includes/footer.php
// Bottom part of every page. Closes the tags opened in header.php.
?>
<?php if (!empty($auth_layout)): ?>
</div>
</main>
<script src="<?= e(BASE_URL) ?>/assets/js/password-toggle.js"></script>
<?php if ($auth_layout === 'register'): ?>
<script src="<?= e(BASE_URL) ?>/assets/js/password-checklist.js"></script>
<?php endif; ?>
<?php else: ?>
</main>
<script src="<?= e(BASE_URL) ?>/assets/js/confirm.js"></script>
<?php endif; ?>

<footer class="site-footer no-print">
    <div class="container footer-row">
        <div class="footer-logos">
            <!-- alt="" on the seal: the City of Imus logo and the text name the place -->
            <img class="footer-seal" src="<?= e(BASE_URL) ?>/assets/images/Flag_of_Imus_Cavite_Logo.png" alt="">
            <img class="footer-city" src="<?= e(BASE_URL) ?>/assets/images/City_of_Imus_Logo.png" alt="City of Imus logo">
        </div>
        <p>Barangay Bucandala IV, Imus City, Cavite</p>
    </div>
</footer>

</body>
</html>
