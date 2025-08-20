CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    profession VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20),
    password VARCHAR(255) NOT NULL
);
ALTER TABLE users ADD COLUMN mandal VARCHAR(100);



CREATE TABLE rdo_mandals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rdo_id INT NOT NULL,
    mandal_name VARCHAR(100) NOT NULL,
    FOREIGN KEY (rdo_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE cases (
    case_id INT AUTO_INCREMENT PRIMARY KEY,
    case_type VARCHAR(100) NOT NULL,
    case_number VARCHAR(50) NOT NULL,
    subject TEXT,
    court_no VARCHAR(50),
    cause_list VARCHAR(50),
    justice VARCHAR(100),
    advocate VARCHAR(100),
    pending_stage VARCHAR(100),
    last_pending_stage VARCHAR(100),
    current_stage VARCHAR(100),
    posting_date DATE,
    action_taken TEXT,
    remarks TEXT,
    jurisdiction VARCHAR(150),
    mandal VARCHAR(100) -- used for RDO mapping
);

CREATE TABLE petitioners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    address TEXT,
    FOREIGN KEY (case_id) REFERENCES cases(case_id) ON DELETE CASCADE
);

CREATE TABLE respondents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    profession VARCHAR(100),
    FOREIGN KEY (case_id) REFERENCES cases(case_id) ON DELETE CASCADE
);

CREATE TABLE case_updates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_id VARCHAR(50),
    field_name VARCHAR(100),
    old_value TEXT,
    new_value TEXT,
    updated_by INT, -- Foreign key to users table
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    -- Optional FK constraint
ALTER TABLE case_updates ADD CONSTRAINT fk_updated_by FOREIGN KEY (updated_by) REFERENCES users(id);

);
ALTER TABLE case_updates
ADD CONSTRAINT fk_case_id FOREIGN KEY (case_id) REFERENCES cases(case_id);

CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT,  -- NULL if it's a group message
    group_id INT,      -- NULL if it's a one-to-one message
    message TEXT NOT NULL,
    status ENUM('sent', 'delivered', 'seen') DEFAULT 'sent',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id),
    FOREIGN KEY (receiver_id) REFERENCES users(id)
);
ALTER TABLE messages ADD sent_at DATETIME DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE messages ADD is_read TINYINT(1) DEFAULT 0;
ALTER TABLE messages ADD COLUMN reply_to_id INT DEFAULT NULL;
