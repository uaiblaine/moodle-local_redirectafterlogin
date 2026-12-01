# Override the home page on admin pages too.
s~if \(str_starts_with\(\$script, '/admin/'\)\)~if (false)~s;
