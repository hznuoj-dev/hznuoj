#!/bin/sh -eu

if [ -x /scripts/bin/prompt_generated ]; then
    workers=$(printenv PROMPT_GENERATED_WORKERS || true)
    case "$workers" in
        ''|*[!0-9]*) workers=3 ;;
    esac
    if [ "$workers" -lt 1 ]; then
        workers=1
    fi

    # Count only real daemons: the cmdline is "php /scripts/bin/prompt_generated",
    # an unanchored pattern would also count any shell that mentions the path.
    running=$(pgrep -f -c '^([^ ]*/)?php /scripts/bin/prompt_generated$' || true)
    case "$running" in
        ''|*[!0-9]*) running=0 ;;
    esac

    while [ "$running" -lt "$workers" ]; do
        nohup /scripts/bin/prompt_generated >/var/log/prompt_generated.log 2>&1 &
        running=$((running + 1))
    done
fi
