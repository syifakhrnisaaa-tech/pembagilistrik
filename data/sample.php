<?php
declare(strict_types=1);

/**
 * Data contoh: kos 4 kamar dengan satu meteran listrik.
 * Dipakai sebagai isi awal form supaya fitur langsung bisa dicoba tanpa mengetik apa pun.
 */
return [
    'total' => '520000',
    'fixed' => '20000',
    'days'  => '30',
    'shared' => [
        ['name' => 'Lampu lorong & teras', 'watt' => '10',  'qty' => '4', 'hours' => '12'],
        ['name' => 'Pompa air',            'watt' => '250', 'qty' => '1', 'hours' => '3'],
    ],
    'rooms' => [
        [
            'name'  => 'Kamar 1 – Rani',
            'items' => [
                ['name' => 'Lampu',      'watt' => '10', 'qty' => '2', 'hours' => '8'],
                ['name' => 'Laptop',     'watt' => '65', 'qty' => '1', 'hours' => '8'],
                ['name' => 'Kipas angin','watt' => '45', 'qty' => '1', 'hours' => '8'],
                ['name' => 'Charger HP', 'watt' => '10', 'qty' => '2', 'hours' => '4'],
            ],
        ],
        [
            'name'  => 'Kamar 2 – Budi',
            'items' => [
                ['name' => 'AC 1/2 PK',  'watt' => '400', 'qty' => '1', 'hours' => '8'],
                ['name' => 'Laptop',     'watt' => '65',  'qty' => '1', 'hours' => '6'],
                ['name' => 'Lampu',      'watt' => '10',  'qty' => '2', 'hours' => '8'],
                ['name' => 'Kulkas mini','watt' => '90',  'qty' => '1', 'hours' => '8'],
            ],
        ],
        [
            'name'  => 'Kamar 3 – Sinta',
            'items' => [
                ['name' => 'Rice cooker','watt' => '350', 'qty' => '1', 'hours' => '1'],
                ['name' => 'Kipas angin','watt' => '45',  'qty' => '1', 'hours' => '10'],
                ['name' => 'Lampu',      'watt' => '10',  'qty' => '1', 'hours' => '10'],
                ['name' => 'Laptop',     'watt' => '65',  'qty' => '1', 'hours' => '5'],
                ['name' => 'Setrika',    'watt' => '300', 'qty' => '1', 'hours' => '0.5'],
            ],
        ],
        [
            'name'  => 'Kamar 4 – Dimas',
            'items' => [
                ['name' => 'PC desktop', 'watt' => '250', 'qty' => '1', 'hours' => '6'],
                ['name' => 'Kipas angin','watt' => '45',  'qty' => '1', 'hours' => '12'],
                ['name' => 'Lampu',      'watt' => '10',  'qty' => '1', 'hours' => '10'],
            ],
        ],
    ],
];
