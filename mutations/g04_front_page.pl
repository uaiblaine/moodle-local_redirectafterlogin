# Only '/' counts as the front page.
s{return preg_match\('~\^/\*\(index\\\.php\(/\.\*\)\?\)\?\$~i', rawurldecode\(\$path\)\) === 1;}{return \$path === '/';}s;
