-- Additional tables for certificate management and marks system

-- Add new columns to users table for teacher profiles
ALTER TABLE users 
ADD COLUMN faculty_id VARCHAR(20) NULL AFTER department,
ADD COLUMN phone VARCHAR(20) NULL AFTER faculty_id,
ADD COLUMN address TEXT NULL AFTER phone,
ADD COLUMN experience_years INT DEFAULT 0 AFTER address,
ADD COLUMN subjects_taught TEXT NULL AFTER experience_years,
ADD COLUMN special_skills TEXT NULL AFTER subjects_taught,
ADD COLUMN achievements TEXT NULL AFTER special_skills,
ADD COLUMN profile_image VARCHAR(255) NULL AFTER achievements;

-- Create student_certificates table
CREATE TABLE IF NOT EXISTS student_certificates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT,
  certificate_type VARCHAR(50) NULL,
  issue_date DATE NULL,
  issuing_organization VARCHAR(200) NULL,
  file_path VARCHAR(255) NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  reviewer_id INT NULL,
  rejection_reason TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_certificates_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_certificates_reviewer FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create student_marks table
CREATE TABLE IF NOT EXISTS student_marks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  teacher_id INT NOT NULL,
  subject VARCHAR(100) NOT NULL,
  marks_obtained INT NOT NULL,
  max_marks INT NOT NULL,
  exam_type VARCHAR(50) NULL,
  exam_date DATE NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_marks_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_marks_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create indexes for better performance
CREATE INDEX idx_certificates_student ON student_certificates(student_id);
CREATE INDEX idx_certificates_status ON student_certificates(status);
CREATE INDEX idx_marks_student ON student_marks(student_id);
CREATE INDEX idx_marks_teacher ON student_marks(teacher_id);