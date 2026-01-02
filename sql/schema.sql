-- Database: orange_digital
-- Project: Lead Management Admin Panel
-- Author: Senior Full-Stack PHP Developer (Agent)

-- =============================================
-- STEP 1: Database Design
-- =============================================

-- Table: leads
-- Purpose: Stores all inbound lead inquiries from the public website.
CREATE TABLE IF NOT EXISTS leads (
    id INT AUTO_INCREMENT PRIMARY KEY COMMENT 'Unique identifier for each lead',
    
    full_name VARCHAR(100) NOT NULL COMMENT 'Full name of the potential client',
    
    email VARCHAR(150) NOT NULL COMMENT 'Primary contact email for follow-up',
    
    phone VARCHAR(50) NOT NULL COMMENT 'Contact phone number',
    
    company VARCHAR(100) DEFAULT NULL COMMENT 'Company name (optional, useful for B2B)',
    
    service VARCHAR(100) DEFAULT 'General' COMMENT 'The specific service they are interested in (e.g., SEO, Web Dev)',
    
    budget VARCHAR(100) DEFAULT NULL COMMENT 'Estimated budget range to help qualify the lead',
    
    message TEXT DEFAULT NULL COMMENT 'The raw inquiry message from the client',
    
    ip_address VARCHAR(45) DEFAULT NULL COMMENT 'IP address for security and geolocation tracking',
    
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp of when the lead was submitted'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: admins
-- Purpose: secure storage for dashboard administrators.
-- Note: Passwords MUST be hashed using password_hash() (bcrypt/argon2).
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL COMMENT 'Login username',
    email VARCHAR(100) UNIQUE NOT NULL COMMENT 'Login email address',
    password_hash VARCHAR(255) NOT NULL COMMENT 'Securely hashed password (never plain text)',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: settings
-- Purpose: Key-value store for application configuration (e.g., Display Name).
CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(50) PRIMARY KEY COMMENT 'Unique key for the setting (e.g., display_name)',
    setting_value TEXT COMMENT 'The value associated with the key'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
