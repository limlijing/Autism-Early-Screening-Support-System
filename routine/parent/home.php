<?php
require_once __DIR__ . '/../includes/layout.php';
parent_head('Parent Home', 'home', [['Parent Home']]);
?>
<h1 class="pg">Home</h1>
<section class="banner">
  <div>
    <p class="eyebrow">Parent home</p>
    <h2>Hello, Mrs Lee! 👋</h2>
    <p>Let's help your child grow and thrive.</p>
  </div>
  <div class="banner-art">👧</div>
</section>
<div class="rowlinks">
  <span class="rowlink soon"><i>📝</i><span><strong>M-CHAT-R Screening</strong><small>Handled by the Screening module</small></span><em>›</em></span>
  <a class="rowlink" href="routine.php"><i>📅</i><span><strong>Daily Routine Management</strong><small>Manage your child's routine</small></span><em>›</em></a>
  <span class="rowlink soon"><i>👧</i><span><strong>Children Profile</strong><small>Handled by the User module</small></span><em>›</em></span>
</div>
<?php parent_foot(); ?>
