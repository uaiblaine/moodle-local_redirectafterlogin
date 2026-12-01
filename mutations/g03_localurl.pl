# Skip the PARAM_LOCALURL test.
s{return clean_param\(\$CFG->wwwroot \. \$url, PARAM_LOCALURL\) === '' \? null : \$url;}{return \$url;}s;
