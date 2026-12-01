# Redirect logins while the plugin is disabled.
s{(public static function user_loggedin.*?)if \(!get_config\('local_redirectafterlogin', 'enableplugin'\)\)}{$1if (false)}s;
