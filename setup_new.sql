
DROP DATABASE IF EXISTS sprava_kurzu;
CREATE DATABASE sprava_kurzu CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sprava_kurzu;


CREATE TABLE lektori (
    id INT PRIMARY KEY AUTO_INCREMENT,
    jmeno VARCHAR(100) NOT NULL,
    specializace VARCHAR(150),
    email VARCHAR(100),
    telefon VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE kurzy (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nazev VARCHAR(200) NOT NULL,
    popis TEXT,
    lektor_id INT,
    datum_zacatku DATE NULL,
    datum_ukonceni DATE,
    kapacita INT DEFAULT 30,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lektor_id) REFERENCES lektori(id) ON DELETE SET NULL
);


CREATE TABLE kurzy_terminy (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kurz_id INT NOT NULL,
    datum DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kurz_id) REFERENCES kurzy(id) ON DELETE CASCADE,
    UNIQUE KEY unique_kurz_datum (kurz_id, datum)
);


CREATE TABLE studenti (
    id INT PRIMARY KEY AUTO_INCREMENT,
    jmeno VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    telefon VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE prihlasky (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    kurz_id INT NOT NULL,
    datum_prihlaseni TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES studenti(id) ON DELETE CASCADE,
    FOREIGN KEY (kurz_id) REFERENCES kurzy(id) ON DELETE CASCADE,
    UNIQUE KEY unique_student_kurz (student_id, kurz_id)
);

INSERT INTO lektori (jmeno, specializace, email) VALUES
('Jan Novák', 'Python, Web Development', 'jan@example.com'),
('Maria Svobodová', 'JavaScript, Frontend', 'maria@example.com'),
('Petr Kučera', 'Databáze, SQL', 'petr@example.com'),
('Eva Černá', 'Design, UI/UX', 'eva@example.com');

INSERT INTO kurzy (nazev, popis, lektor_id, datum_ukonceni, kapacita) VALUES
('Python pro začátečníky', 'Základy programování v Pythonu', 1, '2026-06-15', 25),
('JavaScript Mastery', 'Pokročilý JavaScript a ES6', 2, '2026-07-01', 20),
('SQL pro všechny', 'Naučte se pracovat s databázemi', 3, '2026-06-20', 30),
('Web Design Basics', 'Základy tvorby webů', 4, '2026-06-30', 15);


INSERT INTO kurzy_terminy (kurz_id, datum) VALUES
(1, '2026-05-01'),
(1, '2026-05-15'),
(2, '2026-05-05'),
(3, '2026-05-10'),
(4, '2026-05-20');

INSERT INTO studenti (jmeno, email) VALUES
('Lukáš Horák', 'lukas@example.com'),
('Zuzana Procházková', 'zuzana@example.com'),
('David Malik', 'david@example.com'),
('Martina Svobodová', 'martina@example.com');
