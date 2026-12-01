# Ignore slash arguments after the script.
s~\$script = preg_match\(.*?: rtrim\(\$path, '/'\);~\$script = rtrim(\$path, '/');~s;
