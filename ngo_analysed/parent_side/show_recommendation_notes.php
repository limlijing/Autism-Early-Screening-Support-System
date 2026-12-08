<?php
/*
 * show_recommendation_notes.php  -  PARENT side (Business Rule 16)
 *
 * Shows the recommendation notes written by the NGO at the END of the M-CHAT-R result.
 * When the parent sees a note, its DeliveryStatus changes from 'Sent' to 'Read'.
 *
 * HOW TO USE (in your M-CHAT-R result page, after the risk result is printed):
 *
 *      require_once '../ngo_analysed/parent_side/show_recommendation_notes.php';
 *      showRecommendationNotes($pdo, $screeningId, $_SESSION['Pemail']);
 *
 * $pdo         the database connection used by your result page
 * $screeningId the screening that is being shown
 * $parentEmail the email of the logged-in parent (so one parent cannot read another parent's notes)
 */
function showRecommendationNotes(PDO $pdo, int $screeningId, string $parentEmail): void
{
    $stmt = $pdo->prepare(
        'SELECT NoteID, NoteMessage, SentDateTime
           FROM Recommendation_Note
          WHERE NScreeningID = :sid AND NPemail = :parent
          ORDER BY SentDateTime DESC');
    $stmt->execute([':sid' => $screeningId, ':parent' => $parentEmail]);
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$notes) {
        return;                                    // no notes, show nothing
    }

    echo '<div class="card p-3 mt-3"><h5>Recommendation from the NGO</h5>';
    foreach ($notes as $note) {
        echo '<div class="border rounded p-2 mb-2">'
           . '<div>' . nl2br(htmlspecialchars($note['NoteMessage'], ENT_QUOTES, 'UTF-8')) . '</div>'
           . '<small class="text-muted">' . htmlspecialchars($note['SentDateTime'], ENT_QUOTES, 'UTF-8') . '</small>'
           . '</div>';
    }
    echo '</div>';

    // the parent has now seen the notes: mark them as Read
    $update = $pdo->prepare(
        "UPDATE Recommendation_Note SET DeliveryStatus = 'Read'
          WHERE NScreeningID = :sid AND NPemail = :parent AND DeliveryStatus = 'Sent'");
    $update->execute([':sid' => $screeningId, ':parent' => $parentEmail]);
}
