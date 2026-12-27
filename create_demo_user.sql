-- Create a demo user for TSFlix
-- Role: member
-- Username: demo_user
-- Password: password123
-- You can run this in phpMyAdmin

INSERT IGNORE INTO `users` (`username`, `email`, `password`, `role`, `full_name`, `balance`, `is_active`, `referral_code`) 
VALUES ('demo_user', 'demo@tsflix.net', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member', 'Demo User', 1000.00, 1, 'DEMO2026');

-- Password is 'password' (hashed with default bcrypt)
