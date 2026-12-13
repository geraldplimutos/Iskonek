<footer class="site-footer">
    <div class="container">
        <div class="footer-content">
            <?php $brandClass = 'footer-brand'; require __DIR__ . '/../components/brand.php'; ?>
            <small>© <?= date('Y') ?> ISKONEK. PUP Sto. Tomas Campus lost and found.</small>
        </div>
    </div>
</footer>

<?php if (!currentUser()) require __DIR__ . '/../components/login-required-modal.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php foreach (array_merge(currentUser() ? [] : ['guard'], $pageScripts ?? []) as $script): ?>
    <script src="../assets/js/client/<?= e($script) ?>.js"></script>
<?php endforeach; ?>
</body>
</html>
