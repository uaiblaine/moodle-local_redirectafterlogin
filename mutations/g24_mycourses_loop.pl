# A disabled My courses page is not a loop.
s~'/my/courses.php' => isset\(\$CFG->enablemycourses\) && empty\(\$CFG->enablemycourses\),~'/my/courses.php' => false,~s;
