-- Nishtha Global — MySQL / MariaDB schema. Run via `php database/install.php` (or import in phpMyAdmin).

CREATE TABLE IF NOT EXISTS admin_users (
  id CHAR(36) NOT NULL PRIMARY KEY,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- role: pending | member | admin   (no row = pending)
CREATE TABLE IF NOT EXISTS user_roles (
  id CHAR(36) NOT NULL PRIMARY KEY,
  user_id CHAR(36) NOT NULL UNIQUE,
  role VARCHAR(20) NOT NULL DEFAULT 'member',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_roles_user FOREIGN KEY (user_id) REFERENCES admin_users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS site_settings (
  id INT NOT NULL PRIMARY KEY,
  ga_measurement_id VARCHAR(100) NULL,
  ga_enabled TINYINT(1) NOT NULL DEFAULT 0,
  clarity_project_id VARCHAR(100) NULL,
  clarity_enabled TINYINT(1) NOT NULL DEFAULT 0,
  gtm_container_id VARCHAR(100) NULL,
  gtm_enabled TINYINT(1) NOT NULL DEFAULT 0,
  google_site_verification VARCHAR(255) NULL,
  bing_site_verification VARCHAR(255) NULL,
  cookie_consent_enabled TINYINT(1) NOT NULL DEFAULT 1,
  recaptcha_enabled TINYINT(1) NOT NULL DEFAULT 0,
  recaptcha_site_key VARCHAR(255) NULL,
  recaptcha_secret_key VARCHAR(255) NULL,
  website_content LONGTEXT NULL,
  admin_preferences LONGTEXT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_categories (
  id CHAR(36) NOT NULL PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  slug VARCHAR(255) NOT NULL UNIQUE,
  description TEXT NULL,
  short_description TEXT NULL,
  image_url VARCHAR(1000) NULL,
  features LONGTEXT NULL,
  benefits LONGTEXT NULL,
  applications LONGTEXT NULL,
  industries LONGTEXT NULL,
  sections LONGTEXT NULL,
  draft_sections LONGTEXT NULL,
  menu_label VARCHAR(255) NULL,
  menu_href VARCHAR(500) NULL,
  menu_visible TINYINT(1) NOT NULL DEFAULT 1,
  meta_title VARCHAR(500) NULL,
  meta_description TEXT NULL,
  canonical_url VARCHAR(1000) NULL,
  og_title VARCHAR(500) NULL,
  og_description TEXT NULL,
  og_image VARCHAR(1000) NULL,
  focus_keyword VARCHAR(255) NULL,
  schema_type VARCHAR(100) NOT NULL DEFAULT 'CollectionPage',
  robots_index TINYINT(1) NOT NULL DEFAULT 1,
  robots_follow TINYINT(1) NOT NULL DEFAULT 1,
  published TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_types (
  id CHAR(36) NOT NULL PRIMARY KEY,
  category_id CHAR(36) NOT NULL,
  name VARCHAR(255) NOT NULL,
  slug VARCHAR(255) NOT NULL,
  description TEXT NULL,
  short_description TEXT NULL,
  technical_overview TEXT NULL,
  image_url VARCHAR(1000) NULL,
  gallery LONGTEXT NULL,
  features LONGTEXT NULL,
  benefits LONGTEXT NULL,
  applications LONGTEXT NULL,
  industries LONGTEXT NULL,
  materials LONGTEXT NULL,
  specifications LONGTEXT NULL,
  standards LONGTEXT NULL,
  sections LONGTEXT NULL,
  draft_sections LONGTEXT NULL,
  menu_label VARCHAR(255) NULL,
  menu_group VARCHAR(255) NULL,
  menu_href VARCHAR(500) NULL,
  menu_visible TINYINT(1) NOT NULL DEFAULT 1,
  meta_title VARCHAR(500) NULL,
  meta_description TEXT NULL,
  canonical_url VARCHAR(1000) NULL,
  og_title VARCHAR(500) NULL,
  og_description TEXT NULL,
  og_image VARCHAR(1000) NULL,
  focus_keyword VARCHAR(255) NULL,
  schema_type VARCHAR(100) NOT NULL DEFAULT 'Product',
  robots_index TINYINT(1) NOT NULL DEFAULT 1,
  robots_follow TINYINT(1) NOT NULL DEFAULT 1,
  published TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_type_slug (category_id, slug),
  CONSTRAINT fk_type_cat FOREIGN KEY (category_id) REFERENCES product_categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_variants (
  id CHAR(36) NOT NULL PRIMARY KEY,
  product_type_id CHAR(36) NOT NULL,
  name VARCHAR(255) NOT NULL,
  slug VARCHAR(255) NOT NULL,
  description TEXT NULL,
  short_description TEXT NULL,
  main_image_url VARCHAR(1000) NULL,
  highlights LONGTEXT NULL,
  features LONGTEXT NULL,
  benefits LONGTEXT NULL,
  applications LONGTEXT NULL,
  industries LONGTEXT NULL,
  materials LONGTEXT NULL,
  specifications LONGTEXT NULL,
  standards LONGTEXT NULL,
  meta_title VARCHAR(500) NULL,
  meta_description TEXT NULL,
  canonical_url VARCHAR(1000) NULL,
  og_title VARCHAR(500) NULL,
  og_description TEXT NULL,
  og_image VARCHAR(1000) NULL,
  focus_keyword VARCHAR(255) NULL,
  schema_type VARCHAR(100) NOT NULL DEFAULT 'Product',
  robots_index TINYINT(1) NOT NULL DEFAULT 1,
  robots_follow TINYINT(1) NOT NULL DEFAULT 1,
  published TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_variant_slug (product_type_id, slug),
  CONSTRAINT fk_variant_type FOREIGN KEY (product_type_id) REFERENCES product_types(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS content_faqs (
  id CHAR(36) NOT NULL PRIMARY KEY,
  owner_type VARCHAR(30) NOT NULL,
  owner_id CHAR(36) NOT NULL,
  question TEXT NOT NULL,
  answer TEXT NOT NULL,
  published TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_faq_owner (owner_type, owner_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS content_drafts (
  owner_type VARCHAR(30) NOT NULL,
  owner_id CHAR(36) NOT NULL,
  payload LONGTEXT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (owner_type, owner_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS related_products (
  id CHAR(36) NOT NULL PRIMARY KEY,
  variant_id CHAR(36) NOT NULL,
  related_variant_id CHAR(36) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS media_library (
  id CHAR(36) NOT NULL PRIMARY KEY,
  storage_path VARCHAR(500) NOT NULL,
  public_url VARCHAR(1000) NOT NULL,
  file_name VARCHAR(500) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  file_size BIGINT NOT NULL DEFAULT 0,
  title VARCHAR(500) NULL,
  alt_text VARCHAR(500) NULL,
  description TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_media (
  id CHAR(36) NOT NULL PRIMARY KEY,
  variant_id CHAR(36) NOT NULL,
  media_id CHAR(36) NOT NULL,
  media_role VARCHAR(30) NOT NULL DEFAULT 'gallery',
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_documents (
  id CHAR(36) NOT NULL PRIMARY KEY,
  variant_id CHAR(36) NOT NULL,
  media_id CHAR(36) NOT NULL,
  label VARCHAR(255) NOT NULL,
  document_type VARCHAR(50) NOT NULL DEFAULT 'datasheet',
  published TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS blog_categories (
  id CHAR(36) NOT NULL PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  slug VARCHAR(255) NOT NULL UNIQUE,
  description TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS blog_tags (
  id CHAR(36) NOT NULL PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  slug VARCHAR(255) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS blog_posts (
  id CHAR(36) NOT NULL PRIMARY KEY,
  title VARCHAR(500) NOT NULL,
  slug VARCHAR(255) NOT NULL UNIQUE,
  excerpt TEXT NULL,
  content LONGTEXT NOT NULL,
  content_format VARCHAR(20) NOT NULL DEFAULT 'html',
  content_blocks LONGTEXT NULL,
  cover_image VARCHAR(1000) NULL,
  gallery LONGTEXT NULL,
  author_name VARCHAR(255) NULL,
  category_id CHAR(36) NULL,
  tags LONGTEXT NULL,
  featured TINYINT(1) NOT NULL DEFAULT 0,
  published TINYINT(1) NOT NULL DEFAULT 0,
  published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  scheduled_at DATETIME NULL,
  meta_title VARCHAR(500) NULL,
  meta_description TEXT NULL,
  canonical_url VARCHAR(1000) NULL,
  og_title VARCHAR(500) NULL,
  og_description TEXT NULL,
  og_image VARCHAR(1000) NULL,
  focus_keyword VARCHAR(255) NULL,
  schema_type VARCHAR(100) NOT NULL DEFAULT 'BlogPosting',
  robots_index TINYINT(1) NOT NULL DEFAULT 1,
  robots_follow TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS page_seo (
  path VARCHAR(255) NOT NULL PRIMARY KEY,
  meta_title VARCHAR(500) NULL,
  meta_description TEXT NULL,
  keywords TEXT NULL,
  og_title VARCHAR(500) NULL,
  og_description TEXT NULL,
  og_image VARCHAR(1000) NULL,
  canonical_url VARCHAR(1000) NULL,
  focus_keyword VARCHAR(255) NULL,
  schema_type VARCHAR(100) NOT NULL DEFAULT 'WebPage',
  noindex TINYINT(1) NOT NULL DEFAULT 0,
  robots_follow TINYINT(1) NOT NULL DEFAULT 1,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS slug_redirects (
  id CHAR(36) NOT NULL PRIMARY KEY,
  old_path VARCHAR(255) NOT NULL UNIQUE,
  new_path VARCHAR(500) NOT NULL,
  status_code INT NOT NULL DEFAULT 301,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS leads (
  id CHAR(36) NOT NULL PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  company VARCHAR(500) NULL,
  phone VARCHAR(60) NULL,
  email VARCHAR(255) NULL,
  country VARCHAR(100) NULL,
  product_interest VARCHAR(500) NULL,
  quantity VARCHAR(100) NULL,
  message TEXT NULL,
  attachment_url VARCHAR(1000) NULL,
  source_page VARCHAR(500) NULL,
  referrer VARCHAR(500) NULL,
  utm_source VARCHAR(500) NULL,
  utm_medium VARCHAR(500) NULL,
  utm_campaign VARCHAR(500) NULL,
  ip VARCHAR(64) NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'new',
  viewed_at DATETIME NULL,
  status_changed_at DATETIME NULL,
  follow_up_at DATE NULL,
  deal_value DECIMAL(14,2) NULL,
  deal_currency CHAR(3) NULL,
  lost_reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_leads_created (created_at),
  KEY idx_leads_phone (phone),
  KEY idx_leads_status (status)
) ENGINE=InnoDB;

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
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tracked_events (
  id CHAR(36) NOT NULL PRIMARY KEY,
  event_type VARCHAR(60) NOT NULL,
  label VARCHAR(500) NULL,
  page_path VARCHAR(500) NULL,
  referrer VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_events_created (created_at)
) ENGINE=InnoDB;
