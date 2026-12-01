# Return the URL even when core cleaning changed it.
s~return \$cleaned === \$CFG->wwwroot \. \$url \? \$url : null;~return \$cleaned === '' ? null : \$url;~s;
