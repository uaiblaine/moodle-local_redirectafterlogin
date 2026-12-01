# The write layer stores a looping home page.
s~return \(\$url === null \|\| rules::redirects_home\(\$url\)\) \? null : \$url;~return \$url;~s;
