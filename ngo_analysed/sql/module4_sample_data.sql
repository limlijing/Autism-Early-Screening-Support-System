-- ============================================================================
-- module4_sample_data.sql  -  example data so the dashboard has something to show
-- Run it ONCE, after module4_setup.sql.  Delete it when your team has real data.
-- The 20 questions are the official M-CHAT-R items.
-- ============================================================================
USE aess;

INSERT INTO NGO_Administrator (Ausername) VALUES ('admin1');

INSERT INTO Parent (Pemail, Pname, Pemailverified) VALUES
('lee@example.com',   'Mrs Lee',    1),
('tan@example.com',   'Mr Tan',     1),
('aminah@example.com','Pn Aminah',  1);

INSERT INTO Child (ChildID, Cname, Cdateofbirth, Cgender, CMykad, CPemail) VALUES
(1, 'Lily',  '2024-03-10', 'Female', '240310101234', 'lee@example.com'),
(2, 'Aiden', '2022-08-21', 'Male',   '220821105678', 'lee@example.com'),
(3, 'Wei',   '2024-01-05', 'Male',   '240105100911', 'tan@example.com'),
(4, 'Hafiz', '2023-11-17', 'Male',   '231117104321', 'aminah@example.com'),
(5, 'Nurul', '2024-06-30', 'Female', '240630106655', 'aminah@example.com');

-- The 20 official M-CHAT-R questions (all Active, because the score uses all 20)
INSERT INTO Screening_Question (QuestionID, SQquestionNumber, SQquestionText, SQactiveStatus, SQAusername) VALUES
(1, 1, 'If you point at something across the room, does your child look at it? (FOR EXAMPLE, if you point at a toy or an animal, does your child look at the toy or animal?)', 'Active', 'admin1'),
(2, 2, 'Have you ever wondered if your child might be deaf?', 'Active', 'admin1'),
(3, 3, 'Does your child play pretend or make-believe? (FOR EXAMPLE, pretend to drink from an empty cup, pretend to talk on a phone, or pretend to feed a doll or stuffed animal?)', 'Active', 'admin1'),
(4, 4, 'Does your child like climbing on things? (FOR EXAMPLE, furniture, playground equipment, or stairs)', 'Active', 'admin1'),
(5, 5, 'Does your child make unusual finger movements near his or her eyes? (FOR EXAMPLE, does your child wiggle his or her fingers close to his or her eyes?)', 'Active', 'admin1'),
(6, 6, 'Does your child point with one finger to ask for something or to get help? (FOR EXAMPLE, pointing to a snack or toy that is out of reach?)', 'Active', 'admin1'),
(7, 7, 'Does your child point with one finger to show you something interesting? (FOR EXAMPLE, pointing to an airplane in the sky or a big truck in the road)', 'Active', 'admin1'),
(8, 8, 'Is your child interested in other children? (FOR EXAMPLE, does your child watch other children, smile at them, or go to them?)', 'Active', 'admin1'),
(9, 9, 'Does your child show you things by bringing them to you or holding them up for you to see—not to get help, but just to share? (FOR EXAMPLE, showing you a flower, a stuffed animal, or a toy truck)', 'Active', 'admin1'),
(10, 10, 'Does your child respond when you call his or her name? (FOR EXAMPLE, does he or she look up, talk or babble, or stop what he or she is doing when you call his or her name?)', 'Active', 'admin1'),
(11, 11, 'When you smile at your child, does he or she smile back at you?', 'Active', 'admin1'),
(12, 12, 'Does your child get upset by everyday noises? (FOR EXAMPLE, does your child scream or cry to noise such as a vacuum cleaner or loud music?)', 'Active', 'admin1'),
(13, 13, 'Does your child walk?', 'Active', 'admin1'),
(14, 14, 'Does your child look you in the eye when you are talking to him or her, playing with him or her, or dressing him or her?', 'Active', 'admin1'),
(15, 15, 'Does your child try to copy what you do? (FOR EXAMPLE, wave bye-bye, clap, or make a funny noise when you do?)', 'Active', 'admin1'),
(16, 16, 'If you turn your head to look at something, does your child look around to see what you are looking at?', 'Active', 'admin1'),
(17, 17, 'Does your child try to get you to watch him or her? (FOR EXAMPLE, does your child look at you for praise, or say "look" or "watch me"?)', 'Active', 'admin1'),
(18, 18, 'Does your child understand when you tell him or her to do something? (FOR EXAMPLE, if you don''t point, can your child understand "put the book on the chair" or "bring me the blanket"?)', 'Active', 'admin1'),
(19, 19, 'If something new happens, does your child look at your face to see how you feel about it? (FOR EXAMPLE, if he or she hears a strange or funny noise, or sees a new toy, will he or she look at your face?)', 'Active', 'admin1'),
(20, 20, 'Does your child like movement activities? (FOR EXAMPLE, being swung or bounced on your knee?)', 'Active', 'admin1');

