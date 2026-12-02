-- ============================================================================
-- sqli-lab : Initialisation de la base de données pédagogique (données fictives)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS sqli_lab
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE sqli_lab;

-- 1. Table students (Activités 1, 2, 3, 6)
DROP TABLE IF EXISTS students;
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    department VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

INSERT INTO students (name, email, department) VALUES
('Ahmed Benali', 'ahmed@example.test', 'Cybersecurity'),
('Sara Mansouri', 'sara@example.test', 'Software Engineering'),
('Yacine Bouziane', 'yacine@example.test', 'Cybersecurity'),
('Lina Khelifi', 'lina@example.test', 'Data Science'),
('Omar Haddad', 'omar@example.test', 'Network Security');

-- 2. Table users (Activité 4 : Authentification - comptes fictifs uniquement)
-- Note pédagogique :
-- - password_plain est conservé uniquement pour illustrer le mode vulnérable de l'Activité 4.
-- - password_hash contient le condensat sécurisé bcrypt généré par password_hash().
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    password_plain VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(40) NOT NULL DEFAULT 'student'
) ENGINE=InnoDB;

-- Mots de passe fictifs :
-- admin  -> Admin@Lab2026!
-- alice  -> AlicePass123!
-- bob    -> BobPass456!
INSERT INTO users (username, password_plain, password_hash, role) VALUES
('admin', 'Admin@Lab2026!', '$2y$12$GY08PXwvRHqsRxxOQYyrIOm5drZE51NrrKBAMMb9s4DKmIhMnv7bW', 'administrator'),
('alice', 'AlicePass123!', '$2y$12$9uuTkSOLQQfyP/Ls36If9uy6VfvgArOxAP1HkoqQkape1X./.vgpe', 'student'),
('bob', 'BobPass456!', '$2y$12$2d4vAnlUDFT7y4a1DZpQd.cjRFQkf3u3iEg0kq3PVVcBvRvHuhc66', 'student');

-- 3. Table products (Activités 5, 7, 8, 9)
DROP TABLE IF EXISTS products;
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    in_stock TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

INSERT INTO products (category_id, name, price, in_stock) VALUES
(1, 'Clé matérielle FIDO2', 49.90, 1),
(1, 'Pare-feu de laboratoire', 299.00, 1),
(2, 'Guide Sécurité Web', 34.50, 1),
(2, 'Cahier Pentest PHP/MySQL', 28.00, 1),
(3, 'Sonde réseau USB', 89.00, 0),
(1, 'Module HSM éducatif', 195.00, 1);

-- 4. Table lab_secrets (cible fictive pour démonstration UNION contrôlée)
DROP TABLE IF EXISTS lab_secrets;
CREATE TABLE lab_secrets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(100) NOT NULL,
    secret_value VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

INSERT INTO lab_secrets (label, secret_value) VALUES
('FLAG_UNION_DEMO', 'FLAG{sqli_lab_fictif_union_ok}'),
('LAB_NOTICE', 'Donnees fictives uniquement - environnement isole');

-- Application du principe de moindre privilège pour l'utilisateur applicatif
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'lab_user'@'%';
GRANT SELECT ON sqli_lab.* TO 'lab_user'@'%';
FLUSH PRIVILEGES;
