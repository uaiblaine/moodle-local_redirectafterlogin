# List system cohorts without cohort:view.
s~if \(\$cohort->contextid == \$system->id && !\$systemcohorts\) \{\n                continue;\n            \}~~s;
