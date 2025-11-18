PRAGMA foreign_keys=OFF;
BEGIN TRANSACTION;
CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            is_admin BOOLEAN DEFAULT 0,
            join_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
INSERT INTO users VALUES(1,'admin','admin@example.com','$2y$10$VfL22maFAbGuppvw2kKfvuGBVY9zso0dvz4t3YiGgQhwKg09BwuIe',1,'2025-11-14 16:06:59','2025-11-14 16:06:59');
INSERT INTO users VALUES(2,'lemon','3615612914@qq.com','$2y$10$/nyVJT6L85mNIwXmu3YumerkbW/8HfJLbVc98tUbQuqecpmOMwRf.',0,'2025-11-14 16:06:59','2025-11-14 16:06:59');
DELETE FROM sqlite_sequence;
INSERT INTO sqlite_sequence VALUES('users',2);
COMMIT;
