-- Made-up demo data. Import after schema.sql, and never on a real installation:
-- every demo account has the same published password (see README.md).

SET NAMES utf8mb4;

INSERT INTO departments (id, name, description) VALUES
(1, 'Administration', NULL),
(2, 'Surgery and theatre', 'Operating theatres and recovery.'),
(3, 'Laboratory', 'Sample testing and reports.'),
(4, 'Pharmacy', NULL),
(5, 'Accounting', NULL),
(6, 'General ward', 'Inpatient nursing care.');

SET @pw = '$2y$10$cApTkYr6AUHZOCh5Rlz6m.iPtfUCNeDG7ilIneEAJZvoGEIkjijnO';
INSERT INTO users (id, staff_number, first_name, last_name, email, phone, password_hash, role, department_id, must_change_password) VALUES
(1, 'ADMIN', 'System', 'Administrator', 'admin@mail.com', NULL, @pw, 'admin', 1, 0),
(2, 'YDS7L', 'Bryan', 'Arreola', 'bryan@mail.com', '555-010-0102', @pw, 'doctor', 2, 0),
(3, 'BKTWQ', 'Aletha', 'White', 'aletha@mail.com', '555-010-0103', @pw, 'lab_technician', 3, 0),
(4, '5VIFT', 'Jessica', 'Spencer', 'jessica@mail.com', '555-010-0104', @pw, 'accountant', 5, 0),
(5, 'N4RSE', 'Grace', 'Okafor', 'grace@mail.com', '555-010-0105', @pw, 'nurse', 6, 0),
(6, 'PH4RM', 'Daniel', 'Reyes', 'daniel@mail.com', '555-010-0106', @pw, 'pharmacist', 4, 0);

INSERT INTO patients (id, patient_number, first_name, last_name, date_of_birth, gender, blood_group, phone, address, emergency_name, emergency_phone, allergies, ailment, patient_type, status, created_at) VALUES
(1, 'PAT-DCR8K2', 'Michael', 'White', '1992-02-02', 'male', 'O+', '1458887854', '60 Radford Street', 'Anna White', '1458887855', NULL, 'Fractured wrist', 'inpatient', 'active', NOW() - INTERVAL 11 DAY),
(2, 'PAT-SL2E9M', 'Lawrence', 'Bischof', '1990-01-19', 'male', 'A-', '7412225698', '82 Bryan Street', NULL, NULL, 'Penicillin', 'Chest infection', 'inpatient', 'active', NOW() - INTERVAL 8 DAY),
(3, 'PAT-3Z4KQT', 'Cynthia', 'Connolly', '2000-10-11', 'female', 'B+', '1478885458', '9 Hill Haven Drive', 'Mark Connolly', '1478885459', NULL, 'Appendicitis', 'inpatient', 'discharged', NOW() - INTERVAL 8 DAY),
(4, 'PAT-KU8W4H', 'Helen', 'Macdougall', '1980-01-01', 'female', NULL, '1458889655', '28 Holly Street', NULL, NULL, NULL, 'Migraine', 'outpatient', 'active', NOW() - INTERVAL 3 DAY),
(5, 'PAT-4TLG7N', 'Christine', 'Moore', '1994-11-06', 'female', 'AB+', '7412569698', '117 Bleecker Street', 'Paul Moore', '7412569699', 'Latex', 'Fever', 'inpatient', 'active', NOW() - INTERVAL 1 DAY);

INSERT INTO visits (patient_id, visit_type, reason, started_at, ended_at, outcome, notes) VALUES
(1, 'inpatient', 'Fractured wrist', NOW() - INTERVAL 11 DAY, NULL, NULL, NULL),
(2, 'inpatient', 'Chest infection', NOW() - INTERVAL 8 DAY, NULL, NULL, NULL),
(3, 'inpatient', 'Appendicitis', NOW() - INTERVAL 8 DAY, NOW() - INTERVAL 2 DAY, 'discharged', 'Recovered well. Review in two weeks.'),
(4, 'outpatient', 'Migraine', NOW() - INTERVAL 3 DAY, NULL, NULL, NULL),
(5, 'inpatient', 'Fever', NOW() - INTERVAL 1 DAY, NULL, NULL, NULL);

