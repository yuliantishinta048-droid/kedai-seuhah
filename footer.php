<?php
/**
 * Shared Customer Footer template for Kedai Seuhah
 */
$restaurant_name = get_setting('restaurant_name') ?: 'Kedai Seuhah';
$restaurant_address = get_setting('restaurant_address') ?: 'Jl. Pedas Gila No. 66, Bandung';
?>
    </main>

    <footer>
        <div class="footer-content">
            <span class="footer-logo"><?= htmlspecialchars($restaurant_name) ?></span>
            <p><?= htmlspecialchars($restaurant_address) ?></p>
            <p class="mt-1" style="font-size: 0.75rem; opacity: 0.6;">&copy; <?= date('Y') ?> <?= htmlspecialchars($restaurant_name) ?>. All Rights Reserved. Powered by QR Code Ordering.</p>
        </div>
    </footer>

    <!-- Main JavaScript Core -->
    <script src="assets/js/main.js"></script>
</body>
</html>
