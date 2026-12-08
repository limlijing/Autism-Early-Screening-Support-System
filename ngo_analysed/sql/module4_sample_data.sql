-- ============================================================================
-- module4_sample_data.sql  -  example data so the dashboard has something to show
-- Run it ONCE, after module4_setup.sql.  Delete it when your team has real data.
-- Question wording is only a short sample: replace it with the real M-CHAT-R text
-- from the Screening Questions page.
-- ============================================================================
USE aess;

INSERT INTO NGO_Administrator (Ausername) VALUES ('admin1');

INSERT INTO Parent (Pemail, Pname, Pemailverified) VALUES
('lee@example.com',   'Mrs Lee',    1),
('tan@example.com',   'Mr Tan',     1),
('aminah@example.com','Pn Aminah',  1);

INSERT INTO Child (ChildID, Cname, Cdateofbirth, Cgender, CPemail) VALUES
(1, 'Lily',  '2024-03-10', 'Female', 'lee@example.com'),
(2, 'Aiden', '2022-08-21', 'Male',   'lee@example.com'),
(3, 'Wei',   '2024-01-05', 'Male',   'tan@example.com'),
(4, 'Hafiz', '2023-11-17', 'Male',   'aminah@example.com'),
(5, 'Nurul', '2024-06-30', 'Female', 'aminah@example.com');

INSERT INTO Screening_Question (QuestionID, SQquestionNumber, SQquestionText, SQactiveStatus, SQAusername) VALUES
(1,  1,  'Does your child look at you when you call his/her name?',                       'Active', 'admin1'),
(2,  2,  'Is it easy for you to get eye contact with your child?',                         'Active', 'admin1'),
(3,  3,  'Does your child point to show you something interesting?',                       'Active', 'admin1'),
(4,  4,  'Does your child imitate you, for example by making a face?',                     'Active', 'admin1'),
(5,  5,  'Does your child respond when you point at a toy across the room?',               'Active', 'admin1'),
(6,  6,  'Does your child bring objects to show you?',                                     'Active', 'admin1'),
(7,  7,  'Does your child play pretend, for example talking on a toy phone?',              'Active', 'admin1'),
(8,  8,  'Does your child show interest in other children?',                               'Active', 'admin1'),
(9,  9,  'Does your child smile back when you smile at him/her?',                          'Active', 'admin1'),
(10, 10, 'Does your child get upset by everyday noises?',                                  'Active', 'admin1'),
(11, 11, 'Does your child walk?',                                                          'Active', 'admin1'),
(12, 12, 'Does your child look at things you are looking at?',                             'Active', 'admin1'),
(13, 13, 'Does your child try to get you to watch him/her?',                               'Active', 'admin1'),
(14, 14, 'Does your child understand when you tell him/her to do something?',              'Active', 'admin1'),
(15, 15, 'If something new happens, does your child look at your face to see how you feel?','Active', 'admin1'),
(16, 16, 'Does your child like movement activities such as being swung?',                  'Active', 'admin1'),
(17, 17, 'Does your child use simple gestures such as waving?',                            'Active', 'admin1'),
(18, 18, 'Does your child use unusual finger movements near his/her eyes?',                'Active', 'admin1'),
(19, 19, 'Does your child try to join in when you sing or play?',                          'Active', 'admin1'),
(20, 20, 'Does your child respond to simple requests during play?',                        'Inactive', 'admin1');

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

-- answers: for the sample, the first "score" questions are answered Yes, the rest No
INSERT INTO Screening_Answer (SAScreeningID, SAQuestionID, SAanswerValue)
SELECT s.ScreeningID, q.QuestionID, IF(q.SQquestionNumber <= r.SRscore, 'Yes', 'No')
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
