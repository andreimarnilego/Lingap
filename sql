CREATE TABLE users (
  id SERIAL PRIMARY KEY,
  fullname VARCHAR(100) NOT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL
);

ALTER TABLE users
  ADD COLUMN address VARCHAR(255),
  ADD COLUMN phone VARCHAR(20),
  ADD COLUMN id_photo VARCHAR(255),
  ADD COLUMN status VARCHAR(20) DEFAULT 'pending',
  ADD COLUMN deny_reason VARCHAR(50);

SELECT * FROM users;

UPDATE users SET status = 'approved' WHERE status = 'pending';

ALTER DATABASE brgy_link
RENAME TO lingap_db;

select * from users

CREATE TABLE distributions (
  id SERIAL PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  schedule TIMESTAMP NOT NULL,
  location VARCHAR(255) NOT NULL
);

CREATE TABLE stubs (
  id SERIAL PRIMARY KEY,
  user_id INT REFERENCES users(id),
  distribution_id INT REFERENCES distributions(id),
  code VARCHAR(20) UNIQUE NOT NULL,
  status VARCHAR(20) DEFAULT 'unclaimed',
  claimed_at TIMESTAMP
);

INSERT INTO distributions (title, schedule, location)
VALUES ('Typhoon Relief Pack', '2026-12-20 08:00', 'Brgy. San Roque Elementary School');

INSERT INTO stubs (user_id, distribution_id, code)
VALUES (1, 1, 'SR-0001');

CREATE TABLE feedback (
  id SERIAL PRIMARY KEY,
  user_id INT REFERENCES users(id),
  category VARCHAR(50) NOT NULL,
  message TEXT NOT NULL,
  reply TEXT,
  created_at TIMESTAMP DEFAULT NOW()
);

CREATE TABLE announcements (
  id SERIAL PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  body TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT NOW()
);

INSERT INTO announcements (title, body)
VALUES ('Relief Distribution Schedule', 'Relief packs will be distributed on December 20 at the Brgy. San Roque Elementary School. Please present your stub code.');

ALTER TABLE users ADD COLUMN profile_pic VARCHAR(255);

CREATE TABLE emergency_requests (
  id SERIAL PRIMARY KEY,
  user_id INT REFERENCES users(id),
  need_type VARCHAR(50) NOT NULL,
  urgency VARCHAR(20) NOT NULL,
  description TEXT NOT NULL,
  location VARCHAR(255) NOT NULL,
  contact VARCHAR(20) NOT NULL,
  status VARCHAR(20) DEFAULT 'pending',
  admin_note TEXT,
  created_at TIMESTAMP DEFAULT NOW()
);