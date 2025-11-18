PRAGMA foreign_keys=OFF;
BEGIN TRANSACTION;
CREATE TABLE messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            username VARCHAR(50) NOT NULL,
            content TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            ip_address VARCHAR(45)
        );
INSERT INTO messages VALUES(2,1,'admin','1234','2025-11-14 16:03:21','127.0.0.1');
INSERT INTO messages VALUES(3,3,'lemon','你好','2025-11-14 16:21:28','127.0.0.1');
INSERT INTO messages VALUES(4,6,'gjl','祝你天天开心，早点睡！','2025-11-14 16:41:35','127.0.0.1');
CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            email VARCHAR(100),
            is_admin BOOLEAN DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
INSERT INTO users VALUES(1,'admin','$2y$10$674mIxDN7.i75DcAHn4AvuRGgx0Mw5Jpj1o0sozpYpNRyDBlGdG2i','admin@example.com',1,'2025-11-14 15:51:20');
INSERT INTO users VALUES(2,'user','$2y$10$KHfxD8vjkYLZkA3tn0vvQeIkOiVPB3gSRbWNuXfayuLjtvu0e5kXO','user@example.com',0,'2025-11-14 15:51:20');
INSERT INTO users VALUES(3,'lemon','$2y$10$bSaSlHaD6Y5mqxNt0/bpF.8sXoLw8TVHH0SBxP0I8ZdWlLRz7FncS','3615612941@qq.com',0,'2025-11-14 16:21:02');
INSERT INTO users VALUES(4,'25300109','$2y$10$ZVBxbnh7Dw19uYoN1mDk6O4jZZhXrj7cWle/ARZJEuBOxgoL64jKe','1875464078@qq.com',0,'2025-11-14 16:37:21');
INSERT INTO users VALUES(5,'qaz','$2y$10$K69k8/mqfWBb2SG7ozOsKuc5Ltn5n/RYlPhH1gymn92/zOgQSDl2.','qaz@qq.com',0,'2025-11-14 16:39:37');
INSERT INTO users VALUES(6,'gjl','$2y$10$eyYrvNbyMajr6Bp6jnQEsOXbzTN0L6R9nKT2J/tt9i1kJ8Cb8zh.e','11@163.com',0,'2025-11-14 16:39:56');
DELETE FROM sqlite_sequence;
INSERT INTO sqlite_sequence VALUES('users',6);
INSERT INTO sqlite_sequence VALUES('messages',4);
COMMIT;
