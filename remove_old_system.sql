-- يحذف جداول النظام القديم وبياناتها نهائيًا. خذ نسخة احتياطية أولًا.
-- لا يمس users ولا departments ولا جداول الخدمات والطلبات.
USE student_system;
DROP TABLE IF EXISTS enrollments;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS courses;
