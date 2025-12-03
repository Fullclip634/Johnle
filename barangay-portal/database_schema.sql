-- Barangay Eco-Web Portal Database Schema
-- MySQL 8.0+ Compatible

-- Create database
CREATE DATABASE IF NOT EXISTS barangay_eco_portal
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE barangay_eco_portal;

-- Barangay Information
CREATE TABLE barangays (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    contact_number VARCHAR(20),
    email VARCHAR(255),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Residents Management
CREATE TABLE residents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(20),
    address TEXT NOT NULL,
    barangay_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (barangay_id) REFERENCES barangays(id) ON DELETE CASCADE
);

-- Barangay Officials
CREATE TABLE officials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    position VARCHAR(255) NOT NULL,
    email VARCHAR(255),
    phone VARCHAR(20),
    image VARCHAR(500),
    barangay_id INT NOT NULL,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (barangay_id) REFERENCES barangays(id) ON DELETE CASCADE
);

-- Service Requests
CREATE TABLE requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('certificate', 'permit', 'assistance') NOT NULL,
    sub_type VARCHAR(100) NOT NULL,
    details TEXT NOT NULL,
    status ENUM('pending', 'processing', 'completed', 'rejected') DEFAULT 'pending',
    resident_id INT NOT NULL,
    barangay_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE,
    FOREIGN KEY (barangay_id) REFERENCES barangays(id) ON DELETE CASCADE
);

-- Community Announcements
CREATE TABLE announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    type ENUM('general', 'emergency', 'eco_alert') DEFAULT 'general',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    image_url VARCHAR(500),
    barangay_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (barangay_id) REFERENCES barangays(id) ON DELETE CASCADE
);

-- Community Events
CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    event_date DATETIME NOT NULL,
    location VARCHAR(255) NOT NULL,
    type ENUM('community', 'eco', 'cleanup', 'meeting') DEFAULT 'community',
    max_participants INT,
    image_url VARCHAR(500),
    barangay_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (barangay_id) REFERENCES barangays(id) ON DELETE CASCADE
);

-- Issue Reporting
CREATE TABLE reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('pollution', 'waste', 'illegal_dumping', 'noise', 'infrastructure', 'safety', 'other') NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(255) NOT NULL,
    status ENUM('pending', 'investigating', 'resolved') DEFAULT 'pending',
    image_url VARCHAR(500),
    resident_id INT NOT NULL,
    barangay_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE,
    FOREIGN KEY (barangay_id) REFERENCES barangays(id) ON DELETE CASCADE
);

-- Community Feedback
CREATE TABLE feedbacks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('suggestion', 'complaint', 'compliment', 'concern') NOT NULL,
    content TEXT NOT NULL,
    rating TINYINT CHECK (rating >= 1 AND rating <= 5),
    resident_id INT NOT NULL,
    barangay_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE,
    FOREIGN KEY (barangay_id) REFERENCES barangays(id) ON DELETE CASCADE
);

-- Environmental Data
CREATE TABLE environmental_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('air_quality', 'waste_collection', 'water_quality') NOT NULL,
    value DECIMAL(10,2) NOT NULL,
    unit VARCHAR(50) NOT NULL,
    location VARCHAR(255),
    measurement_date DATE NOT NULL,
    barangay_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (barangay_id) REFERENCES barangays(id) ON DELETE CASCADE
);

-- Add indexes for performance
CREATE INDEX idx_residents_email ON residents(email);
CREATE INDEX idx_requests_status ON requests(status);
CREATE INDEX idx_announcements_date ON announcements(created_at DESC);
CREATE INDEX idx_reports_status ON reports(status);
CREATE INDEX idx_feedbacks_date ON feedbacks(created_at DESC);

-- Insert sample data
INSERT INTO barangays (name, description, contact_number, email, address) VALUES
('Barangay Eco-District', 'A sustainable and eco-friendly barangay committed to environmental protection and community development.', '+63 2 123 4567', 'info@barangayeco.gov', '123 Green Street, Eco City, Philippines');

-- Sample officials
INSERT INTO officials (name, position, email, phone, barangay_id, display_order) VALUES
('Maria Santos', 'Barangay Captain', 'captain@barangayeco.gov', '+63 912 345 6789', 1, 1),
('Juan Dela Cruz', 'Barangay Secretary', 'secretary@barangayeco.gov', '+63 912 345 6790', 1, 2),
('Ana Reyes', 'Barangay Treasurer', 'treasurer@barangayeco.gov', '+63 912 345 6791', 1, 3),
('Pedro Garcia', 'Barangay Kagawad', 'kagawad1@barangayeco.gov', '+63 912 345 6792', 1, 4);

-- Sample announcements
INSERT INTO announcements (title, content, type, priority, barangay_id) VALUES
('Monthly Community Cleanup Drive', 'Join us this Saturday for our monthly cleanup drive. Let\'s keep our barangay clean and green!', 'general', 'medium', 1),
('Air Quality Alert', 'Air quality index has reached moderate levels. Residents are advised to limit outdoor activities.', 'eco_alert', 'high', 1),
('New Recycling Program', 'We are launching a new recycling program. Separate your recyclables and help protect our environment.', 'general', 'medium', 1);

-- Sample environmental data
INSERT INTO environmental_data (type, value, unit, location, measurement_date, barangay_id) VALUES
('air_quality', 85.50, 'AQI', 'Central Park', CURDATE(), 1),
('waste_collection', 1200.00, 'kg', 'Barangay Hall', CURDATE(), 1),
('water_quality', 92.30, 'pH', 'Main River', CURDATE(), 1);
