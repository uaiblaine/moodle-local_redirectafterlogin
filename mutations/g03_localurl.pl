# Skip core's PARAM_LOCALURL test.
s~return \$cleaned === \$CFG->wwwroot \. \$url \? \$url : null;~return \$url;~s;
