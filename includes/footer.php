        </main>
        <footer class="app-footer"><span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</span><span><i class="bi bi-shield-check me-1"></i>Secure &amp; reliable</span></footer>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
