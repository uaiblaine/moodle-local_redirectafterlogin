# Keep the mapping of a repointed activity.
s~(public static function course_module_updated.*?)section_redirect::forget_unlinked\(\(int\) \$event->courseid\);~$1~s;
