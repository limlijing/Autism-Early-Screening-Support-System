<?php
/*
 * show_recommendation_notes.php  -  PARENT side (Business Rule 16)
 *
 * HOW TO USE:
 *      require_once '../ngo_analysed/parent_side/show_recommendation_notes.php';
 *      showRecommendationNotes($screeningId, $_SESSION['Pemail']);
 */
require_once __DIR__ . '/../includes/repo.php';

function showRecommendationNotes(int $screeningId, string $parentEmail): void
{
    $notes = repoNotesForParent($screeningId, $parentEmail);

    if (!$notes) {
        return;
    }

    echo '<div class="card p-3 mt-3"><h5>Recommendation from the NGO</h5>';
    foreach ($notes as $note) {
        echo '<div class="border rounded p-2 mb-2">'
           . '<div>' . nl2br(htmlspecialchars($note['NoteMessage'], ENT_QUOTES, 'UTF-8')) . '</div>'
           . '<small class="text-muted">' . htmlspecialchars($note['SentDateTime'], ENT_QUOTES, 'UTF-8') . '</small>'
           . '</div>';
    }
    echo '</div>';

    repoMarkNotesRead($screeningId, $parentEmail);
}