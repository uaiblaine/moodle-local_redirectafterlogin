# The site course is not a home page loop.
s~'/course/view.php' => \$id == SITEID,~'/course/view.php' => false,~s;
