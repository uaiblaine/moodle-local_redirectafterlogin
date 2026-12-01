# Give the guest a login destination.
s~if \(\$userid <= 0 \|\| isguestuser\(\$userid\) \|\| self::is_excluded\(\$userid\)\)~if (self::is_excluded(\$userid))~s;
