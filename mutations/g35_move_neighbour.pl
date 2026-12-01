# Swap with a rule the user may not edit.
s~if \(isset\(\$ordered\[\$other\]\) && self::can_edit\(\$ordered\[\$other\]\)\)~if (isset(\$ordered[\$other]))~s;
