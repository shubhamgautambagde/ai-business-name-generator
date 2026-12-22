# Migrations
schema.sql is the clean-install baseline. Add forward changes as
001_description.sql, 002_... and apply in order. Rollback = restore the
pre-migration backup (mysqldump) — never hand-edit production tables.
