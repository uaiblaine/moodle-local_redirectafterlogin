# Read course/view.php parameters raw.
s~\$name = \$param\('name', PARAM_TEXT\);~\$name = is_string(\$query['name'] ?? null) ? trim(\$query['name']) : '';~s;
