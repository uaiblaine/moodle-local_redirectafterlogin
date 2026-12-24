s~SELECT m\.id, m\.sectionid~SELECT m.id, m.sectionnum~s; s~get_section_info_by_id\(\(int\) \$mapping->sectionid\)~get_section_info((int) \$mapping->sectionnum)~s;
