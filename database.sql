-- ============================================
--  FreelanceHub - Mini Fiverr Clone
--  Database Schema
-- ============================================

CREATE DATABASE IF NOT EXISTS freelance_marketplace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE freelance_marketplace;

-- ============================================
-- USERS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    email       VARCHAR(100) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,              -- bcrypt hashed
    full_name   VARCHAR(100) NOT NULL,
    bio         TEXT         DEFAULT NULL,
    skills      VARCHAR(255) DEFAULT NULL,
    location    VARCHAR(100) DEFAULT NULL,
    avatar      VARCHAR(255) DEFAULT 'default.png',
    role        ENUM('buyer','seller','both') DEFAULT 'both',
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- CATEGORIES TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    icon        VARCHAR(50)  DEFAULT '💼',
    slug        VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- Seed categories
INSERT INTO categories (name, icon, slug) VALUES
('Web Development',   '💻', 'web-development'),
('Graphic Design',    '🎨', 'graphic-design'),
('Writing & Content', '✍️', 'writing-content'),
('Digital Marketing', '📣', 'digital-marketing'),
('Video & Animation', '🎬', 'video-animation'),
('Music & Audio',     '🎵', 'music-audio'),
('Programming & Tech','⚙️', 'programming-tech'),
('Business',          '📊', 'business');

-- ============================================
-- SERVICES TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS services (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT          NOT NULL,
    category_id  INT          DEFAULT 1,
    title        VARCHAR(200) NOT NULL,
    description  TEXT         NOT NULL,
    price        DECIMAL(10,2) NOT NULL,
    delivery_days INT         DEFAULT 3,
    image        VARCHAR(255) DEFAULT 'default_service.png',
    status       ENUM('active','inactive') DEFAULT 'active',
    views        INT          DEFAULT 0,
    created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================
-- MESSAGES TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS messages (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT  NOT NULL,
    receiver_id INT  NOT NULL,
    service_id  INT  DEFAULT NULL,            -- optional: tied to a service
    subject     VARCHAR(255) DEFAULT 'New Message',
    message     TEXT NOT NULL,
    is_read     TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id)  REFERENCES services(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================
-- ORDERS TABLE  (Bonus feature)
-- ============================================
CREATE TABLE IF NOT EXISTS orders (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    service_id  INT NOT NULL,
    buyer_id    INT NOT NULL,
    seller_id   INT NOT NULL,
    price       DECIMAL(10,2) NOT NULL,
    status      ENUM('pending','in_progress','completed','cancelled') DEFAULT 'pending',
    note        TEXT DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
    FOREIGN KEY (buyer_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (seller_id)  REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- REVIEWS TABLE  (Bonus feature)
-- ============================================
CREATE TABLE IF NOT EXISTS reviews (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    service_id  INT NOT NULL,
    reviewer_id INT NOT NULL,
    rating      TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment     TEXT DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id)   REFERENCES services(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewer_id)  REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- SAMPLE DATA (for testing)
-- Password for all sample users: password123
-- ============================================
INSERT INTO users (username, email, password, full_name, bio, skills, location, role) VALUES
('john_dev',  'john@example.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Developer'
, 'Full-stack developer with 5 years experience.', 'PHP, JavaScript, MySQL', 'New York, USA', 'seller'),
('sara_design','sara@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sara Designer',   'Creative graphic designer & branding expert.',   'Photoshop, Figma, Illustrator', 'London, UK', 'seller'),
('mike_buyer', 'mike@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mike Buyer',      'Entrepreneur looking for talented freelancers.',  'Project Management', 'Toronto, CA', 'buyer');

INSERT INTO services (user_id, category_id, title, description, price, delivery_days, status) VALUES
(1, 1, 'I will build a responsive PHP & MySQL website',         'Professional, clean, and fully functional PHP/MySQL website with admin panel, user auth, and modern UI. Includes 5 pages, contact form, and SEO basics.',             149.99, 7,  'active'),
(1, 7, 'I will create a REST API with PHP',                     'Build a secure and scalable REST API using Core PHP with JWT authentication, CRUD operations, and full documentation.',                                                   99.99,  5,  'active'),
(2, 2, 'I will design a stunning logo for your brand',          'Unique, modern logo design with unlimited revisions. Delivered in PNG, SVG, and PDF. Perfect for startups and small businesses.',                                         49.99,  3,  'active'),
(2, 2, 'I will create a complete brand identity package',       'Full branding kit including logo, color palette, typography, business card, and letterhead. Files delivered in all major formats.',                                       199.99, 10, 'active'),
(1, 1, 'I will fix bugs in your PHP or JavaScript code',        'Fast and reliable bug fixing for PHP, JS, HTML, CSS. Send me your code and I will identify and fix the issues with clear explanation.',                                   29.99,  2,  'active'),
(2, 3, 'I will write SEO-optimized blog posts',                 '1000-word SEO-friendly blog articles with keyword research, engaging content, and meta description. Topics: Tech, Business, Lifestyle.',                                  19.99,  2,  'active');

INSERT INTO reviews (service_id, reviewer_id, rating, comment) VALUES
(1, 3, 5, 'Excellent work! John delivered the project on time and exceeded expectations.'),
(3, 3, 5, 'Sara created a beautiful logo. Very professional and creative!'),
(2, 3, 4, 'Great API, well documented. Would hire again.');
