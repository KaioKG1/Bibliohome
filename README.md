You'll need to have xampp pre-installed in your pc.

First of all, install the files in this local --> C:\xampp\htdocs\BiblioHome\

Open the xampp panel control and starts Apache and MySQL (make sure they both will be green at services and having a number in PDIs)

Using MySQL Workbench, execute the .sql file. If it doesn't work, run the script at the end of this readme.

Once you have installed, make sure "conexao.php" will have the same user and password in MySQL and Xampp.
$host = 'localhost';
$dbname = 'bibliohome';
$user = 'root';
$pass = '';

When MySQL and xampp are both on, you go to your browser and paste this on your search bar "http://localhost/BiblioHome/"

Now, just create your own login and be happy :D


SQL script: 


CREATE DATABASE IF NOT EXISTS bibliohome
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE bibliohome;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    year INT NOT NULL,
    status ENUM('Quero Ler', 'Lendo', 'Lido') NOT NULL DEFAULT 'Quero Ler',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS user_achievements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    achievement_key VARCHAR(50) NOT NULL,
    unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_ach (user_id, achievement_key),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
