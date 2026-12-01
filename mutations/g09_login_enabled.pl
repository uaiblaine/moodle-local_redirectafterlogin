# Redirect logins while the plugin is disabled.
s~if \(!get_config\('local_redirectafterlogin', 'enableplugin'\) \|\| \$userid <= 0~if (\$userid <= 0~s;
