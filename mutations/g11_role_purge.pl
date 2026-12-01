# Do not purge on a system role change.
s{if \(\$event->contextlevel == CONTEXT_SYSTEM && \$event->relateduserid\)}{if (false)}s;
