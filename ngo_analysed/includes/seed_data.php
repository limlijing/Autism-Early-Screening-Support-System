<?php
/*
 * seed_data.php  -  the SAMPLE DATA used in demo mode (no database).
 *
 * seedData() returns one big array. The first time a page opens, it is saved into
 * data/store.json. After that the pages read and change store.json, so the notes and
 * reports you create stay there. To start again, use "Reset demo data" in the left menu.
 *
 * You can change the names and numbers below to make your own demo data.
 */
function seedData(): array
{
    // The 20 official M-CHAT-R questions
    $texts = [
        "If you point at something across the room, does your child look at it? (FOR EXAMPLE, if you point at a toy or an animal, does your child look at the toy or animal?)",
        "Have you ever wondered if your child might be deaf?",
        "Does your child play pretend or make-believe? (FOR EXAMPLE, pretend to drink from an empty cup, pretend to talk on a phone, or pretend to feed a doll or stuffed animal?)",
        "Does your child like climbing on things? (FOR EXAMPLE, furniture, playground equipment, or stairs)",
        "Does your child make unusual finger movements near his or her eyes? (FOR EXAMPLE, does your child wiggle his or her fingers close to his or her eyes?)",
        "Does your child point with one finger to ask for something or to get help? (FOR EXAMPLE, pointing to a snack or toy that is out of reach?)",
        "Does your child point with one finger to show you something interesting? (FOR EXAMPLE, pointing to an airplane in the sky or a big truck in the road)",
        "Is your child interested in other children? (FOR EXAMPLE, does your child watch other children, smile at them, or go to them?)",
        "Does your child show you things by bringing them to you or holding them up for you to see\u{2014}not to get help, but just to share? (FOR EXAMPLE, showing you a flower, a stuffed animal, or a toy truck)",
        "Does your child respond when you call his or her name? (FOR EXAMPLE, does he or she look up, talk or babble, or stop what he or she is doing when you call his or her name?)",
        "When you smile at your child, does he or she smile back at you?",
        "Does your child get upset by everyday noises? (FOR EXAMPLE, does your child scream or cry to noise such as a vacuum cleaner or loud music?)",
        "Does your child walk?",
        "Does your child look you in the eye when you are talking to him or her, playing with him or her, or dressing him or her?",
        "Does your child try to copy what you do? (FOR EXAMPLE, wave bye-bye, clap, or make a funny noise when you do?)",
        "If you turn your head to look at something, does your child look around to see what you are looking at?",
        "Does your child try to get you to watch him or her? (FOR EXAMPLE, does your child look at you for praise, or say \"look\" or \"watch me\"?)",
        "Does your child understand when you tell him or her to do something? (FOR EXAMPLE, if you don't point, can your child understand \"put the book on the chair\" or \"bring me the blanket\"?)",
        "If something new happens, does your child look at your face to see how you feel about it? (FOR EXAMPLE, if he or she hears a strange or funny noise, or sees a new toy, will he or she look at your face?)",
        "Does your child like movement activities? (FOR EXAMPLE, being swung or bounced on your knee?)",
    ];
    $questions = [];
    foreach ($texts as $i => $text) {
        $questions[] = ['QuestionID' => $i + 1, 'SQquestionNumber' => $i + 1, 'SQquestionText' => $text,
                        'SQactiveStatus' => 'Active', 'SQAusername' => 'admin1'];
    }

    $parents = [
        ['Pemail' => 'lee@example.com',    'Pname' => 'Mrs Lee',   'Pemailverified' => 1],
        ['Pemail' => 'tan@example.com',    'Pname' => 'Mr Tan',    'Pemailverified' => 1],
        ['Pemail' => 'aminah@example.com', 'Pname' => 'Pn Aminah', 'Pemailverified' => 1],
    ];
    $children = [
        ['ChildID' => 1, 'Cname' => 'Lily',  'Cdateofbirth' => '2024-03-10', 'Cgender' => 'Female', 'CMykad' => '240310101234', 'CPemail' => 'lee@example.com'],
        ['ChildID' => 2, 'Cname' => 'Aiden', 'Cdateofbirth' => '2022-08-21', 'Cgender' => 'Male',   'CMykad' => '220821105678', 'CPemail' => 'lee@example.com'],
        ['ChildID' => 3, 'Cname' => 'Wei',   'Cdateofbirth' => '2024-01-05', 'Cgender' => 'Male',   'CMykad' => '240105100911', 'CPemail' => 'tan@example.com'],
        ['ChildID' => 4, 'Cname' => 'Hafiz', 'Cdateofbirth' => '2023-11-17', 'Cgender' => 'Male',   'CMykad' => '231117104321', 'CPemail' => 'aminah@example.com'],
        ['ChildID' => 5, 'Cname' => 'Nurul', 'Cdateofbirth' => '2024-06-30', 'Cgender' => 'Female', 'CMykad' => '240630106655', 'CPemail' => 'aminah@example.com'],
    ];

    // screenings: id, child, date, total score (the risk level is worked out from the score)
    $rawScreenings = [
        [1, 1, '2026-01-12', 1],  [2, 2, '2026-02-03', 4],  [3, 3, '2026-02-20', 9],  [4, 4, '2026-03-15', 2],
        [5, 5, '2026-04-02', 6],  [6, 1, '2026-05-09', 3],  [7, 3, '2026-06-18', 11], [8, 4, '2026-07-07', 8],
        [9, 2, '2026-08-11', 0],  [10, 5, '2026-09-05', 5], [11, 1, '2026-10-14', 2], [12, 4, '2026-11-02', 10],
    ];
    $screenings = [];
    $answers    = [];
    foreach ($rawScreenings as [$id, $childId, $date, $score]) {
        // Low 0-2, Moderate 3-7, High 8-20
        $risk = $score <= 2 ? 'Low' : ($score <= 7 ? 'Moderate' : 'High');
        $screenings[] = ['ScreeningID' => $id, 'SChildID' => $childId, 'SscreeningDate' => $date,
                         'SRscore' => $score, 'SRriskLevel' => $risk];
        // M-CHAT-R rule: the at-risk answer is NO, except questions 2, 5 and 12 where YES is at risk.
        // The first <score> questions get the at-risk answer, the others the safe answer.
        foreach ($questions as $q) {
            $number    = $q['SQquestionNumber'];
            $yesIsRisk = in_array($number, [2, 5, 12], true);
            $atRisk    = $number <= $score;
            $yes       = ($atRisk === $yesIsRisk);
            $answers[] = ['SAScreeningID' => $id, 'SAQuestionID' => $q['QuestionID'], 'SAanswerValue' => $yes ? 'Yes' : 'No'];
        }
    }

    // Daily routine progress (in the real project this comes from the Daily Routine module)
    $activity = [];
    $rawActivity = [
        ['Completed', '2026-11-20 07:30:00', 1], ['Completed', '2026-11-20 08:00:00', 1],
        ['In Progress', '2026-11-20 09:00:00', 1], ['Skipped', '2026-11-20 10:00:00', 1],
        ['Completed', '2026-11-21 07:30:00', 2], ['Completed', '2026-11-21 08:00:00', 2],
        ['Completed', '2026-11-21 09:00:00', 2], ['Skipped', '2026-11-21 07:30:00', 3],
        ['In Progress', '2026-11-21 08:00:00', 3], ['Completed', '2026-11-22 07:30:00', 4],
        ['Completed', '2026-11-22 08:00:00', 4], ['Skipped', '2026-11-22 09:00:00', 4],
    ];
    foreach ($rawActivity as [$status, $time, $childId]) {
        $activity[] = ['ActivityStatus' => $status, 'UpdateDateTime' => $time, 'PChildID' => $childId];
    }

    $notes = [
        ['NoteID' => 1, 'NAusername' => 'admin1', 'NPemail' => 'tan@example.com', 'NScreeningID' => 7,
         'NoteMessage' => 'Please book a follow-up appointment with your child development specialist.',
         'SentDateTime' => '2026-06-20 10:00:00', 'DeliveryStatus' => 'Read'],
        ['NoteID' => 2, 'NAusername' => 'admin1', 'NPemail' => 'aminah@example.com', 'NScreeningID' => 12,
         'NoteMessage' => 'Please complete the M-CHAT-R follow-up questions and contact the clinic.',
         'SentDateTime' => '2026-11-03 09:30:00', 'DeliveryStatus' => 'Sent'],
    ];

    return [
        'parents' => $parents, 'children' => $children, 'questions' => $questions,
        'screenings' => $screenings, 'answers' => $answers, 'activity' => $activity,
        'notes' => $notes, 'reports' => [],
        'next' => ['NoteID' => 3, 'ReportID' => 1],     // the next free ID numbers
    ];
}
