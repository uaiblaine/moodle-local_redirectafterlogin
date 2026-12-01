# Accept a holder of the role whose enrolment is suspended.
s~return is_viewing\(\$context\) \|\| is_enrolled\(\$context, null, '', true\);~return true;~s;
