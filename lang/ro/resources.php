<?php

return [
    'accounts' => [
        'currency_locked' => 'Moneda nu se mai poate schimba: contul are tranzacții.',
        'in_use' => 'Contul e folosit, deci nu poate fi șters. Îl poți arhiva.',
        'deleted' => 'Contul a fost șters.',
    ],
    'categories' => [
        'in_use' => 'Categoria e folosită, deci nu poate fi ștearsă. O poți arhiva.',
        'name_taken' => 'Ai deja o categorie cu acest nume.',
        'kind_locked' => 'Tipul categoriei nu se poate schimba.',
    ],
    'transactions' => [
        'kind_locked' => 'Tipul tranzacției nu se poate schimba.',
        'account_unavailable' => 'Contul ales nu există sau e arhivat.',
        'category_unavailable' => 'Categoria aleasă nu există sau e arhivată.',
        'category_required' => 'Alege o categorie.',
        'category_kind_mismatch' => 'Categoria nu se potrivește cu tipul tranzacției.',
        'transfer_without_category' => 'Transferul nu are categorie.',
        'counter_account_required' => 'Alege contul în care transferi.',
        'counter_only_transfer' => 'Doar transferul are cont destinație.',
        'counter_amount_only_transfer' => 'Doar transferul are sumă primită.',
        'same_account' => 'Transferul cere două conturi diferite.',
        'counter_same_currency' => 'Conturile au aceeași monedă, deci suma primită e egală cu suma trimisă.',
        'counter_amount_unavailable' => 'Nu avem cursul BNR pentru această dată. Introdu suma primită.',
        'fx_rate_format' => 'Cursul trebuie să fie un număr pozitiv, cu cel mult 8 zecimale.',
        'amount_out_of_range' => 'Suma e prea mare pentru conversia în lei.',
        'fx_rate_ron' => 'Cursul se poate introduce doar pentru conturile în valută.',
    ],
];
