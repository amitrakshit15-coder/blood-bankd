-- Database creation
CREATE DATABASE IF NOT EXISTS blood_bank;
USE blood_bank;

-- Users table (single admin user)
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    role ENUM('admin', 'staff') DEFAULT 'admin',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_login DATETIME
);

-- Donor table
CREATE TABLE donors (
    donor_id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    date_of_birth DATE NOT NULL,
    blood_type ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    contact_number VARCHAR(15) NOT NULL,
    email VARCHAR(100),
    address TEXT,
    city VARCHAR(50),
    state VARCHAR(50),
    zip_code VARCHAR(20),
    registration_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_donation_date DATE,
    is_active BOOLEAN DEFAULT TRUE,
    registered_by INT,
    FOREIGN KEY (registered_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Blood inventory table
CREATE TABLE blood_inventory (
    inventory_id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT,
    blood_type ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    units DECIMAL(5,2) NOT NULL,
    donation_date DATE NOT NULL,
    expiry_date DATE NOT NULL,
    collection_method ENUM('Whole Blood', 'Plasma', 'Platelets') NOT NULL,
    status ENUM('Available', 'Used', 'Expired', 'Discarded') DEFAULT 'Available',
    added_by INT,
    FOREIGN KEY (donor_id) REFERENCES donors(donor_id) ON DELETE SET NULL,
    FOREIGN KEY (added_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Donation history table (will never be deleted)
CREATE TABLE donation_history (
    history_id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    donation_date DATE NOT NULL,
    blood_type ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    units DECIMAL(5,2) NOT NULL,
    collection_method ENUM('Whole Blood', 'Plasma', 'Platelets') NOT NULL,
    notes TEXT,
    recorded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    recorded_by INT,
    FOREIGN KEY (donor_id) REFERENCES donors(donor_id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Emergency contacts / partner bank table
CREATE TABLE emergency_contacts (
    emergency_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    contact_number VARCHAR(20) NOT NULL,
    email VARCHAR(100),
    city VARCHAR(50),
    state VARCHAR(50),
    notes TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO emergency_contacts (name, contact_number, email, city, state, notes)
VALUES
    ('City Emergency Blood Club', '+91 98200 12345', 'support@citybloodclub.org', 'Mumbai', 'Maharashtra', '24/7 emergency support and urgent delivery assistance'),
    ('Red Cross Blood Partners', '+91 99700 54321', 'help@redcrosspartner.in', 'Pune', 'Maharashtra', 'Specializes in rare blood groups and immediate donor mobilization'),
    ('Metro Blood Bank Network', '+91 98100 98765', 'emergency@metrobank.net', 'Delhi', 'Delhi', 'Inter-bank transfer support available for urgent requests');

-- Audit log for all records (never deleted)
CREATE TABLE audit_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    table_name VARCHAR(50) NOT NULL,
    record_id INT NOT NULL,
    action ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
    old_data JSON,
    new_data JSON,
    changed_by INT,
    changed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (changed_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Blood stock view
CREATE VIEW blood_stock_view AS
SELECT 
    blood_type,
    SUM(CASE WHEN status = 'Available' AND expiry_date >= CURDATE() THEN units ELSE 0 END) AS available_units,
    SUM(CASE WHEN status = 'Used' THEN units ELSE 0 END) AS used_units,
    SUM(CASE WHEN status = 'Expired' OR expiry_date < CURDATE() THEN units ELSE 0 END) AS expired_units,
    SUM(units) AS total_units
FROM blood_inventory
GROUP BY blood_type;

-- ==============================================
-- CORRECTED TRIGGERS
-- ==============================================

DELIMITER //

-- Trigger 1: Update last donation date and log when adding to inventory
CREATE TRIGGER after_blood_inventory_insert
AFTER INSERT ON blood_inventory
FOR EACH ROW
BEGIN
    -- Update last donation date for donor
    UPDATE donors SET last_donation_date = NEW.donation_date WHERE donor_id = NEW.donor_id;
    
    -- Add to donation history
    INSERT INTO donation_history (donor_id, donation_date, blood_type, units, collection_method, recorded_by)
    VALUES (NEW.donor_id, NEW.donation_date, NEW.blood_type, NEW.units, NEW.collection_method, NEW.added_by);
    
    -- Log to audit log
    INSERT INTO audit_log (table_name, record_id, action, new_data, changed_by)
    VALUES ('blood_inventory', NEW.inventory_id, 'INSERT', 
            JSON_OBJECT(
                'donor_id', NEW.donor_id,
                'blood_type', NEW.blood_type,
                'units', NEW.units,
                'donation_date', NEW.donation_date,
                'expiry_date', NEW.expiry_date,
                'collection_method', NEW.collection_method,
                'status', NEW.status
            ),
            NEW.added_by);
END//

-- Trigger 2: Log donor updates
CREATE TRIGGER after_donor_update
AFTER UPDATE ON donors
FOR EACH ROW
BEGIN
    INSERT INTO audit_log (table_name, record_id, action, old_data, new_data, changed_by)
    VALUES ('donors', NEW.donor_id, 'UPDATE', 
            JSON_OBJECT(
                'first_name', OLD.first_name,
                'last_name', OLD.last_name,
                'gender', OLD.gender,
                'date_of_birth', OLD.date_of_birth,
                'blood_type', OLD.blood_type,
                'contact_number', OLD.contact_number,
                'email', OLD.email,
                'address', OLD.address,
                'city', OLD.city,
                'state', OLD.state,
                'zip_code', OLD.zip_code,
                'is_active', OLD.is_active
            ),
            JSON_OBJECT(
                'first_name', NEW.first_name,
                'last_name', NEW.last_name,
                'gender', NEW.gender,
                'date_of_birth', NEW.date_of_birth,
                'blood_type', NEW.blood_type,
                'contact_number', NEW.contact_number,
                'email', NEW.email,
                'address', NEW.address,
                'city', NEW.city,
                'state', NEW.state,
                'zip_code', NEW.zip_code,
                'is_active', NEW.is_active
            ),
            NEW.registered_by);
END//

-- Trigger 3: Log donor deletions
CREATE TRIGGER before_donor_delete
BEFORE DELETE ON donors
FOR EACH ROW
BEGIN
    INSERT INTO audit_log (table_name, record_id, action, old_data, changed_by)
    VALUES ('donors', OLD.donor_id, 'DELETE', 
            JSON_OBJECT(
                'first_name', OLD.first_name,
                'last_name', OLD.last_name,
                'gender', OLD.gender,
                'date_of_birth', OLD.date_of_birth,
                'blood_type', OLD.blood_type,
                'contact_number', OLD.contact_number,
                'email', OLD.email,
                'address', OLD.address,
                'city', OLD.city,
                'state', OLD.state,
                'zip_code', OLD.zip_code,
                'is_active', OLD.is_active
            ),
            OLD.registered_by);
END//

-- Trigger 4: Validate donor age before insertion
CREATE TRIGGER before_donor_insert
BEFORE INSERT ON donors
FOR EACH ROW
BEGIN
    DECLARE donor_age INT;
    SET donor_age = TIMESTAMPDIFF(YEAR, NEW.date_of_birth, CURDATE());
    
    IF donor_age < 18 OR donor_age > 65 THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Donor must be between 18 and 65 years old';
    END IF;
END//

-- Trigger 5: Validate blood inventory units
CREATE TRIGGER before_blood_inventory_insert
BEFORE INSERT ON blood_inventory
FOR EACH ROW
BEGIN
    IF NEW.units <= 0 OR NEW.units > 2 THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Blood units must be between 0.1 and 2.0';
    END IF;
END//

DELIMITER ;

-- ==============================================
-- CORRECTED STORED PROCEDURES
-- ==============================================

DELIMITER //

-- Procedure 1: Add donor
CREATE PROCEDURE AddDonor(
    IN p_first_name VARCHAR(50),
    IN p_last_name VARCHAR(50),
    IN p_gender ENUM('Male', 'Female', 'Other'),
    IN p_date_of_birth DATE,
    IN p_blood_type ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'),
    IN p_contact_number VARCHAR(15),
    IN p_email VARCHAR(100),
    IN p_address TEXT,
    IN p_city VARCHAR(50),
    IN p_state VARCHAR(50),
    IN p_zip_code VARCHAR(20),
    IN p_registered_by INT,
    OUT p_donor_id INT
)
BEGIN
    INSERT INTO donors (
        first_name, last_name, gender, date_of_birth, blood_type, 
        contact_number, email, address, city, state, zip_code, registered_by
    ) VALUES (
        p_first_name, p_last_name, p_gender, p_date_of_birth, p_blood_type,
        p_contact_number, p_email, p_address, p_city, p_state, p_zip_code, p_registered_by
    );
    
    SET p_donor_id = LAST_INSERT_ID();
END//

-- Procedure 2: Update donor
CREATE PROCEDURE UpdateDonor(
    IN p_donor_id INT,
    IN p_first_name VARCHAR(50),
    IN p_last_name VARCHAR(50),
    IN p_gender ENUM('Male', 'Female', 'Other'),
    IN p_date_of_birth DATE,
    IN p_blood_type ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'),
    IN p_contact_number VARCHAR(15),
    IN p_email VARCHAR(100),
    IN p_address TEXT,
    IN p_city VARCHAR(50),
    IN p_state VARCHAR(50),
    IN p_zip_code VARCHAR(20),
    IN p_is_active BOOLEAN,
    IN p_registered_by INT
)
BEGIN
    UPDATE donors SET
        first_name = p_first_name,
        last_name = p_last_name,
        gender = p_gender,
        date_of_birth = p_date_of_birth,
        blood_type = p_blood_type,
        contact_number = p_contact_number,
        email = p_email,
        address = p_address,
        city = p_city,
        state = p_state,
        zip_code = p_zip_code,
        is_active = p_is_active,
        registered_by = p_registered_by
    WHERE donor_id = p_donor_id;
END//

-- Procedure 3: Get donor by ID
CREATE PROCEDURE GetDonorById(IN p_donor_id INT)
BEGIN
    SELECT * FROM donors WHERE donor_id = p_donor_id;
END//

-- Procedure 4: Get all donors
CREATE PROCEDURE GetAllDonors()
BEGIN
    SELECT d.*, u.username as registered_by 
    FROM donors d
    LEFT JOIN users u ON d.registered_by = u.user_id
    ORDER BY d.registration_date DESC;
END//

-- Procedure 5: Delete donor
CREATE PROCEDURE DeleteDonor(IN p_donor_id INT)
BEGIN
    DELETE FROM donors WHERE donor_id = p_donor_id;
END//

-- Procedure 6: Search donors
CREATE PROCEDURE SearchDonors(IN p_search_term VARCHAR(100))
BEGIN
    SELECT * FROM donors 
    WHERE CONCAT(first_name, ' ', last_name) LIKE CONCAT('%', p_search_term, '%')
    OR donor_id = p_search_term
    OR contact_number LIKE CONCAT('%', p_search_term, '%')
    OR email LIKE CONCAT('%', p_search_term, '%');
END//

-- Procedure 7: Add blood inventory
CREATE PROCEDURE AddBloodInventory(
    IN p_donor_id INT,
    IN p_blood_type ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'),
    IN p_units DECIMAL(5,2),
    IN p_donation_date DATE,
    IN p_expiry_date DATE,
    IN p_collection_method ENUM('Whole Blood', 'Plasma', 'Platelets'),
    IN p_added_by INT,
    OUT p_inventory_id INT
)
BEGIN
    INSERT INTO blood_inventory (
        donor_id, blood_type, units, donation_date, expiry_date, collection_method, added_by
    ) VALUES (
        p_donor_id, p_blood_type, p_units, p_donation_date, p_expiry_date, p_collection_method, p_added_by
    );
    
    SET p_inventory_id = LAST_INSERT_ID();
END//

-- Procedure 8: Get all blood inventory
CREATE PROCEDURE GetAllBloodInventory()
BEGIN
    SELECT bi.*, d.first_name, d.last_name, u.username as added_by 
    FROM blood_inventory bi
    LEFT JOIN donors d ON bi.donor_id = d.donor_id
    LEFT JOIN users u ON bi.added_by = u.user_id
    ORDER BY bi.donation_date DESC;
END//

-- Procedure 9: Get blood stock
CREATE PROCEDURE GetBloodStock()
BEGIN
    SELECT * FROM blood_stock_view;
END//

-- Procedure 10: Update expired blood status
CREATE PROCEDURE UpdateExpiredBloodStatus()
BEGIN
    UPDATE blood_inventory 
    SET status = 'Expired' 
    WHERE expiry_date < CURDATE() AND status = 'Available';
END//

-- Procedure 11: Remove from stock
CREATE PROCEDURE RemoveFromStock(IN p_inventory_id INT, IN p_removed_by INT)
BEGIN
    UPDATE blood_inventory 
    SET status = 'Used' 
    WHERE inventory_id = p_inventory_id;
    
    INSERT INTO audit_log (table_name, record_id, action, changed_by)
    VALUES ('blood_inventory', p_inventory_id, 'UPDATE', p_removed_by);
END//

-- Procedure 12: Get all donation history
CREATE PROCEDURE GetAllDonationHistory()
BEGIN
    SELECT dh.*, d.first_name, d.last_name, u.username as recorded_by 
    FROM donation_history dh
    JOIN donors d ON dh.donor_id = d.donor_id
    LEFT JOIN users u ON dh.recorded_by = u.user_id
    ORDER BY dh.donation_date DESC;
END//

-- Procedure 13: Get all audit logs
CREATE PROCEDURE GetAllAuditLogs()
BEGIN
    SELECT al.*, u.username as changed_by_user 
    FROM audit_log al
    LEFT JOIN users u ON al.changed_by = u.user_id
    ORDER BY al.changed_at DESC;
END//

-- Procedure 14: Get donor statistics
CREATE PROCEDURE GetDonorStatistics(IN p_blood_group VARCHAR(3))
BEGIN
    IF p_blood_group IS NULL OR p_blood_group = '' THEN
        SELECT 
            COUNT(*) AS total_donors,
            SUM(CASE WHEN gender = 'Male' THEN 1 ELSE 0 END) AS male_donors,
            SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END) AS female_donors,
            blood_type,
            COUNT(*) AS donors_per_blood_type
        FROM donors
        WHERE is_active = TRUE
        GROUP BY blood_type;
    ELSE
        SELECT 
            COUNT(*) AS total_donors,
            SUM(CASE WHEN gender = 'Male' THEN 1 ELSE 0 END) AS male_donors,
            SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END) AS female_donors,
            blood_type,
            COUNT(*) AS donors_per_blood_type
        FROM donors
        WHERE is_active = TRUE AND blood_type = p_blood_group
        GROUP BY blood_type;
    END IF;
END//

-- Procedure 15: Get recent donations
CREATE PROCEDURE GetRecentDonations(IN p_limit INT)
BEGIN
    SELECT d.first_name, d.last_name, dh.donation_date, dh.blood_type, dh.units 
    FROM donation_history dh
    JOIN donors d ON dh.donor_id = d.donor_id
    ORDER BY dh.donation_date DESC 
    LIMIT p_limit;
END//

DELIMITER ;

-- Add admin user with password 1234
INSERT INTO users (username, password, full_name, email, role) 
VALUES ('amit', '1234', 'Admin User', 'admin@bloodbank.com', 'admin');