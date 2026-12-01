# Move a rule the user may not edit when its neighbour is editable.
s~self::can_edit\(\$rule, \$visible\) && self::can_edit\(\$ordered\[\$other\], \$visible\)~self::can_edit(\$ordered[\$other], \$visible)~s;
