-- Lead pipeline: statuses, follow-ups, order value and an activity timeline.
-- Optional: the admin panel applies this automatically the first time it is opened.
ALTER TABLE leads
  ADD COLUMN viewed_at DATETIME NULL,
  ADD COLUMN status_changed_at DATETIME NULL,
  ADD COLUMN follow_up_at DATE NULL,
  ADD COLUMN deal_value DECIMAL(14,2) NULL,
  ADD COLUMN deal_currency CHAR(3) NULL,
  ADD COLUMN lost_reason VARCHAR(255) NULL,
  ADD INDEX idx_leads_status (status);

UPDATE leads SET status = 'converted' WHERE status = 'won';
UPDATE leads SET status = 'not_interested' WHERE status = 'lost';
UPDATE leads SET viewed_at = created_at WHERE status <> 'new';

CREATE TABLE IF NOT EXISTS lead_activity (
  id CHAR(36) NOT NULL PRIMARY KEY,
  lead_id CHAR(36) NOT NULL,
  kind VARCHAR(20) NOT NULL,
  status_from VARCHAR(30) NULL,
  status_to VARCHAR(30) NULL,
  note TEXT NULL,
  author VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_lead_activity_lead (lead_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
