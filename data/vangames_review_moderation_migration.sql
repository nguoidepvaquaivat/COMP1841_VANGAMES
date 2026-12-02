-- Admin review moderation: reviews marked hidden are not shown publicly.
ALTER TABLE review
    ADD COLUMN is_hidden TINYINT(1) NOT NULL DEFAULT 0 AFTER review_text,
    ADD INDEX idx_review_visibility (is_hidden, created_at);
