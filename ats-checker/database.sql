CREATE DATABASE IF NOT EXISTS ats_scanner;
USE ats_scanner;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    credits INT DEFAULT 5,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Keywords library (pre-loaded common skills)
CREATE TABLE skill_keywords (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category VARCHAR(50),
    keyword VARCHAR(100) UNIQUE
);

-- Insert common skills
INSERT INTO skill_keywords (category, keyword) VALUES
('programming', 'python'), ('programming', 'javascript'), ('programming', 'java'),
('programming', 'c++'), ('programming', 'c#'), ('programming', 'php'),
('programming', 'ruby'), ('programming', 'swift'), ('programming', 'kotlin'),
('web', 'react'), ('web', 'angular'), ('web', 'vue'), ('web', 'node.js'),
('web', 'html'), ('web', 'css'), ('web', 'html5'), ('web', 'css3'),
('database', 'mysql'), ('database', 'postgresql'), ('database', 'mongodb'),
('database', 'oracle'), ('database', 'sql server'), ('database', 'firebase'),
('cloud', 'aws'), ('cloud', 'azure'), ('cloud', 'gcp'), ('cloud', 'docker'),
('cloud', 'kubernetes'), ('cloud', 'jenkins'), ('cloud', 'terraform'),
('soft_skills', 'leadership'), ('soft_skills', 'communication'), 
('soft_skills', 'teamwork'), ('soft_skills', 'problem solving'),
('soft_skills', 'critical thinking'), ('soft_skills', 'time management'),
('education', 'bachelor'), ('education', 'master'), ('education', 'phd'),
('education', 'b.sc'), ('education', 'm.sc'), ('education', 'b.tech'),
('experience', 'agile'), ('experience', 'scrum'), ('experience', 'project management'),
('experience', 'product management'), ('experience', 'data analysis');

-- Scan history
CREATE TABLE scans (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    resume_text TEXT,
    job_description TEXT,
    ats_score INT,
    matched_keywords TEXT,
    missing_keywords TEXT,
    suggestions TEXT,
    scanned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);