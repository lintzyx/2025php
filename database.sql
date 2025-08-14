CREATE DATABASE IF NOT EXISTS portfolio DEFAULT CHARACTER SET utf8mb4;
USE portfolio;

CREATE TABLE IF NOT EXISTS works (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(100),
    description TEXT,
    image VARCHAR(255)
);

INSERT INTO works (title, description, image) VALUES
('範例作品1', '這是一個示範作品', 'backend/uploads/sample1.jpg'),
('範例作品2', '這是另一個作品', 'backend/uploads/sample2.jpg');