-- screenings: (ID, child, date)
INSERT INTO Screening (ScreeningID, SChildID, SscreeningDate) VALUES
(1, 1, '2026-01-12'), (2, 2, '2026-02-03'), (3, 3, '2026-02-20'), (4, 4, '2026-03-15'),
(5, 5, '2026-04-02'), (6, 1, '2026-05-09'), (7, 3, '2026-06-18'), (8, 4, '2026-07-07'),
(9, 2, '2026-08-11'), (10, 5, '2026-09-05'), (11, 1, '2026-10-14'), (12, 4, '2026-11-02');

-- results: score decides the risk level (Low 0-2, Moderate 3-7, High 8-20)
INSERT INTO Screening_Result (SRScreeningID, SRscore, SRriskLevel) VALUES
(1, 1, 'Low'), (2, 4, 'Moderate'), (3, 9, 'High'), (4, 2, 'Low'),
(5, 6, 'Moderate'), (6, 3, 'Moderate'), (7, 11, 'High'), (8, 8, 'High'),
(9, 0, 'Low'), (10, 5, 'Moderate'), (11, 2, 'Low'), (12, 10, 'High');

-- answers (sample only). M-CHAT-R scoring rule: an answer is "at risk" when it is
--   NO  for every question EXCEPT questions 2, 5 and 12, where YES is the at-risk answer.
-- For the sample, the first <score> questions get the at-risk answer, the rest get the safe answer,
-- so the number of at-risk answers always equals the stored score.
INSERT INTO Screening_Answer (SAScreeningID, SAQuestionID, SAanswerValue)
SELECT s.ScreeningID, q.QuestionID,
       CASE WHEN (q.SQquestionNumber <= r.SRscore) = (q.SQquestionNumber IN (2, 5, 12))
            THEN 'Yes' ELSE 'No' END
FROM Screening s
JOIN Screening_Result r ON r.SRScreeningID = s.ScreeningID
CROSS JOIN Screening_Question q;

-- daily routine progress (used only for the activity statistics)
INSERT INTO Activity_Progress (PActivityID, PChildID, ActivityStatus, UpdateDateTime) VALUES
(1, 1, 'Completed',   '2026-11-20 07:30:00'), (2, 1, 'Completed',   '2026-11-20 08:00:00'),
(3, 1, 'In Progress', '2026-11-20 09:00:00'), (4, 1, 'Skipped',     '2026-11-20 10:00:00'),
(1, 2, 'Completed',   '2026-11-21 07:30:00'), (2, 2, 'Completed',   '2026-11-21 08:00:00'),
(3, 2, 'Completed',   '2026-11-21 09:00:00'), (1, 3, 'Skipped',     '2026-11-21 07:30:00'),
(2, 3, 'In Progress', '2026-11-21 08:00:00'), (1, 4, 'Completed',   '2026-11-22 07:30:00'),
(2, 4, 'Completed',   '2026-11-22 08:00:00'), (3, 4, 'Skipped',     '2026-11-22 09:00:00');

-- two example notes
INSERT INTO Recommendation_Note (NAusername, NPemail, NScreeningID, NoteMessage, SentDateTime, DeliveryStatus) VALUES
('admin1', 'tan@example.com',    7,  'Please book a follow-up appointment with your child development specialist.', '2026-06-20 10:00:00', 'Read'),
('admin1', 'aminah@example.com', 12, 'Please complete the M-CHAT-R follow-up questions and contact the clinic.',      '2026-11-03 09:30:00', 'Sent');
