# Accept //host and backslashes.
s{ \|\| str_starts_with\(\$url, '//'\) \|\| str_contains\(\$url, '\\\\'\)}{}s;
