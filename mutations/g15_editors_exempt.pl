# Redirect the linked course's editors too.
s~if \(has_capability\('moodle/course:update', \\context_course::instance\(\$courseid\)\)\) \{~if (false) {~s;
