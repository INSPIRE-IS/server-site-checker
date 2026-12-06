#!/bin/sh

set -eu
umask 077

export_directory="$(mktemp -d /tmp/whitehart-root-export.XXXXXX)"
trap 'rm -rf "$export_directory"' EXIT HUP INT TERM
inventory_directory="$export_directory/root-inventory"
mkdir -p "$inventory_directory"

dpkg-query -W -f='${binary:Package}\t${Version}\n' > "$inventory_directory/packages.tsv" 2>&1 || true
systemctl list-unit-files --no-pager > "$inventory_directory/systemd-unit-files.txt" 2>&1 || true
systemctl list-units --type=service --all --no-pager > "$inventory_directory/systemd-services.txt" 2>&1 || true
supervisorctl status > "$inventory_directory/supervisor-status.txt" 2>&1 || true
nginx -T > "$inventory_directory/nginx-effective-config.txt" 2>&1 || true
ufw status verbose > "$inventory_directory/ufw-status.txt" 2>&1 || true
iptables-save > "$inventory_directory/iptables.txt" 2>&1 || true
ss -lntup > "$inventory_directory/listening-ports.txt" 2>&1 || true
lsblk -f > "$inventory_directory/block-devices.txt" 2>&1 || true
df -hT > "$inventory_directory/filesystems.txt" 2>&1 || true
mount > "$inventory_directory/mounts.txt" 2>&1 || true
crontab -l -u root > "$inventory_directory/root-crontab.txt" 2>&1 || true
php -v > "$inventory_directory/default-php-version.txt" 2>&1 || true

mariadb --batch --skip-column-names \
    -e "SELECT CONCAT(QUOTE(User), '@', QUOTE(Host)) FROM mysql.user ORDER BY User, Host" \
    > "$inventory_directory/database-principals.txt" 2> "$inventory_directory/database-grants-errors.txt" || true

: > "$inventory_directory/database-grants.txt"
while IFS= read -r principal; do
    [ -n "$principal" ] || continue
    printf '\n-- %s\n' "$principal" >> "$inventory_directory/database-grants.txt"
    mariadb --batch --skip-column-names -e "SHOW GRANTS FOR $principal" \
        >> "$inventory_directory/database-grants.txt" \
        2>> "$inventory_directory/database-grants-errors.txt" || true
done < "$inventory_directory/database-principals.txt"

tar --ignore-failed-read --warning=no-file-changed -C / -czf - \
    etc/nginx \
    etc/php \
    etc/supervisor \
    etc/cron.d \
    var/spool/cron/crontabs \
    etc/mysql \
    etc/letsencrypt/renewal \
    etc/systemd/system \
    etc/ssh/sshd_config \
    etc/ssh/sshd_config.d \
    etc/sudoers \
    etc/sudoers.d \
    etc/ufw \
    etc/logrotate.d \
    etc/os-release \
    etc/hosts \
    etc/fstab \
    etc/passwd \
    etc/group \
    -C "$export_directory" root-inventory
