# Student Course Registration & Management System

Final project for the **Web Design and Programming** course.
A responsive web application built with **PHP (PDO)**, **MySQL**, **Bootstrap 5** and **JavaScript**.

## Features

- **Dashboard** with statistic cards, students-per-course list and recent registrations
- **Courses:** add, list, edit and delete courses
- **Students:** register students to a course, list, edit (including changing the course) and delete
- Tables are built with **JOIN** queries (student list shows the course, course list shows the number of students)
- **Prepared statements** (PDO) for every query that uses user input, so SQL injection is not possible
- All output is escaped with `htmlspecialchars` (XSS protection)
- **Client-side validation** in JavaScript: empty fields, email format, positive credit numbers, phone format
- Server-side validation in PHP as a second check
- **Confirmation prompts** before updating or deleting, **highlighted row** after adding/updating, auto-closing alerts and live table search
- Bootstrap components: Navbar, Cards, Forms, Styled Tables, Badges, Alerts, Breadcrumbs

## Database

Database name: `university_db`

| Table      | Columns                                                                                   |
|------------|-------------------------------------------------------------------------------------------|
| `courses`  | `course_id` (PK), `course_code` (unique), `course_name`, `instructor`, `credits`, `created_at` |
| `students` | `student_id` (PK), `first_name`, `last_name`, `email` (unique), `phone`, `course_id` (FK), `registered_at` |

`students.course_id` is a **foreign key** to `courses.course_id`.
`ON DELETE RESTRICT` stops a course from being deleted while students are registered to it.

## Setup (XAMPP)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the project folder into `C:\xampp\htdocs\` (for example `C:\xampp\htdocs\student-course-registration`).
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), go to **Import** and import `university_db.sql`.
   It creates the database, both tables and sample data.
4. Open `http://localhost/student-course-registration/` in the browser.

If your MySQL user or password is different, change them in `db.php`.

## File Structure

```
├── university_db.sql   # Database structure + sample data
├── db.php              # PDO database connection
├── functions.php       # Helper and validation functions
├── header.php          # HTML head + navbar + alerts
├── footer.php          # Footer + scripts
├── index.php           # Dashboard
├── courses.php         # Add + list courses
├── edit_course.php     # Update a course
├── students.php        # Register + list students
├── edit_student.php    # Update a student
├── delete.php          # Delete a course or student
├── css/style.css       # Custom styles
└── js/script.js        # Validation and interactivity
```

`tests/` and `.github/` contain automatic tests that run on GitHub Actions; they are not needed to run the project.
