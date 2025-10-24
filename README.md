# Spin & Earn - Online Earning Platform

A complete PHP-based online earning platform with spin-to-win functionality, referral system, and point redemption.

## Features

1. **User Registration & Login System**
   - Secure password hashing
   - Session management

2. **Spin & Win Wheel**
   - Animated wheel with 10 segments (10-100 points)
   - Daily 10 free spins per user
   - Visual spinning animation

3. **Referral System**
   - Unique referral codes for each user
   - 20 points reward for each successful referral
   - Easy sharing of referral links

4. **Point Redemption**
   - Minimum withdrawal: 100 points
   - Point value: 1 point = ₹0.10
   - UPI-based withdrawal system

5. **Dashboard**
   - Real-time points display
   - Spins counter
   - Navigation between sections

## Installation

1. **Database Setup**
   - Create a MySQL database named `spin_and_earn`
   - Execute the SQL commands in `database.sql` to create tables

2. **Configuration**
   - Update database credentials in `config.php` if needed
   - Default settings:
     - DB Host: localhost
     - DB User: root
     - DB Pass: (empty)
     - DB Name: spin_and_earn

3. **Web Server**
   - Place all files in your web server directory
   - Ensure PHP and MySQL are properly configured

## How to Use

1. **Registration**
   - Visit `register.php` to create an account
   - Optionally enter a referral code during registration

2. **Login**
   - Visit `login.php` to access your account
   - Or go to `index.php` which will redirect appropriately

3. **Dashboard**
   - View your points and spins remaining
   - Click "Spin Wheel" to play
   - Use "Referral Program" to share your link
   - Use "Withdraw" to redeem points

## File Structure

- `index.php` - Main entry point
- `login.php` - User login page
- `register.php` - User registration page
- `dashboard.php` - Main user dashboard
- `config.php` - Database and site configuration
- `actions.php` - Backend processing for spins and withdrawals
- `database.sql` - Database schema
- `style.css` - Styling for all pages
- `script.js` - JavaScript for wheel animation
- `README.md` - This file

## Customization

You can easily customize:
- Point values in `config.php`
- Daily spins limit in `config.php`
- Referral rewards in `config.php`
- Minimum withdrawal points in `config.php`
- Colors and styling in `style.css`

## Security Features

- Password hashing with PHP's `password_hash()`
- Prepared statements to prevent SQL injection
- Session-based authentication
- Input validation and sanitization

## Support

For issues or questions, please check that:
1. Database connection settings are correct in `config.php`
2. All required PHP extensions are enabled (mysqli, session)
3. Web server has proper permissions for directory access