<?php
require __DIR__ . '/includes/init.php';
$pageTitle = 'What is ISKONEK? | ISKONEK';
$activePage = 'about';

$faqs = [
    ['What is ISKONEK?', 'ISKONEK is the lost and found platform of PUP Sto. Tomas Campus. Students post reports of items they lost or found, so belongings can find their way back to their owners.'],
    ['Who can use it?', 'Anyone can browse the reports. To post a report, create an account with your student number, then verify your email with the code we send you.'],
    ['I lost something. What do I do?', 'Log in, choose Report an Item, and select Lost. Describe the item and where you last saw it. A photo is optional but helps. Check Browse Reports too, in case someone already found it.'],
    ['I found something. What do I do?', 'Report it as Found with a photo of the item. You can keep it with you until you can bring it to the FaMO office. FaMO is notified as soon as you post.'],
    ['Who can see my details?', 'Your student number is private and never shown. Your name, program and section appear on your reports. Your email and mobile number are shown only if you choose to share them on a report.'],
    ['How long do solved reports stay visible?', 'Once an item is marked found or claimed, its report stays in Browse for ' . RESOLVED_VISIBLE_HOURS . ' hours and is then hidden. Reports are never deleted. If you marked one by mistake, you can undo it while it is still visible.'],
    ['I forgot my password.', 'On the Log In page, click Forgot password?, enter your email, and use the code we send you to set a new password.'],
];
require __DIR__ . '/includes/header.php';
?>
<main class="how-section">
    <div class="container">
        <div class="section-heading text-center">
            <span class="section-kicker">ABOUT</span>
            <h1 class="section-title">What is ISKONEK?</h1>
            <p class="section-subtitle">Answers to the most common questions about reporting and recovering items on campus.</p>
        </div>
        <div class="accordion faq mx-auto" id="faq">
            <?php foreach ($faqs as $i => [$question, $answer]): ?>
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button <?= $i ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?= $i ?>"><?= e($question) ?></button>
                    </h2>
                    <div id="faq<?= $i ?>" class="accordion-collapse collapse <?= $i ? '' : 'show' ?>" data-bs-parent="#faq">
                        <div class="accordion-body"><?= e($answer) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
