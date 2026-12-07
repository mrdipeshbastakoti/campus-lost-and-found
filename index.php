<?php
$pageTitle = 'Home | Campus Lost & Found';
require __DIR__ . '/includes/header.php';
?>
<section class="home-intro">
    <h1>Lost something on campus?</h1>
    <p>Search the reports to see if someone has found it, or post an item of your own.</p>
    <div class="home-actions">
        <a class="button" href="search.php">Browse reports</a>
        <a href="report.php">Report an item</a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
