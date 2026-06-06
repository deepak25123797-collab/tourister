-- ============================================================================
-- TOURISTER DATABASE - Complete Setup
-- ============================================================================

-- Drop and recreate database
DROP DATABASE IF EXISTS tourister_db;
CREATE DATABASE tourister_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tourister_db;

-- ============================================================================
-- TABLE 1: USERS (Regular website users)
-- ============================================================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(15),
    address VARCHAR(255),
    profile_image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    INDEX idx_email (email),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE 2: ADMIN (Admin panel users)
-- ============================================================================
CREATE TABLE admin (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(100) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'superadmin') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE 3: CATEGORIES (Destination categories)
-- ============================================================================
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE 4: DESTINATIONS (Main tourist destinations)
-- ============================================================================
CREATE TABLE destinations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    category_id INT NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(255) NOT NULL,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    contact_email VARCHAR(100),
    contact_phone VARCHAR(15),
    featured_image VARCHAR(255),
    rating DECIMAL(3, 2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    CONSTRAINT fk_destinations_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    INDEX idx_category_id (category_id),
    INDEX idx_name (name),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE 5: DESTINATION_IMAGES (Multiple images per destination)
-- ============================================================================
CREATE TABLE destination_images (
    id INT PRIMARY KEY AUTO_INCREMENT,
    destination_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_dest_images_destination FOREIGN KEY (destination_id) REFERENCES destinations(id) ON DELETE CASCADE,
    INDEX idx_destination_id (destination_id)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE 6: GUIDES (Tour guides for destinations)
-- ============================================================================
CREATE TABLE guides (
    id INT PRIMARY KEY AUTO_INCREMENT,
    destination_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(50),
    email VARCHAR(150),
    languages VARCHAR(255),
    price DECIMAL(10,2),
    bio TEXT,
    photo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_guides_destination FOREIGN KEY (destination_id) REFERENCES destinations(id) ON DELETE CASCADE,
    INDEX idx_destination_id (destination_id),
    INDEX idx_email (email)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE 7: REVIEWS (User reviews and ratings)
-- ============================================================================
CREATE TABLE reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    destination_id INT NOT NULL,
    user_id INT NOT NULL,
    rating INT NOT NULL,
    review_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_approved BOOLEAN DEFAULT TRUE,
    CONSTRAINT fk_reviews_destination FOREIGN KEY (destination_id) REFERENCES destinations(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_review (destination_id, user_id),
    INDEX idx_destination_id (destination_id),
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE 8: FAVOURITES (User favorite destinations)
-- ============================================================================
CREATE TABLE favourites (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    destination_id INT NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_favourites_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_favourites_destination FOREIGN KEY (destination_id) REFERENCES destinations(id) ON DELETE CASCADE,
    UNIQUE KEY unique_favourite (user_id, destination_id),
    INDEX idx_user_id (user_id),
    INDEX idx_destination_id (destination_id)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE 9: BOOKINGS (Guide booking requests)
-- ============================================================================
CREATE TABLE bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    guide_id INT NOT NULL,
    destination_id INT NOT NULL,
    user_id INT,
    user_name VARCHAR(100) NOT NULL,
    user_email VARCHAR(100) NOT NULL,
    message TEXT,
    status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_guide FOREIGN KEY (guide_id) REFERENCES guides(id) ON DELETE CASCADE,
    CONSTRAINT fk_bookings_destination FOREIGN KEY (destination_id) REFERENCES destinations(id) ON DELETE CASCADE,
    CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_guide_id (guide_id),
    INDEX idx_status (status)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ============================================================================
-- INSERT DEFAULT DATA
-- ============================================================================

-- Insert default admin user
-- Username: admin
-- Password: admin123 (bcrypt hash)
INSERT INTO admin (username, email, password, role, is_active) VALUES 
('admin', 'admin@tourister.com', '$2y$10$pWrbsTEDTsYn/FmVLCwHBOtXXvj6AFPmmEj.dgUQbPd1qLuiw9Hpu', 'superadmin', 1);

-- Insert sample categories
INSERT INTO categories (name, description) VALUES
('Beach', 'Beautiful coastal destinations with pristine beaches and crystal clear waters'),
('Mountain', 'Scenic mountain destinations for trekking and adventure enthusiasts'),
('Historical', 'Places with rich historical significance and cultural heritage'),
('Adventure', 'Action-packed adventure locations for thrill seekers'),
('Cultural', 'Culturally rich destinations showcasing local traditions and arts');

-- Insert current users
INSERT INTO users (id, name, email, password, phone, address, profile_image, is_active) VALUES (2, 'ayush yogi', 'cdfvygdf@gmail.com', '$2y$10$GTWZpMDg4DYeXK9d4hNJSuZlOtv1w820JHEknBqnc3yFwR/IrkDfC', NULL, NULL, NULL, 1);
INSERT INTO users (id, name, email, password, phone, address, profile_image, is_active) VALUES (3, 'Deepak Bhandari', 'fakokok143@canvect.com', '$2y$10$X7AIJ9VRRVL7vBEJyR3feO0Uj7b96tBsmbj/IzWvf5twEQf2Iy/SS', NULL, NULL, NULL, 1);

-- Insert current destinations
INSERT INTO destinations (id, name, category_id, description, location, latitude, longitude, contact_email, contact_phone, featured_image, rating, is_active) VALUES (2, 'Everest Base Camp', 2, 'The Everest Base Camp Trek is a world-famous trekking route offering breathtaking Himalayan views, Sherpa culture, and a once-in-a-lifetime adventure to the base of Mount Everest.', 'Solukhumbu, Nepal', NULL, NULL, 'info@everesttreks.com', '+977 9845678901', 'dest_2_1769092851.png', 0, 1);
INSERT INTO destinations (id, name, category_id, description, location, latitude, longitude, contact_email, contact_phone, featured_image, rating, is_active) VALUES (6, 'Pokhara Lakeside', 4, 'Pokhara Lakeside is one of NepalΓÇÖs most popular tourist destinations, known for its stunning views of the Annapurna range, serene Phewa Lake, and vibrant caf├⌐s. It is a hub for paragliding, boating, trekking, and relaxation.', 'Pokhara, Nepal', NULL, NULL, 'info@pokharatourism.com', '+977 61 123456', 'dest_6_1769092323.png', 0, 1);
INSERT INTO destinations (id, name, category_id, description, location, latitude, longitude, contact_email, contact_phone, featured_image, rating, is_active) VALUES (7, 'Lumbini Sacred Garden', 5, 'Lumbini is the birthplace of Lord Buddha and a UNESCO World Heritage Site. The area is peaceful and spiritual, featuring monasteries built by different countries and the sacred Maya Devi Temple.', 'Lumbini, Rupandehi, Nepal', NULL, NULL, 'info@lumbinitourism.org', '+977 71 456789', 'dest_7_1769092765.png', 0, 1);
INSERT INTO destinations (id, name, category_id, description, location, latitude, longitude, contact_email, contact_phone, featured_image, rating, is_active) VALUES (8, 'Bhaktapur Durbar Square', 3, 'Bhaktapur Durbar Square is a well-preserved ancient royal palace complex showcasing traditional Newari architecture, temples, courtyards, and rich cultural heritage. It is a living museum of medieval Nepal.', 'Bhaktapur, Nepal', NULL, NULL, 'info@bhaktapurtourism.com', '+977 1 6612345', 'dest_8_1769089985.png', 0, 1);
INSERT INTO destinations (id, name, category_id, description, location, latitude, longitude, contact_email, contact_phone, featured_image, rating, is_active) VALUES (9, 'Chitwan National Park', 4, 'Chitwan National Park is NepalΓÇÖs first national park, famous for jungle safaris, one-horned rhinoceros, Bengal tigers, elephant rides, and bird watching activities.', 'Chitwan, Nepal', NULL, NULL, 'info@chitwannationalpark.gov.np', '+977 56 789012', 'dest_9_1769089774.jpg', 0, 1);



-- Insert current bookings
INSERT INTO bookings (id, guide_id, destination_id, user_name, user_email, message, status, created_at, updated_at) VALUES (1, 7, 9, 'ayush yogi', 'cdfvygdf@gmail.com', NULL, 'cancelled', '2026-01-22 05:05:45', '2026-01-22 06:50:40');
INSERT INTO bookings (id, guide_id, destination_id, user_name, user_email, message, status, created_at, updated_at) VALUES (2, 7, 9, 'Deepak Bhandari', 'fakokok143@canvect.com', NULL, 'confirmed', '2026-01-22 06:49:15', '2026-01-22 06:49:53');

