# The site course is not a home page loop.
s~'/course/view.php' => self::view_course_id\(\$query\) == SITEID,~'/course/view.php' => false,~s;
