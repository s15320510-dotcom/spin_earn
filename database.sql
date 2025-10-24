CREATE DATABASE spin_and_earn;

USE spin_and_earn;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    points INT DEFAULT 0,
    referral_code VARCHAR(10) UNIQUE NOT NULL,
    referred_by VARCHAR(10),
    reset_token VARCHAR(64),
    reset_token_expires DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Spins table
CREATE TABLE spins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    spins_used INT DEFAULT 0,
    last_spin_date DATE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Transactions table
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    transaction_type ENUM('spin_win', 'referral', 'withdrawal') NOT NULL,
    points_earned INT DEFAULT 0,
    points_deducted INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Withdrawals table
CREATE TABLE withdrawals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,Login to Your Account
Username or Email
gyanshiva09@gmail.com
Password
•••••••••
Login
Forgot Password?

Don't have an account? Register here
    upi_id VARCHAR(100) NOT NULL,
    points INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'completed', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Daily bonuses table
CREATE TABLE daily_bonuses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    points INT NOT NULL,
    claimed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Add index for performance
CREATE INDEX idx_daily_bonuses_user_date ON daily_bonuses (user_id, DATE(claimed_at));
CREATE INDEX idx_withdrawals_user_date ON withdrawals (user_id, DATE(created_at));