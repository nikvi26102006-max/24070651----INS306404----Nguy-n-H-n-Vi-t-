-- Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 10 - Contact Manager | Date: 2026-12-06

CREATE DATABASE IF NOT EXISTS contact_manager
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE contact_manager;

CREATE TABLE IF NOT EXISTS contacts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE,
    phone VARCHAR(20),
    group_name VARCHAR(50) DEFAULT 'General',
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO contacts (name, email, phone, group_name, notes) VALUES
    ('Emily Carter', 'emily.carter@example.com', '(555) 234-5678', 'Family', 'Older sister living in Seattle. Birthday is on March 14.'),
    ('Marcus Johnson', 'marcus.johnson@example.com', '(555) 345-6789', 'Work', 'Senior backend engineer on the platform team.'),
    ('Sophia Patel', 'sophia.patel@example.com', '(555) 456-7890', 'Friends', 'College roommate and weekend hiking partner.'),
    ('Daniel Kim', 'daniel.kim@example.com', '(555) 567-8901', 'General', 'Local apartment property manager for lease inquiries.'),
    ('Olivia Martinez', 'olivia.martinez@example.com', '(555) 678-9012', 'Other', 'Freelance graphic designer recommended by Marcus.'),
    ('Liam Brooks', 'liam.brooks@example.com', '(555) 789-0123', 'Work', 'Project coordinator for Q4 client deliverables.');
