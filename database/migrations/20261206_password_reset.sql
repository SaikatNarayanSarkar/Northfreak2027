CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    KEY idx_password_resets_user_id (user_id),
    KEY idx_password_resets_token_hash (token_hash)
) ENGINE=InnoDB;

UPDATE admins
SET username = 'saikatsarkar@northfreak.com',
    password_hash = '$2y$10$oVZT0VBAVPIYswK7g6ce/uc2ITbPFDqD.jzlEkMGmr/c/b.zoQlga'
WHERE id = 1;
