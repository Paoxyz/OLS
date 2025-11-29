INSERT INTO quiz_questions 
(quiz_id, question_text, option_a, option_b, option_c, option_d, correct_answer)
VALUES
(1, 'What is 2 + 2?', '3', '4', '5', '6', 'B'),
(1, 'What is 10 ÷ 2?', '2', '5', '10', '20', 'B'),
(1, 'What is 5 × 3?', '8', '10', '15', '20', 'C'),
(1, 'What is 9 - 4?', '3', '4', '5', '6', 'C'),
(1, 'What is 6 + 7?', '11', '12', '13', '14', 'C');

INSERT INTO quiz_questions 
(quiz_id, question_text, option_a, option_b, option_c, option_d, correct_answer)
VALUES
(2, 'What planet is known as the Red Planet?', 'Earth', 'Mars', 'Jupiter', 'Saturn', 'B'),
(2, 'What is H2O?', 'Oxygen', 'Hydrogen', 'Water', 'Carbon Dioxide', 'C');



INSERT INTO quiz_questions 
(quiz_id, question_text, option_a, option_b, option_c, option_d, correct_answer)
VALUES
(2, 'What planet is known as the Red Planet?', 'Earth', 'Mars', 'Jupiter', 'Saturn', 'B'),
(2, 'What gas do humans need to breathe?', 'Carbon Dioxide', 'Oxygen', 'Nitrogen', 'Hydrogen', 'B'),
(2, 'Water boils at what temperature (°C)?', '50', '90', '100', '120', 'C'),
(2, 'What organ pumps blood through the body?', 'Brain', 'Heart', 'Lungs', 'Liver', 'B'),
(2, 'Which part of the plant makes food?', 'Roots', 'Stem', 'Leaves', 'Flowers', 'C'),
(2, 'What planet is closest to the Sun?', 'Mercury', 'Venus', 'Earth', 'Mars', 'A'),
(2, 'What is the largest organ of the human body?', 'Heart', 'Liver', 'Skin', 'Brain', 'C'),
(2, 'Which gas do plants absorb for photosynthesis?', 'Carbon Dioxide', 'Oxygen', 'Nitrogen', 'Hydrogen', 'A'),
(2, 'How many bones are in the adult human body?', '206', '210', '180', '250', 'A'),
(2, 'What is H2O?', 'Hydrogen', 'Oxygen', 'Water', 'Carbon Dioxide', 'C');


INSERT INTO quiz_questions 
(quiz_id, question_text, option_a, option_b, option_c, option_d, correct_answer)
VALUES
(3, 'Choose the correct sentence.', 'He go to school.', 'He goes to school.', 'He going to school.', 'He gone to school.', 'B'),
(3, 'What is the plural of “child”?', 'Childs', 'Childes', 'Children', 'Childrens', 'C'),
(3, 'Which word is an adjective?', 'Run', 'Blue', 'Quickly', 'Happily', 'B'),
(3, 'Select the correct article: ___ apple a day keeps the doctor away.', 'A', 'An', 'The', 'No article', 'B'),
(3, 'Identify the verb: She sings beautifully.', 'She', 'Sings', 'Beautifully', 'None', 'B'),
(3, 'What is the past tense of “write”?', 'Writed', 'Wrote', 'Written', 'Writing', 'B'),
(3, 'Which is a synonym for “happy”?', 'Sad', 'Glad', 'Angry', 'Bored', 'B'),
(3, 'Choose the correct form: They ___ watching a movie.', 'is', 'are', 'was', 'be', 'B'),
(3, 'Which is a conjunction?', 'Because', 'Quickly', 'Beautiful', 'He', 'A'),
(3, 'Identify the noun: The dog barked loudly.', 'The', 'Barked', 'Dog', 'Loudly', 'C');



INSERT INTO grades (student_id, subject, grade, teacher_id) VALUES 
('2023-001', 'IT 101: Introduction to Computing', 1.25, 1),
('2023-001', 'MATH 101: College Algebra', 1.75, 2),
('2023-001', 'PROG 102: Computer Programming 1', 1.50, 1),
('2023-001', 'ENG 101: Purposive Communication', 1.25, 3),
('2023-001', 'PE 2: Rhytmic Activities', 1.00, 4),
('2023-001', 'NSTP 2: Civic Welfare Training Service', 1.50, 5),
('2023-001', 'FIL 101: Komunikasyon sa Akademikong Filipino', 1.75, 3),
('2023-001', 'HUM 101: Art Appreciation', 1.25, 6);

-- 3. Insert data for a different student ID (for testing multiple accounts)
INSERT INTO grades (student_id, subject, grade, teacher_id) VALUES 
('2023-002', 'IT 101: Introduction to Computing', 2.00, 1),
('2023-002', 'MATH 101: College Algebra', 2.50, 2);
