USE vangames;

ALTER TABLE contact_request
  ADD COLUMN IF NOT EXISTS user_id INT UNSIGNED NULL AFTER id,
  ADD COLUMN IF NOT EXISTS request_status ENUM('Pending', 'In Progress', 'Resolved', 'Rejected') NOT NULL DEFAULT 'Pending' AFTER delivery_status,
  ADD KEY IF NOT EXISTS idx_contact_user (user_id),
  ADD CONSTRAINT fk_contact_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;
