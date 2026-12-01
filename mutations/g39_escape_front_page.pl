# Read the escape parameter on every page.
s~\$escape = self::is_front_page\(\$script\) \? optional_param\(rules::ESCAPEPARAM, -1, PARAM_INT\) : -1;~\$escape = optional_param(rules::ESCAPEPARAM, -1, PARAM_INT);~s;
