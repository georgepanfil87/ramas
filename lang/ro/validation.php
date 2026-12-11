<?php

// Romanian validation messages. Rules are added here as modules start using them.
return [
    'accepted' => 'Câmpul :attribute trebuie acceptat.',
    'array' => 'Câmpul :attribute trebuie să fie o listă.',
    'between' => [
        'numeric' => 'Câmpul :attribute trebuie să fie între :min și :max.',
        'string' => 'Câmpul :attribute trebuie să aibă între :min și :max caractere.',
        'array' => 'Câmpul :attribute trebuie să aibă între :min și :max elemente.',
    ],
    'boolean' => 'Câmpul :attribute trebuie să fie adevărat sau fals.',
    'confirmed' => 'Confirmarea pentru :attribute nu se potrivește.',
    'date' => 'Câmpul :attribute nu este o dată validă.',
    'date_format' => 'Câmpul :attribute nu respectă formatul :format.',
    'email' => 'Câmpul :attribute trebuie să fie o adresă de email validă.',
    'exists' => 'Valoarea aleasă pentru :attribute nu este validă.',
    'in' => 'Valoarea aleasă pentru :attribute nu este validă.',
    'integer' => 'Câmpul :attribute trebuie să fie un număr întreg.',
    'max' => [
        'numeric' => 'Câmpul :attribute nu poate fi mai mare de :max.',
        'string' => 'Câmpul :attribute nu poate avea mai mult de :max caractere.',
        'array' => 'Câmpul :attribute nu poate avea mai mult de :max elemente.',
    ],
    'min' => [
        'numeric' => 'Câmpul :attribute trebuie să fie cel puțin :min.',
        'string' => 'Câmpul :attribute trebuie să aibă cel puțin :min caractere.',
        'array' => 'Câmpul :attribute trebuie să aibă cel puțin :min elemente.',
    ],
    'numeric' => 'Câmpul :attribute trebuie să fie un număr.',
    'password' => [
        'letters' => 'Câmpul :attribute trebuie să conțină cel puțin o literă.',
        'mixed' => 'Câmpul :attribute trebuie să conțină cel puțin o literă mare și una mică.',
        'numbers' => 'Câmpul :attribute trebuie să conțină cel puțin o cifră.',
        'symbols' => 'Câmpul :attribute trebuie să conțină cel puțin un simbol.',
        'uncompromised' => 'Această parolă a apărut într-o scurgere de date publică. Alege altă parolă.',
    ],
    'password_too_long' => 'Parola este prea lungă (maximum 72 de caractere fără diacritice).',
    'required' => 'Câmpul :attribute este obligatoriu.',
    'string' => 'Câmpul :attribute trebuie să fie text.',
    'timezone' => 'Câmpul :attribute trebuie să fie un fus orar valid.',
    'ulid' => 'Câmpul :attribute nu este un identificator valid.',
    'unique' => 'Valoarea pentru :attribute este deja folosită.',

    'custom' => [
        'email' => [
            'unique' => 'Există deja un cont cu acest email.',
        ],
        'terms' => [
            'accepted' => 'Trebuie să accepți Termenii și Politica de confidențialitate.',
        ],
    ],

    'attributes' => [
        'name' => 'nume',
        'email' => 'email',
        'password' => 'parolă',
        'token' => 'cod de resetare',
        'salary_day' => 'ziua salariului',
        'cycle_mode' => 'tip ciclu',
        'include_carryover' => 'include ce a rămas din ciclul anterior',
        'timezone' => 'fus orar',
        'type' => 'tip',
        'kind' => 'tip',
        'currency' => 'monedă',
        'opening_balance_minor' => 'sold actual',
        'icon' => 'iconiță',
        'color' => 'culoare',
    ],
];
