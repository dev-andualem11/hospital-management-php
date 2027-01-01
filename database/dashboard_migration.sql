USE hospital_db;
-- Registration dates. Existing rows stay NULL because their real dates are unknown.
ALTER TABLE patients ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NULL DEFAULT NULL;
ALTER TABLE patients MODIFY created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE users ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NULL DEFAULT NULL;
ALTER TABLE users MODIFY created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP;

CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(200) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
-- Triggers record events without changing any team module.
DROP TRIGGER IF EXISTS log_patient;
CREATE TRIGGER log_patient AFTER INSERT ON patients FOR EACH ROW
  INSERT INTO activity_logs(action) VALUES (CONCAT('New patient registered: ', NEW.full_name));
DROP TRIGGER IF EXISTS log_doctor;
CREATE TRIGGER log_doctor AFTER INSERT ON doctors FOR EACH ROW
  INSERT INTO activity_logs(action) VALUES (CONCAT('New doctor added: ', NEW.full_name));
DROP TRIGGER IF EXISTS log_user;
CREATE TRIGGER log_user AFTER INSERT ON users FOR EACH ROW
  INSERT INTO activity_logs(action) VALUES (CONCAT('User account created: ', NEW.username));
DROP TRIGGER IF EXISTS log_appointment;
CREATE TRIGGER log_appointment AFTER INSERT ON appointments FOR EACH ROW
  INSERT INTO activity_logs(action) VALUES (CONCAT('Appointment #', NEW.id, ' created'));
DROP TRIGGER IF EXISTS log_appointment_status;
CREATE TRIGGER log_appointment_status AFTER UPDATE ON appointments FOR EACH ROW
  INSERT INTO activity_logs(action)
  SELECT CONCAT('Appointment #', NEW.id, ' ', LOWER(NEW.status)) FROM DUAL WHERE NEW.status <> OLD.status;