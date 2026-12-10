#!/usr/bin/env bash
# Smoke tests: runs against a PHP server on 127.0.0.1:8000 and the university_db database.
set -euo pipefail

BASE="http://127.0.0.1:8000"
JAR="$(mktemp)"

fail() { echo "FAIL: $1"; exit 1; }
get()  { curl -fsS -b "$JAR" -c "$JAR" -L "$BASE/$1"; }
post() { local url="$1"; shift; curl -fsS -b "$JAR" -c "$JAR" -L "$@" "$BASE/$url"; }
sql()  { mysql -uroot -proot -N -B university_db -e "$1"; }
clean() {
    if grep -qiE "fatal error|warning:|notice:|deprecated:|uncaught" <<<"$1"; then
        echo "$1"
        fail "$2 printed a PHP error"
    fi
}
expect() { grep -q "$1" <<<"$2" || { echo "$2"; fail "$3"; }; }

# Wait for the server
for _ in $(seq 1 20); do curl -fs "$BASE/index.php" >/dev/null && break; sleep 0.5; done

echo "== Pages load"
for page in index.php courses.php students.php "edit_course.php?id=1" "edit_student.php?id=1"; do
    html=$(get "$page")
    expect "</html>" "$html" "$page did not finish rendering"
    clean "$html" "$page"
    echo "ok  $page"
done

echo "== Course INSERT"
html=$(post courses.php --data-urlencode "course_code=tst101" --data-urlencode "course_name=Test Course" \
    --data-urlencode "instructor=Dr. Test" --data-urlencode "credits=3")
clean "$html" "courses.php (insert)"
expect "was added successfully" "$html" "no success message after adding a course"
expect "highlight-row" "$html" "new course row is not highlighted"
[ "$(sql "SELECT COUNT(*) FROM courses WHERE course_code='TST101'")" = "1" ] || fail "course not in database"
COURSE_ID=$(sql "SELECT course_id FROM courses WHERE course_code='TST101'")
echo "ok  course added (id $COURSE_ID)"

echo "== Course validation"
html=$(post courses.php --data-urlencode "course_code=BAD1" --data-urlencode "course_name=Bad" \
    --data-urlencode "instructor=X" --data-urlencode "credits=-2")
expect "Credits must be a positive whole number" "$html" "negative credits accepted"
[ "$(sql "SELECT COUNT(*) FROM courses WHERE course_code='BAD1'")" = "0" ] || fail "invalid course saved"
html=$(post courses.php --data-urlencode "course_code=TST101" --data-urlencode "course_name=Dup" \
    --data-urlencode "instructor=X" --data-urlencode "credits=2")
expect "already exists" "$html" "duplicate course code not reported"
echo "ok  invalid and duplicate courses rejected"

echo "== Course UPDATE"
html=$(post "edit_course.php?id=$COURSE_ID" --data-urlencode "course_code=TST101" \
    --data-urlencode "course_name=Updated Test Course" --data-urlencode "instructor=Dr. Test" --data-urlencode "credits=4")
clean "$html" "edit_course.php"
expect "was updated successfully" "$html" "no success message after updating a course"
[ "$(sql "SELECT credits FROM courses WHERE course_id=$COURSE_ID")" = "4" ] || fail "course not updated"
echo "ok  course updated"

echo "== Student INSERT"
html=$(post students.php --data-urlencode "first_name=Test" --data-urlencode "last_name=Student" \
    --data-urlencode "email=Test.Student@Example.com" --data-urlencode "phone=" --data-urlencode "course_id=$COURSE_ID")
clean "$html" "students.php (insert)"
expect "was registered successfully" "$html" "no success message after registering a student"
expect "Updated Test Course" "$html" "JOIN does not show the course name"
STUDENT_ID=$(sql "SELECT student_id FROM students WHERE email='test.student@example.com'")
[ -n "$STUDENT_ID" ] || fail "student not in database"
[ "$(sql "SELECT phone IS NULL FROM students WHERE student_id=$STUDENT_ID")" = "1" ] || fail "empty phone not saved as NULL"
echo "ok  student registered (id $STUDENT_ID)"

echo "== Student validation"
html=$(post students.php --data-urlencode "first_name=A" --data-urlencode "last_name=B" \
    --data-urlencode "email=not-an-email" --data-urlencode "course_id=$COURSE_ID")
expect "valid email" "$html" "invalid email accepted"
html=$(post students.php --data-urlencode "first_name=A" --data-urlencode "last_name=B" \
    --data-urlencode "email=test.student@example.com" --data-urlencode "course_id=$COURSE_ID")
expect "already registered" "$html" "duplicate email not reported"
html=$(post students.php --data-urlencode "first_name=A" --data-urlencode "last_name=B" \
    --data-urlencode "email=ab@example.com" --data-urlencode "course_id=9999")
expect "select a valid course" "$html" "missing course accepted"
echo "ok  invalid students rejected"

echo "== Student UPDATE (change course)"
html=$(post "edit_student.php?id=$STUDENT_ID" --data-urlencode "first_name=Test" --data-urlencode "last_name=Student" \
    --data-urlencode "email=test.student@example.com" --data-urlencode "phone=0532 000 0000" --data-urlencode "course_id=1")
clean "$html" "edit_student.php"
expect "information was updated" "$html" "no success message after updating a student"
[ "$(sql "SELECT course_id FROM students WHERE student_id=$STUDENT_ID")" = "1" ] || fail "student course not updated"
echo "ok  student updated"

echo "== SQL injection is stored as plain text"
html=$(post students.php --data-urlencode "first_name=Bobby'); DROP TABLE students;--" --data-urlencode "last_name=<b>Tables</b>" \
    --data-urlencode "email=bobby@example.com" --data-urlencode "course_id=1")
[ "$(sql "SELECT COUNT(*) FROM students WHERE email='bobby@example.com'")" = "1" ] || fail "injection test row missing"
grep -q "<b>Tables</b>" <<<"$html" && fail "HTML was not escaped"
echo "ok  prepared statements and escaping work"

echo "== DELETE"
html=$(post delete.php --data-urlencode "type=course" --data-urlencode "id=1")
expect "cannot be deleted" "$html" "course with students was deleted"
[ "$(sql "SELECT COUNT(*) FROM courses WHERE course_id=1")" = "1" ] || fail "course 1 was removed"
html=$(post delete.php --data-urlencode "type=student" --data-urlencode "id=$STUDENT_ID")
expect "deleted successfully" "$html" "student delete failed"
html=$(post delete.php --data-urlencode "type=course" --data-urlencode "id=$COURSE_ID")
expect "deleted successfully" "$html" "empty course delete failed"
[ "$(sql "SELECT COUNT(*) FROM courses WHERE course_id=$COURSE_ID")" = "0" ] || fail "course still in database"
echo "ok  delete works and the foreign key protects courses"

echo "All smoke tests passed."
