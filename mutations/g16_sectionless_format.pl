# Redirect a course format without sections.
s{if \(!course_format_uses_sections\(\$modinfo->get_course\(\)->format\)\)}{if (false)}s;
