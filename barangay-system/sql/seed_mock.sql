-- Mock Data Seed for Barangay Asinan Poblacion System
-- Run this AFTER importing schema.sql
-- Import via phpMyAdmin: select barangay_db → Import → choose this file

USE barangay_db;

-- ── Residents ────────────────────────────────────────────────────────────────

INSERT INTO residents (first_name, middle_name, last_name, birthdate, sex, civil_status, address, contact_number, occupation, citizenship, voter_status, is_senior, is_pwd, is_solo_parent) VALUES
('Juan',       'Santos',    'Dela Cruz',   '1985-03-12', 'Male',   'Married',   'Block 1 Lot 4, Asinan Poblacion',   '09171234567', 'Tricycle Driver',    'Filipino', 1, 0, 0, 0),
('Maria',      'Reyes',     'Santos',      '1990-07-25', 'Female', 'Married',   'Block 1 Lot 5, Asinan Poblacion',   '09281234567', 'Teacher',            'Filipino', 1, 0, 0, 0),
('Pedro',      'Cruz',      'Ramos',       '1958-11-03', 'Male',   'Widowed',   'Block 2 Lot 1, Asinan Poblacion',   '09391234567', 'Retired',            'Filipino', 1, 1, 0, 0),
('Lita',       'Gomez',     'Fernandez',   '1962-06-18', 'Female', 'Married',   'Block 2 Lot 2, Asinan Poblacion',   '09451234567', 'Vendor',             'Filipino', 1, 1, 0, 0),
('Carlo',      'Bautista',  'Lopez',       '2000-01-30', 'Male',   'Single',    'Block 3 Lot 7, Asinan Poblacion',   '09561234567', 'Student',            'Filipino', 0, 0, 0, 0),
('Ana',        'Torres',    'Garcia',      '1995-09-14', 'Female', 'Single',    'Block 3 Lot 8, Asinan Poblacion',   '09671234567', 'Nurse',              'Filipino', 1, 0, 0, 1),
('Roberto',    'Diaz',      'Mendoza',     '1978-04-22', 'Male',   'Married',   'Block 4 Lot 3, Asinan Poblacion',   '09781234567', 'Carpenter',          'Filipino', 1, 0, 1, 0),
('Natividad',  'Flores',    'Villanueva',  '1965-12-08', 'Female', 'Separated', 'Block 4 Lot 4, Asinan Poblacion',   '09891234567', 'Laundrywoman',       'Filipino', 1, 0, 0, 1),
('Dante',      'Aquino',    'Reyes',       '1955-08-17', 'Male',   'Married',   'Block 5 Lot 2, Asinan Poblacion',   '09171112233', 'Fisherman',          'Filipino', 1, 1, 0, 0),
('Gloria',     'Pascual',   'Aquino',      '1957-02-28', 'Female', 'Married',   'Block 5 Lot 2, Asinan Poblacion',   '09281112233', 'Housewife',          'Filipino', 1, 1, 0, 0),
('Kevin',      'Mora',      'Santiago',    '2003-05-10', 'Male',   'Single',    'Block 6 Lot 1, Asinan Poblacion',   '09391112233', 'Student',            'Filipino', 0, 0, 0, 0),
('Maricel',    'Navarro',   'Dela Rosa',   '1988-10-19', 'Female', 'Married',   'Block 6 Lot 2, Asinan Poblacion',   '09451112233', 'Call Center Agent',  'Filipino', 1, 0, 0, 0),
('Ernesto',    'Aguilar',   'Cruz',        '1970-07-07', 'Male',   'Married',   'Block 7 Lot 5, Asinan Poblacion',   '09561112233', 'Security Guard',     'Filipino', 1, 0, 1, 0),
('Rosario',    'Ibarra',    'Gonzales',    '1982-03-03', 'Female', 'Single',    'Block 7 Lot 6, Asinan Poblacion',   '09671112233', 'Seamstress',         'Filipino', 1, 0, 0, 1),
('Ferdinand',  'Domingo',   'Castillo',    '1945-09-21', 'Male',   'Widowed',   'Block 8 Lot 1, Asinan Poblacion',   '09781112233', 'Retired',            'Filipino', 1, 1, 0, 0),
('Teresita',   'Valdez',    'Morales',     '1950-01-15', 'Female', 'Married',   'Block 8 Lot 2, Asinan Poblacion',   '09891112233', 'Housewife',          'Filipino', 1, 1, 0, 0),
('Aldrin',     'Concepcion','Jimenez',     '1993-06-26', 'Male',   'Single',    'Block 9 Lot 3, Asinan Poblacion',   '09171223344', 'Mechanic',           'Filipino', 1, 0, 0, 0),
('Cheryl',     'Medina',    'Soriano',     '1997-11-11', 'Female', 'Single',    'Block 9 Lot 4, Asinan Poblacion',   '09281223344', 'Sales Clerk',        'Filipino', 1, 0, 0, 0),
('Rodrigo',    'Espinosa',  'Mariano',     '1968-04-04', 'Male',   'Married',   'Block 10 Lot 1, Asinan Poblacion',  '09391223344', 'Jeepney Driver',     'Filipino', 1, 0, 0, 0),
('Corazon',    'Padilla',   'Dela Vega',   '1972-08-30', 'Female', 'Married',   'Block 10 Lot 2, Asinan Poblacion',  '09451223344', 'Market Vendor',      'Filipino', 1, 0, 0, 0);

-- Update senior citizen tags for those 60+
UPDATE residents SET is_senior = 1
WHERE TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) >= 60;

-- ── Households ───────────────────────────────────────────────────────────────

INSERT INTO households (household_head_id, address) VALUES
(1,  'Block 1 Lot 4, Asinan Poblacion'),
(3,  'Block 2 Lot 1, Asinan Poblacion'),
(7,  'Block 4 Lot 3, Asinan Poblacion'),
(9,  'Block 5 Lot 2, Asinan Poblacion'),
(19, 'Block 10 Lot 1, Asinan Poblacion');

-- ── Household Members ────────────────────────────────────────────────────────

-- Household 1: Juan + Maria
INSERT INTO household_members (household_id, resident_id) VALUES (1, 1), (1, 2);

-- Household 2: Pedro alone
INSERT INTO household_members (household_id, resident_id) VALUES (2, 3);

-- Household 3: Roberto + Natividad
INSERT INTO household_members (household_id, resident_id) VALUES (3, 7), (3, 8);

-- Household 4: Dante + Gloria
INSERT INTO household_members (household_id, resident_id) VALUES (4, 9), (4, 10);

-- Household 5: Rodrigo + Corazon
INSERT INTO household_members (household_id, resident_id) VALUES (5, 19), (5, 20);

-- ── Settings ─────────────────────────────────────────────────────────────────

INSERT INTO settings (`key`, `value`) VALUES
('barangay_name',          'Barangay Asinan Poblacion'),
('captain_name',           'Hon. Juan A. Dela Cruz'),
('secretary_name',         'Maria B. Santos'),
('barangay_logo_path',     ''),
('official_seal_path',     ''),
('chairman_signature_path','')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
