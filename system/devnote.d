🧾 Developer’s Note — ZPPSU OLS (Student & Teacher System)

📅 Date: October 29, 2025
🧑‍💻 Developer: Garcia, Paolo S. (and VS-CODE co-pilot assistant)
🎨 Theme: Crimson Red & White (ZPPSU-inspired)

⚙️ System Overview

The ZPPSU Online Learning System (OLS) is a PHP–MySQL-based web application designed for both students and teachers.
It includes:

A secure login and registration system

Role-based dashboards (student / teacher)

Individual features such as announcements, messages, progress tracking, and tasks

🗄️ Database Structure
Database Name: zppsu_ols
🧍‍♂️ students
Field	Type	Description
id	INT	Primary key
student_id	VARCHAR(50)	Unique student login ID
password	VARCHAR(255)	Student password
pin	VARCHAR(10)	Security PIN
full_name	VARCHAR(100)	Full name of student
course	VARCHAR(100)	Course name (e.g. BSIT)
section	VARCHAR(50)	Section code
👨‍🏫 teachers
Field	Type	Description
id	INT	Primary key
username	VARCHAR(50)	Teacher login username
password	VARCHAR(255)	Teacher password
pin	VARCHAR(10)	Security PIN
full_name	VARCHAR(100)	Teacher’s full name
department	VARCHAR(100)	Assigned department
🗣️ announcements
Field	Type	Description
id	INT	Primary key
teacher_id	INT	FK → Teacher who posted
title	VARCHAR(255)	Announcement title
message	TEXT	Content of the announcement
date_posted	TIMESTAMP	Auto timestamp
📊 grades
Field	Type	Description
id	INT	Primary key
student_id	VARCHAR(50)	Student’s ID
subject	VARCHAR(100)	Course subject
grade	DECIMAL(5,2)	Grade
teacher_id	INT	FK → Teacher who recorded
date_recorded	TIMESTAMP	Date recorded
💬 messages
Field	Type	Description
id	INT	Primary key
sender_id	VARCHAR(50)	Who sent the message
receiver_id	VARCHAR(50)	Who received the message
message	TEXT	Content
sender_type	ENUM('student','teacher')	Determines sender role
timestamp	TIMESTAMP	Auto timestamp

🧩 Core Files
🟥 1. index.php

Login page (for both students and teachers)

Requires username/password/pin

Redirects to their respective dashboards based on role

🟨 2. register.php

Allows creation of new student accounts

Saves details in the students table

Redirects to login page after registration

🟩 3. studentDashboard.php

Main page for logged-in students

Sidebar links:

Dashboard (self)

My Courses → student_courses.php

Progress → student_progress.php

Announcements → student_announcements.php

Messages → student_messages.php

Logout button → redirects to index.php

Design: Crimson theme, blurred glass sidebar, animated hover effects

🟦 4. student_progress.php

Displays average grade from grades table

Uses progress bar to visualize performance

Styled to match the dashboard

Has “Back to Dashboard” button

🟧 5. student_announcements.php

Fetches all announcements from announcements table

Displays title, message, and date

Teacher name shown via teacher_id join (planned for later)

Has “Back to Dashboard” button

🟪 6. student_tasks.php

Placeholder for upcoming tasks (future: linked with assignment system)

Displays deadlines and task details (demo entries)

Styled consistent with Crimson layout

🟫 7. student_messages.php

Displays chat interface between student and teacher

Messages stored in messages table

Messages alternate left/right based on sender type

Students can send messages

Has “Back to Dashboard” button


🔐 Session Flow

After login → $_SESSION['student_name'] and $_SESSION['student_id'] are created.

All dashboard and feature pages check:

if (!isset($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}


On logout → session_destroy(); and redirect to index.php.

🎨 Design System

Primary Color: Crimson (#800000)

Accent Color: Gold (#FFD700)

Font: Poppins

Effects: Glassmorphism (blur, transparency)

Background:
linear-gradient(135deg, rgba(128,0,0,0.9), rgba(178,34,34,0.9)), url('trade.jpg')

🚀 How Each Feature Works
Feature	File	Logic Summary
Login	index.php	Verifies account type → sets session → redirects
Register	register.php	Inserts new student record
Dashboard	studentDashboard.php	Central hub of features
Progress	student_progress.php	Computes average grade and displays bar
Announcements	student_announcements.php	Fetches from announcements table
Tasks	student_tasks.php	Displays upcoming activities
Messages	student_messages.php	Chat interface using messages table
Logout	logout.php	Ends session and redirects

🔮 Next Steps

✅ Add teacher dashboard (similar design but different features)

🔄 Make messaging dynamic (list of teachers per student)

🧾 Allow teachers to post announcements from their dashboard

📚 Allow students to view detailed course info

💡 Add admin control panel for managing accounts and announcements


1. Database Setup

Confirmed the structure of the following tables:

quizzes
Columns: id, title, subject, description, teacher_id, date_created

quiz_questions
Columns: question_id, quiz_id, question_text, option_a, option_b, option_c, option_d, correct_answer

quiz_results (newly added)
Columns: result_id, student_id, quiz_id, score, total_questions, date_taken

2. Inserted Initial Data

Added sample quizzes:

Basic Math Quiz (5 items)

Science Fundamentals (10 items)

English Grammar (8 items)

Populated multiple questions into quiz_questions.

3. Built studentQuizzes.php

Displays available quizzes for students.

Includes a "Take Quiz" button that links to studentTakeQuiz.php.

Crimson-themed UI consistent with the system’s style.

4. Developed studentTakeQuiz.php

Displays quiz questions dynamically.

Allows students to select answers via radio buttons.

Automatic scoring system:

Compares selected answers with correct ones.

Calculates raw score and percentage.

Saves results to quiz_results table.

Displays a result summary after submission with:

Score out of total questions.

Percentage.

Buttons for Retake Quiz and Back to Quizzes (redirects properly).

5. Fixed Errors

Resolved missing table issue by creating quiz_results.

Updated database queries to match the correct column names (id, not quiz_id).

Adjusted redirects and form handling for smoother UX.

🧠 Next Steps

Add a review/answers summary after quiz completion.

Prevent students from taking the same quiz multiple times (optional).

Create a results history page for students.

Add quiz timers or randomized question order for variety.

Connect teacher-side management (add/edit quizzes).

🎨 Overall Progress

The student quiz module is now functional and visually complete — students can:

View available quizzes

Take them interactively

Receive immediate automatic scoring

Save their scores for future tracking