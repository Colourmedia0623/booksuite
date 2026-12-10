#!/bin/bash
# Nightly database backups to Amazon S3.
# Install: copy to /usr/local/sbin/server-backup (root, 0750) and add deploy/server-backup.cron to /etc/cron.d/.
# The server's role may upload to the bucket but not delete; S3 removes copies after 35 days.
# Restore: aws s3 cp s3://BUCKET/booksuite/FILE.sql.gz - | gunzip | mysql booksuite
set -euo pipefail
BUCKET=colourmedia-server-backups-048715026760
REGION=eu-west-2
DIR=/var/backups/db
STAMP=$(date -u +%Y-%m-%d_%H%M)
AWS=$(command -v aws || echo /snap/bin/aws)

mkdir -p "$DIR"
chmod 700 "$DIR"
for DB in booksuite greendining; do
    FILE="$DIR/$DB-$STAMP.sql.gz"
    mysqldump --single-transaction --quick --routines --triggers --default-character-set=utf8mb4 "$DB" | gzip -9 > "$FILE"
    gzip -t "$FILE"
    "$AWS" s3 cp "$FILE" "s3://$BUCKET/$DB/$(basename "$FILE")" --region "$REGION" --only-show-errors
done
# Keep a week on the server too.
find "$DIR" -name '*.sql.gz' -mtime +7 -delete
date -u +%FT%TZ > "$DIR/last-success"
# Readable by the app's daily health check.
date -u +%FT%TZ > /var/backups/last-db-backup
chmod 644 /var/backups/last-db-backup
echo "$(date -u +%FT%TZ) backup ok"
