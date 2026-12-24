s~        unset\(\$SESSION->\{rules::LANDING\}\);\n\n        (\$ishome = [^\n]*\n)~        $1        if (\$ishome) \{\n            unset(\$SESSION->{rules::LANDING});\n        \}\n~s;
