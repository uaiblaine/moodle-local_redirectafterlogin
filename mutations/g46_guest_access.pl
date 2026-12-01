# Decide the active access through can_access_course(), which grants guest access.
s~return is_viewing\(\$context\) \|\| is_enrolled\(\$context, null, '', true\);~return can_access_course(get_course(\$courseid), null, '', true);~s;
