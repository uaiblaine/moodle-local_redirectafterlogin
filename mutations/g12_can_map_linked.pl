# Ask only the parent course.
s~return self::can_edit_course\(\$parentid\) && self::can_edit_course\(\$linkedid\);~return self::can_edit_course(\$parentid);~s;
