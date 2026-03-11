-- Create Users table with password column and seed admin + stocker
CREATE TABLE IF NOT EXISTS users (
      user_id INT AUTO_INCREMENT PRIMARY KEY,
          username VARCHAR(50) NOT NULL UNIQUE,
              password VARCHAR(255) NOT NULL,
                  full_name VARCHAR(100) NOT NULL,
                      role VARCHAR(50) DEFAULT 'User',
                          date_created DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed two users (passwords hashed with SHA2)
INSERT INTO users (username, password, full_name, role)
VALUES
  ('admin', SHA2('admin123',256), 'Administrator', 'Admin'),
    ('stocker', SHA2('stocker123',256), 'Inventory Stocker', 'Stocker')
    ON DUPLICATE KEY UPDATE username=VALUES(username);