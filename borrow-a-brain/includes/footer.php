<?php
/**
 * Shared Footer, Toast Notification Region, and Main JS Bundle
 */

declare(strict_types=1);
?>
  </main>

  <footer class="site-footer">
    <div class="container footer-inner">
      <div class="footer-brand">
        <strong>Borrow a Brain &mdash; Ask a Senior!</strong>
        <p>Peer mentorship &amp; course Q&amp;A built for the Faculty of Computer Science &amp; Engineering, New Mansoura University.</p>
      </div>
      <div class="footer-links">
        <a href="<?= e(url('seniors.php')) ?>">Find a Senior</a>
        <a href="<?= e(url('questions.php')) ?>">Ask a Question</a>
        <a href="<?= e(url('leaderboard.php')) ?>">Top Helpers</a>
        <a href="<?= e(url('register.php')) ?>">Become a Mentor</a>
      </div>
    </div>
  </footer>

  <div id="toast-container" class="toast-container" aria-live="polite"></div>

  <script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
</body>
</html>
