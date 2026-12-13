<?php /* Logo + wordmark. Save the PUP logo as assets/images/pup-logo.png; the image hides itself if the file is missing. */ ?>
<a class="navbar-brand d-flex align-items-center gap-2 <?= $brandClass ?? '' ?>" href="index.php" aria-label="ISKONEK home">
    <img src="../assets/images/pup-logo.png" alt="" class="brand-logo" onerror="this.remove()">
    <span class="brand-text"><span>ISKO</span>NEK</span>
</a>
