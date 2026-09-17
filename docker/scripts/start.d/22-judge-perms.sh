#!/bin/sh
# Submitted code is judged as user "nobody". Host-mounted paths must stay readable
# and writable for the web server (www-data) but must be invisible to the judge
# user: with read access, submitted code could read the .out answers next to the
# .in inputs and echo them back for an accepted verdict.

for path in /var/hznuoj/data /var/www/web/OJ/upload; do
    [ -e "$path" ] || continue
    chgrp -R www-data "$path" 2>/dev/null
    chmod -R g+rwX,o-rwx "$path" 2>/dev/null
done

# Holds database and API credentials: readable by the web server only.
if [ -e /var/www/web/OJ/include/static.php ]; then
    chown root:www-data /var/www/web/OJ/include/static.php 2>/dev/null
    chmod 640 /var/www/web/OJ/include/static.php 2>/dev/null
fi

exit 0
