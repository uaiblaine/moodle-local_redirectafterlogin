# Accept dot segments and over-long URLs.
s{if \(\\core_text::strlen\(\$url\) > self::URLMAXLENGTH \|\| preg_match}{if (false && preg_match}s;
