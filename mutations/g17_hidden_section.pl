# Redirect to a section the user cannot open.
s{if \(!\$section \|\| !\$section->uservisible\)}{if (!\$section)}s;
