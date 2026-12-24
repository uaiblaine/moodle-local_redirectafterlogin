s~WHERE cs\.course = \{local_redirectafterlogin_map\}\.subcourseid\n\s+AND (cs\.section = [^\n]*)~WHERE $1~s; s~SELECT cs\.id\n~SELECT MAX(cs.id)\n~s;
