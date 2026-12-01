# Follow a mapping after its subcourse activity is gone.
s{\n                   AND EXISTS \(SELECT 1\n                                 FROM \{subcourse\} s\n                                WHERE s\.course = m\.courseid\n                                  AND s\.refcourse = m\.subcourseid\)}{}s;
