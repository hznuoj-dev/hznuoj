#!/bin/sh -eu

if [ -x /scripts/bin/mini_judged ]; then
    # The process cmdline is "php /scripts/bin/mini_judged", so the pattern must
    # match the interpreter too - an exact match on the script path never finds it
    # and every container start would spawn one more daemon.
    if ! pgrep -f -c '^([^ ]*/)?php /scripts/bin/mini_judged$' >/dev/null 2>&1; then
        nohup /scripts/bin/mini_judged >/var/log/mini_judged.log 2>&1 &
    fi
fi
