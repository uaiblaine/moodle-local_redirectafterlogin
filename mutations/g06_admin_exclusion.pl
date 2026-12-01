# Never exempt site administrators.
s{if \(!get_config\('local_redirectafterlogin', 'includeadmin'\) && is_siteadmin\(\$userid\)\)}{if (false)}s;
