-- Fictional demo data only. Import AFTER creating a user, then replace
-- owner_key 'u1' with that user's key. Never seed live credentials.
INSERT INTO naming_briefs (owner_key, industry, keywords, style, tone, length_pref, seed, source, created_at)
VALUES ('u1','food','fresh, urban','modern','friendly','any',0,'built-in generator',UTC_TIMESTAMP());
INSERT INTO settings (setting_key, setting_value) VALUES
 ('site_name','NameForge AI'), ('free_daily_limit','20'), ('premium_daily_limit','200')
ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value);
