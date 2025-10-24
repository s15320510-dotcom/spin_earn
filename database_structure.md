# Database Structure

## Users Table
```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    points INT DEFAULT 0,
    referral_code VARCHAR(10) UNIQUE NOT NULL,
    referred_by VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

## Spins Table
```sql
CREATE TABLE spins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    spins_used INT DEFAULT 0,
    last_spin_date DATE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
```

## Transactions Table
```sql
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
```

## Withdrawals Table
```sql
CREATE TABLE withdrawals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    upi_id VARCHAR(100) NOT NULL,
    points INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'completed', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
```

## Entity Relationship Diagram

```mermaid
graph TD
    A[Users] --> B[Spins]
    A --> C[Transactions]
    A --> D[Withdrawals]
    
    A -- id --> B
    B -- user_id --> A
    
    A -- id --> C
    C -- user_id --> A
    
    A -- id --> D
    D -- user_id --> A
```