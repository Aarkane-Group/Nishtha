-- Store the reCAPTCHA v2 secret key in the database so it can be managed from Admin -> Integrations.
-- Optional: the admin Integrations page adds this column automatically the first time it is opened.
ALTER TABLE site_settings ADD COLUMN recaptcha_secret_key VARCHAR(255) NULL AFTER recaptcha_site_key;
