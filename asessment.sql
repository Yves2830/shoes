
-- ============================================
-- TABLE 1: people (Church Members)
-- ============================================
CREATE TABLE IF NOT EXISTS people (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    second_name VARCHAR(100) NOT NULL,
    location VARCHAR(255),
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- TABLE 2: attendance (Attendance Records)
-- ============================================
CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    person_id INT NOT NULL,
    present TINYINT DEFAULT 0,
    notes TEXT,
    submission_time DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (person_id) REFERENCES people(id) ON DELETE CASCADE
);

-- ============================================
-- TABLE 3: admins (Admin Users)
-- ============================================
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- TABLE 4: site_settings (Social & Media Settings)
-- ============================================
CREATE TABLE IF NOT EXISTS site_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- TABLE 5: church_gallery (Church Photo Gallery)
-- ============================================
CREATE TABLE IF NOT EXISTS church_gallery (
    id INT AUTO_INCREMENT PRIMARY KEY,
    image_path VARCHAR(255) NOT NULL,
    upload_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- TABLE 6: messages (Church Chat System)
-- ============================================
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_name VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- TABLE 7: videos (Video Gallery)
-- ============================================
CREATE TABLE IF NOT EXISTS videos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    file_path VARCHAR(255) NOT NULL,
    category ENUM('worship', 'sermon', 'choir', 'event', 'testimony', 'other') DEFAULT 'worship',
    uploaded_by VARCHAR(100),
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- Insert Default Data
-- ============================================

-- Default Admin Account (username: admin, password: admin123)
INSERT INTO admins (username, password) VALUES 
('admin', 'admin123'),
('YVES', '2830yves2006');

-- Default Site Settings (Social Media Links)
INSERT INTO site_settings (setting_key, setting_value) VALUES 
('hero_image', 'image.png'),
('instagram', '#'),
('facebook', '#'),
('youtube', 'https://www.youtube.com/hashtag/peace_tv_rwanda0789027003'),
('agape_video', ''),
('new_creation_video', '');

-- Sample Members (Optional)
INSERT INTO people (first_name, second_name, location, phone) VALUES 
('Jean', 'Paul', 'Kigali', '0788888888'),
('Marie', 'Claire', 'Musanze', '0788888889'),
('Pierre', 'Damien', 'Huye', '0788888890');

-- ============================================
-- Indexes for Better Performance
-- ============================================
CREATE INDEX idx_person_id ON attendance(person_id);
CREATE INDEX idx_submission_time ON attendance(submission_time);
CREATE INDEX idx_setting_key ON site_settings(setting_key);
CREATE INDEX idx_message_time ON messages(created_at);
CREATE INDEX idx_video_category ON videos(category);
CREATE INDEX idx_video_time ON videos(uploaded_at);

-- ============================================
-- END OF SQL
-- ============================================