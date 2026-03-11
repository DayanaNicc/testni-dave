-- Seed a test admin user (username: test, password: test)
INSERT INTO users (username, password, full_name, role)
VALUES ('test', SHA2('test',256), 'Test Admin', 'Admin')
ON DUPLICATE KEY UPDATE
  password = VALUES(password),
  full_name = VALUES(full_name),
  role = VALUES(role);