INSERT INTO medical_records (record_number, patient_id, author_id, diagnosis, notes, treatment, created_at) VALUES
('REC-ZNX4A7', 1, 2, 'Distal radius fracture', 'Fall onto outstretched hand. Swelling and tenderness over the wrist.', 'Cast applied. Repeat X-ray in two weeks.', NOW() - INTERVAL 11 DAY),
('REC-MA9PC3', 3, 2, 'Acute appendicitis', 'Right lower abdominal pain for one day.', 'Referred for surgery.', NOW() - INTERVAL 8 DAY),
('REC-ZLN6QD', 2, 2, 'Lower respiratory infection', 'Productive cough and raised temperature.', NULL, NOW() - INTERVAL 7 DAY);

INSERT INTO vitals (patient_id, staff_id, temperature, pulse, respiratory_rate, systolic, diastolic, recorded_by, recorded_at) VALUES
(3, NULL, 38.0, 77, 12, 110, 70, 5, NOW() - INTERVAL 8 DAY),
(5, NULL, 38.4, 92, 18, 120, 80, 5, NOW() - INTERVAL 1 DAY),
(NULL, 2, 36.6, 72, 15, 118, 76, 5, NOW() - INTERVAL 6 DAY);

INSERT INTO lab_tests (lab_number, patient_id, tests, results, status, requested_by, completed_by, requested_at, completed_at) VALUES
('LAB-G6VZU4', 3, 'Full blood count', 'White cell count raised.\nOther values within the laboratory range.', 'completed', 2, 3, NOW() - INTERVAL 8 DAY, NOW() - INTERVAL 8 DAY),
('LAB-RA4UMK', 5, 'Full blood count\nBlood culture\nUrinalysis', NULL, 'requested', 2, NULL, NOW() - INTERVAL 1 DAY, NULL);

INSERT INTO surgeries (surgery_number, patient_id, surgeon_id, procedure_name, scheduled_at, status, notes) VALUES
('SUR-7K8RWM', 3, 2, 'Appendectomy', NOW() - INTERVAL 7 DAY, 'successful', NULL);

INSERT INTO vendors (id, vendor_number, name, email, phone, address) VALUES
(1, 'VEN-6SKC4A', 'Cosmos Pharmaceutical (demo)', 'sales@cosmos.example', '555-010-0201', '14 Industrial Road'),
(2, 'VEN-NX8US2', 'Nexus Medical Supply (demo)', 'orders@nexus.example', '555-010-0202', '3 Harbour Way');

INSERT INTO medicine_categories (id, name, description) VALUES
(1, 'Antipyretics', 'Medicines that reduce fever.'),
(2, 'Analgesics', 'Medicines that relieve pain.'),
(3, 'Antibiotics', 'Medicines that act against bacteria.');

INSERT INTO medicines (id, barcode, name, category_id, vendor_id, quantity, reorder_level) VALUES
(1, '134057629', 'Paracetamol 500 mg', 1, 1, 500, 100),
(2, '452760813', 'Aspirin 300 mg', 2, 1, 240, 50),
(3, '465931288', 'Azithromycin 250 mg', 3, 1, 12, 30);

INSERT INTO prescriptions (id, prescription_number, patient_id, prescribed_by, diagnosis, instructions, created_at) VALUES
(1, 'RX-H9Y2PA', 5, 2, 'Fever', 'Take with water. Return if the fever lasts more than three days.', NOW() - INTERVAL 1 DAY);
INSERT INTO prescription_items (prescription_id, medicine_id, dosage, quantity) VALUES (1, 1, '1 tablet, up to 4 times a day', 12);

INSERT INTO equipment (code, name, department_id, vendor_id, quantity, status, description) VALUES
('178640239', 'Test tubes', 3, 2, 700, 'functioning', 'Used for laboratory samples.'),
('052367981', 'Surgical robot', 2, 2, 1, 'functioning', NULL),
('052367990', 'Centrifuge', 3, 2, 2, 'maintenance', NULL);

INSERT INTO accounts (account_number, name, type, amount) VALUES
('518703294', 'Medical supplies', 'payable', 25000.00),
('753680912', 'Insurance claims', 'receivable', 12566.00),
('620157843', 'Building maintenance', 'payable', 1100.00);

INSERT INTO payrolls (payroll_number, user_id, period, salary, status, paid_at) VALUES
('PAY-T4294L', 2, DATE_FORMAT(NOW() - INTERVAL 1 MONTH, '%Y-%m'), 15500.00, 'paid', NOW() - INTERVAL 10 DAY),
('PAY-3UXY7B', 4, DATE_FORMAT(NOW(), '%Y-%m'), 4150.00, 'pending', NULL);
