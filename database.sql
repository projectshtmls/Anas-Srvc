SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS student_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE student_system;

CREATE TABLE IF NOT EXISTS users (
 id INT AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(60) NOT NULL UNIQUE,
 email VARCHAR(150) NOT NULL UNIQUE,
 phone VARCHAR(30) DEFAULT NULL,
 password VARCHAR(255) NOT NULL,
 role ENUM('admin','user') NOT NULL DEFAULT 'user',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Adds missing columns to an existing users table.
DELIMITER //
DROP PROCEDURE IF EXISTS upgrade_user_columns//
CREATE PROCEDURE upgrade_user_columns()
BEGIN
 IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='role') THEN
  ALTER TABLE users ADD COLUMN role ENUM('admin','user') NOT NULL DEFAULT 'user';
 END IF;
 IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='phone') THEN
  ALTER TABLE users ADD COLUMN phone VARCHAR(30) DEFAULT NULL;
 END IF;
END//
CALL upgrade_user_columns()//
DROP PROCEDURE upgrade_user_columns//
DELIMITER ;

CREATE TABLE IF NOT EXISTS departments (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS services (
 id INT AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(120) NOT NULL,
 description TEXT NOT NULL,
 icon VARCHAR(20) NOT NULL DEFAULT '📚',
 active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS service_requests (
 id INT AUTO_INCREMENT PRIMARY KEY,
 request_code VARCHAR(24) NOT NULL UNIQUE,
 user_id INT NOT NULL,
 service_id INT NOT NULL,
 subject VARCHAR(200) NOT NULL,
 course_name VARCHAR(150) DEFAULT NULL,
 specialization VARCHAR(150) DEFAULT NULL,
 details TEXT NOT NULL,
 deadline DATETIME DEFAULT NULL,
 status ENUM('new','reviewing','in_progress','waiting_student','completed','cancelled') NOT NULL DEFAULT 'new',
 admin_note TEXT DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (service_id) REFERENCES services(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS request_files (
 id INT AUTO_INCREMENT PRIMARY KEY,
 request_id INT NOT NULL,
 original_name VARCHAR(255) NOT NULL,
 stored_name VARCHAR(255) NOT NULL,
 mime_type VARCHAR(120) NOT NULL,
 size_bytes INT NOT NULL,
 uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 uploader VARCHAR(10) NOT NULL DEFAULT 'student',
 FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS request_messages (
 id INT AUTO_INCREMENT PRIMARY KEY,
 request_id INT NOT NULL,
 user_id INT NOT NULL,
 sender_role ENUM('admin','user') NOT NULL,
 message TEXT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS notification_logs (
 id INT AUTO_INCREMENT PRIMARY KEY,
 request_code VARCHAR(24) NOT NULL,
 channel ENUM('email','whatsapp') NOT NULL,
 success TINYINT(1) NOT NULL DEFAULT 0,
 error_message TEXT DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(request_code)
) ENGINE=InnoDB;

INSERT INTO departments(name) SELECT 'علوم الحاسوب' WHERE NOT EXISTS (SELECT 1 FROM departments WHERE name='علوم الحاسوب');
INSERT INTO departments(name) SELECT 'نظم المعلومات' WHERE NOT EXISTS (SELECT 1 FROM departments WHERE name='نظم المعلومات');
INSERT INTO departments(name) SELECT 'هندسة البرمجيات' WHERE NOT EXISTS (SELECT 1 FROM departments WHERE name='هندسة البرمجيات');
INSERT INTO services(title,description,icon) SELECT 'شرح ومراجعة الدروس','جلسات شرح وتبسيط المفاهيم، مع أمثلة وتمارين تدريبية.','📘' WHERE NOT EXISTS (SELECT 1 FROM services WHERE title='شرح ومراجعة الدروس');
INSERT INTO services(title,description,icon) SELECT 'مساعدة في فهم الواجب','شرح خطوات الحل، مراجعة محاولتك، وتوجيهك لتتعلم طريقة الحل.','🧩' WHERE NOT EXISTS (SELECT 1 FROM services WHERE title='مساعدة في فهم الواجب');
INSERT INTO services(title,description,icon) SELECT 'مراجعة مشروع برمجي','مراجعة الكود، توضيح الأخطاء، واقتراح تحسينات تعليمية.','💻' WHERE NOT EXISTS (SELECT 1 FROM services WHERE title='مراجعة مشروع برمجي');
INSERT INTO services(title,description,icon) SELECT 'مراجعة تقرير أو بحث','ملاحظات على التنظيم، اللغة، التوثيق، وجودة المسودة التي أعددتها.','📝' WHERE NOT EXISTS (SELECT 1 FROM services WHERE title='مراجعة تقرير أو بحث');
INSERT INTO services(title,description,icon) SELECT 'إعداد عرض وتطوير مهاراته','مساعدة في تنظيم الأفكار، تحسين الشرائح، والتدرب على العرض.','📊' WHERE NOT EXISTS (SELECT 1 FROM services WHERE title='إعداد عرض وتطوير مهاراته');
INSERT INTO services(title,description,icon) SELECT 'استشارة أكاديمية','تخطيط دراسة، اختيار موضوع، أو توجيه في مشروع تعلم.','🎓' WHERE NOT EXISTS (SELECT 1 FROM services WHERE title='استشارة أكاديمية');

-- Editable site settings + request specialization (additive, safe to re-run).
CREATE TABLE IF NOT EXISTS site_settings (
 k VARCHAR(60) PRIMARY KEY,
 v TEXT NOT NULL
) ENGINE=InnoDB;
DELIMITER //
DROP PROCEDURE IF EXISTS upgrade_request_columns//
CREATE PROCEDURE upgrade_request_columns()
BEGIN
 IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='service_requests' AND COLUMN_NAME='specialization') THEN
  ALTER TABLE service_requests ADD COLUMN specialization VARCHAR(150) DEFAULT NULL AFTER course_name;
 END IF;
 IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='request_files' AND COLUMN_NAME='uploader') THEN
  ALTER TABLE request_files ADD COLUMN uploader VARCHAR(10) NOT NULL DEFAULT 'student';
 END IF;
 IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='services' AND COLUMN_NAME='image') THEN
  ALTER TABLE services ADD COLUMN image VARCHAR(255) DEFAULT NULL;
 END IF;
END//
CALL upgrade_request_columns()//
DROP PROCEDURE upgrade_request_columns//
DELIMITER ;
INSERT INTO services(title,description,icon) SELECT 'الخدمات الطلابية','حل الواجبات والكويزات، المشاريع الأكاديمية، التقارير، العروض التقديمية، وتنسيق الملفات.','🎓' WHERE NOT EXISTS (SELECT 1 FROM services WHERE title='الخدمات الطلابية');
INSERT INTO services(title,description,icon) SELECT 'البرمجة والتقنية','تصميم وتطوير المواقع، التطبيقات، المشاريع البرمجية، والحلول التقنية.','💻' WHERE NOT EXISTS (SELECT 1 FROM services WHERE title='البرمجة والتقنية');
INSERT INTO services(title,description,icon) SELECT 'التصميم والإبداع','تصميم الشعارات، الهويات التجارية، الإعلانات، وتصاميم السوشيال ميديا.','🎨' WHERE NOT EXISTS (SELECT 1 FROM services WHERE title='التصميم والإبداع');
INSERT INTO services(title,description,icon) SELECT 'المشاريع والحلول','تنفيذ المشاريع الرقمية، النماذج الأولية، وتطوير الأفكار.','📊' WHERE NOT EXISTS (SELECT 1 FROM services WHERE title='المشاريع والحلول');
UPDATE services SET active=0 WHERE title IN ('شرح ومراجعة الدروس','مساعدة في فهم الواجب','مراجعة مشروع برمجي','مراجعة تقرير أو بحث','إعداد عرض وتطوير مهاراته','استشارة أكاديمية');

-- Sub-items (فروع) of each service, shown on the service's own page.
CREATE TABLE IF NOT EXISTS service_items (
 id INT AUTO_INCREMENT PRIMARY KEY,
 service_id INT NOT NULL,
 title VARCHAR(150) NOT NULL,
 description TEXT DEFAULT NULL,
 icon VARCHAR(20) NOT NULL DEFAULT '✅',
 image VARCHAR(255) DEFAULT NULL,
 sort_order INT NOT NULL DEFAULT 0,
 active TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB;
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'حل الواجبات والكويزات والاختبارات',1 FROM services s WHERE s.title='الخدمات الطلابية' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='حل الواجبات والكويزات والاختبارات');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'حل مشاريع لغات البرمجة',2 FROM services s WHERE s.title='الخدمات الطلابية' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='حل مشاريع لغات البرمجة');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'حل واجبات برامج مايكروسوفت',3 FROM services s WHERE s.title='الخدمات الطلابية' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='حل واجبات برامج مايكروسوفت');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'إعداد التقارير والأبحاث',4 FROM services s WHERE s.title='الخدمات الطلابية' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='إعداد التقارير والأبحاث');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'تصميم عروض PowerPoint',5 FROM services s WHERE s.title='الخدمات الطلابية' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='تصميم عروض PowerPoint');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'تنسيق ملفات Word و PDF',6 FROM services s WHERE s.title='الخدمات الطلابية' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='تنسيق ملفات Word و PDF');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'إعداد السير الذاتية',7 FROM services s WHERE s.title='الخدمات الطلابية' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='إعداد السير الذاتية');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'تصميم وتطوير المواقع الإلكترونية',1 FROM services s WHERE s.title='البرمجة والتقنية' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='تصميم وتطوير المواقع الإلكترونية');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'برمجة التطبيقات والمشاريع',2 FROM services s WHERE s.title='البرمجة والتقنية' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='برمجة التطبيقات والمشاريع');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'تطوير صفحات الويب',3 FROM services s WHERE s.title='البرمجة والتقنية' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='تطوير صفحات الويب');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'تصميم المتاجر الإلكترونية',4 FROM services s WHERE s.title='البرمجة والتقنية' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='تصميم المتاجر الإلكترونية');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'حلول تقنية مخصصة',5 FROM services s WHERE s.title='البرمجة والتقنية' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='حلول تقنية مخصصة');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'خدمات إلكترونية متنوعة',6 FROM services s WHERE s.title='البرمجة والتقنية' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='خدمات إلكترونية متنوعة');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'تصميم الشعارات والهويات',1 FROM services s WHERE s.title='التصميم والإبداع' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='تصميم الشعارات والهويات');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'تصميم المنشورات والإعلانات',2 FROM services s WHERE s.title='التصميم والإبداع' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='تصميم المنشورات والإعلانات');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'تصاميم السوشيال ميديا',3 FROM services s WHERE s.title='التصميم والإبداع' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='تصاميم السوشيال ميديا');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'تصميم واجهات المواقع',4 FROM services s WHERE s.title='التصميم والإبداع' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='تصميم واجهات المواقع');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'تنفيذ المشاريع الرقمية',1 FROM services s WHERE s.title='المشاريع والحلول' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='تنفيذ المشاريع الرقمية');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'إعداد النماذج الأولية',2 FROM services s WHERE s.title='المشاريع والحلول' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='إعداد النماذج الأولية');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'تطوير أفكار المشاريع',3 FROM services s WHERE s.title='المشاريع والحلول' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='تطوير أفكار المشاريع');
INSERT INTO service_items(service_id,title,sort_order) SELECT s.id,'حلول مبتكرة للعملاء',4 FROM services s WHERE s.title='المشاريع والحلول' AND NOT EXISTS (SELECT 1 FROM service_items i WHERE i.service_id=s.id AND i.title='حلول مبتكرة للعملاء');

-- Administrator account: admin / Admin@12345. Change it after first login.
INSERT INTO users(username,email,password,role) VALUES
('admin','admin@example.com','$2y$12$oXCScConIhAvBG9UxcM5MOJH.NEmOOlAN/jZp.rQriZjlQi7Tl2Xa','admin') ON DUPLICATE KEY UPDATE role='admin', password=VALUES(password);
