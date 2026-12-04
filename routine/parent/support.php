<?php
include '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $subject = post('subject');
    $message = post('message');
    if ($subject == '' || $message == '') {
        set_message('Please write a subject and a message.', 'err');
    } else {
        add_notification('Support request sent: "' . $subject . '". We will reply by email.', '💌', 'support.php');
        set_message('Message sent. Our team will reply by email.');
    }
    redirect('support.php');
}

// questions and answers for the help page
$faq = array(
    array('How do I add activities to my child\'s routine?', 'Go to Daily Routine, then Customize Routine. Press "+ Add Activity", fill in the name, time and duration, and save. Drag activities to change their order, then press Save.'),
    array('What can my child do in Child Mode?', 'Child Mode shows what is happening now and next, a visual countdown, and big buttons for "I need a break" and "I need help". Finishing an activity earns a star.'),
    array('What happens when my child asks to change an activity?', 'You get a request under Change Requests. Press Approve to swap in the new activity, or Not Now to keep the routine as it is.'),
    array('What do the stars do?', 'Each finished activity earns one star. Your child can spend stars in the Rewards shop.'),
    array('Is the M-CHAT-R screening a diagnosis?', 'No. It is a screening tool only. If the result is Moderate or High, please talk to a doctor or developmental specialist.'),
    array('How do I switch between my children?', 'Use the Active child menu at the top of the left side menu, or open My Children and press Set active.')
);

$page_title = 'Support';
$active = 'home';
$crumb = '<a href="home.php">Parent Home</a> / Support';
include '../includes/parent_header.php';
?>
<h1 class="pg">Support</h1>

<div class="grid-2 wide-left">
  <section class="panel">
    <h3>Frequently asked questions</h3>
    <?php foreach ($faq as $item) { ?>
      <details class="faq">
        <summary><?= h($item[0]) ?></summary>
        <p><?= h($item[1]) ?></p>
      </details>
    <?php } ?>
  </section>

  <section class="panel">
    <h3>Contact us</h3>
    <form method="post">
      <label class="field">Subject <input type="text" name="subject" maxlength="100"></label>
      <label class="field">Message <textarea name="message" rows="5" maxlength="1000"></textarea></label>
      <button class="btn">Send message</button>
    </form>
    <p><small>Email: support@earlysupport.example</small></p>
  </section>
</div>
<?php include '../includes/parent_footer.php'; ?>
