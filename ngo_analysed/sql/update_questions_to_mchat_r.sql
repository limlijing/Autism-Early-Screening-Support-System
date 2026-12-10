-- ============================================================================
-- update_questions_to_mchat_r.sql
-- Use this when your database ALREADY has questions (for example the first sample data)
-- and you want the 20 official M-CHAT-R questions instead.
--
-- It does NOT delete anything: questions with the same number are updated, missing ones are added.
-- Change 'admin1' below if your administrator has another username.
-- ============================================================================
USE aess;

-- STEP 1 (always): put the official wording in questions 1 to 20 and make them Active
INSERT INTO Screening_Question (SQquestionNumber, SQquestionText, SQactiveStatus, SQAusername) VALUES
(1, 'If you point at something across the room, does your child look at it? (FOR EXAMPLE, if you point at a toy or an animal, does your child look at the toy or animal?)', 'Active', 'admin1'),
(2, 'Have you ever wondered if your child might be deaf?', 'Active', 'admin1'),
(3, 'Does your child play pretend or make-believe? (FOR EXAMPLE, pretend to drink from an empty cup, pretend to talk on a phone, or pretend to feed a doll or stuffed animal?)', 'Active', 'admin1'),
(4, 'Does your child like climbing on things? (FOR EXAMPLE, furniture, playground equipment, or stairs)', 'Active', 'admin1'),
(5, 'Does your child make unusual finger movements near his or her eyes? (FOR EXAMPLE, does your child wiggle his or her fingers close to his or her eyes?)', 'Active', 'admin1'),
(6, 'Does your child point with one finger to ask for something or to get help? (FOR EXAMPLE, pointing to a snack or toy that is out of reach?)', 'Active', 'admin1'),
(7, 'Does your child point with one finger to show you something interesting? (FOR EXAMPLE, pointing to an airplane in the sky or a big truck in the road)', 'Active', 'admin1'),
(8, 'Is your child interested in other children? (FOR EXAMPLE, does your child watch other children, smile at them, or go to them?)', 'Active', 'admin1'),
(9, 'Does your child show you things by bringing them to you or holding them up for you to see—not to get help, but just to share? (FOR EXAMPLE, showing you a flower, a stuffed animal, or a toy truck)', 'Active', 'admin1'),
(10, 'Does your child respond when you call his or her name? (FOR EXAMPLE, does he or she look up, talk or babble, or stop what he or she is doing when you call his or her name?)', 'Active', 'admin1'),
(11, 'When you smile at your child, does he or she smile back at you?', 'Active', 'admin1'),
(12, 'Does your child get upset by everyday noises? (FOR EXAMPLE, does your child scream or cry to noise such as a vacuum cleaner or loud music?)', 'Active', 'admin1'),
(13, 'Does your child walk?', 'Active', 'admin1'),
(14, 'Does your child look you in the eye when you are talking to him or her, playing with him or her, or dressing him or her?', 'Active', 'admin1'),
(15, 'Does your child try to copy what you do? (FOR EXAMPLE, wave bye-bye, clap, or make a funny noise when you do?)', 'Active', 'admin1'),
(16, 'If you turn your head to look at something, does your child look around to see what you are looking at?', 'Active', 'admin1'),
(17, 'Does your child try to get you to watch him or her? (FOR EXAMPLE, does your child look at you for praise, or say "look" or "watch me"?)', 'Active', 'admin1'),
(18, 'Does your child understand when you tell him or her to do something? (FOR EXAMPLE, if you don''t point, can your child understand "put the book on the chair" or "bring me the blanket"?)', 'Active', 'admin1'),
(19, 'If something new happens, does your child look at your face to see how you feel about it? (FOR EXAMPLE, if he or she hears a strange or funny noise, or sees a new toy, will he or she look at your face?)', 'Active', 'admin1'),
(20, 'Does your child like movement activities? (FOR EXAMPLE, being swung or bounced on your knee?)', 'Active', 'admin1')
ON DUPLICATE KEY UPDATE
    SQquestionText = VALUES(SQquestionText),
    SQactiveStatus = 'Active',
    SQAusername    = VALUES(SQAusername);

-- STEP 2 (ONLY if your screenings are the SAMPLE data from module4_sample_data.sql):
-- the old sample answers do not follow the M-CHAT-R rule, so build them again.
-- Remove the two comment marks (the lines starting with "-- ") to run it.
-- Do NOT run it on real screening data: it would replace the parents' real answers!
--
-- DELETE FROM Screening_Answer;
-- INSERT INTO Screening_Answer (SAScreeningID, SAQuestionID, SAanswerValue)
-- SELECT s.ScreeningID, q.QuestionID,
--        CASE WHEN (q.SQquestionNumber <= r.SRscore) = (q.SQquestionNumber IN (2, 5, 12))
--             THEN 'Yes' ELSE 'No' END
-- FROM Screening s
-- JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
-- CROSS JOIN Screening_Question q;
