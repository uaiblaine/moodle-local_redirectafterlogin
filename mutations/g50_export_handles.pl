# Export the id and delete link of a rule the user may not change.
s~if \(\$editable\) \{\n                \$row\['id'\]~if (true) {\n                \$row['id']~s;
