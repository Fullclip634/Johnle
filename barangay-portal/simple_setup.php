<?php
// Simple database setup
try {
    // Connect without database
    $pdo = new PDO("mysql:host=localhost;charset=utf8mb4", 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS barangay_eco_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database created\n";

    // Use database
    $pdo->exec("USE barangay_eco_portal");

    // Create tables
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS barangays (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            description TEXT,
            contact_number VARCHAR(20),
            email VARCHAR(255),
            address TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    echo "Barangays table created\n";

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS residents (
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
        )
    ");
    echo "Residents table created\n";

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS requests (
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
        )
    ");
    echo "Requests table created\n";

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS announcements (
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
        )
    ");
    echo "Announcements table created\n";

    // Insert sample data
    $pdo->exec("
        INSERT IGNORE INTO barangays (id, name, description, contact_number, email, address) VALUES
        (1, 'Barangay Eco-District', 'A sustainable and eco-friendly barangay committed to environmental protection and community development.', '+63 2 123 4567', 'info@barangayeco.gov', '123 Green Street, Eco City, Philippines')
    ");
    echo "Sample barangay inserted\n";

    $pdo->exec("
        INSERT IGNORE INTO announcements (title, content, type, priority, barangay_id) VALUES
        ('Welcome to Barangay Eco-Portal', 'Our new digital portal is now live! Access services, stay informed, and participate in community activities online.', 'general', 'medium', 1),
        ('Monthly Community Cleanup', 'Join us this Saturday for our monthly cleanup drive. Let\'s keep our barangay clean and green!', 'general', 'medium', 1)
    ");
    echo "Sample announcements inserted\n";

    echo "Setup completed successfully!\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
