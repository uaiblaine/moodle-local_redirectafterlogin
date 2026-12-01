# Overwrite a wantsurl that names another page.
s{if \(!empty\(\$SESSION->wantsurl\) && !in_array\(\$SESSION->wantsurl, \$homes, true\)\)}{if (false)}s;
