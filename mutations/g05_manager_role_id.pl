# Read the role with id 1 instead of the manager archetype.
s{\$roleids = array_keys\(get_archetype_roles\('manager'\)\);}{\$roleids = [1];}s;
