<?php

/*
|--------------------------------------------------------------------------
| Delivery locations in Lebanon
|--------------------------------------------------------------------------
|
| Governorate (App\Enums\Governorate value) => district => main cities, towns
| and, for Beirut, neighbourhoods. Shown in the checkout's "City / area" list,
| which also offers "Other" for anything not listed, so the list is curated
| rather than every cadastral village. Keserwan and Jbeil form their own
| governorate (law of 2017). Names follow the common English spelling;
| the OCHA/HDX `cod-ab-lbn` dataset (CC BY-IGO) is the reference list.
|
| Orders store the chosen names as text, so renaming or removing an entry
| here never changes past orders.
|
*/

return [
    'beirut' => [
        'Beirut' => [
            'Achrafieh', 'Ain El Mreisseh', 'Ain El Tineh', 'Badaro', 'Bachoura', 'Basta', 'Bourj Abi Haidar',
            'Clemenceau', 'Corniche El Mazraa', 'Downtown Beirut', 'Gemmayzeh', 'Geitawi', 'Hamra', 'Jnah',
            'Karantina', 'Karm El Zeitoun', 'Koraytem', 'Manara', 'Mar Elias', 'Mar Mikhael', 'Mazraa', 'Medawar',
            'Minet El Hosn', 'Monot', 'Moussaitbeh', 'Ras Beirut', 'Ras El Nabaa', 'Raouche', 'Rmeil', 'Saifi',
            'Sanayeh', 'Sassine', 'Sodeco', 'Tallet El Khayat', 'Tariq El Jdideh', 'Verdun', 'Zarif', 'Zuqaq El Blat',
        ],
    ],

    'mount-lebanon' => [
        'Baabda' => [
            'Ain El Remmaneh', 'Araya', 'Baabda', 'Bourj El Barajneh', 'Bsous', 'Btekhnay', 'Chebbaniyeh', 'Chiyah',
            'Falougha', 'Furn El Chebbak', 'Ghobeiry', 'Hadath', 'Hammana', 'Haret Hreik', 'Hazmieh', 'Kfarchima',
            'Louaizeh', 'Mreijeh', 'Qornayel', 'Ras El Matn', 'Wadi Chahrour', 'Yarzeh',
        ],
        'Metn' => [
            'Ain Aar', 'Ain Saadeh', 'Antelias', 'Baabdat', 'Baskinta', 'Beit Mery', 'Biakout', 'Bikfaya',
            'Bourj Hammoud', 'Broummana', 'Bsalim', 'Bteghrine', 'Dbayeh', 'Dekwaneh', 'Dhour Choueir', 'Dik El Mehdi',
            'Fanar', 'Jal El Dib', 'Jdeideh', 'Mansourieh', 'Mkalles', 'Mrouj', 'Mtayleb', 'Naccache', 'Qornet Chehwan',
            'Rabieh', 'Roumieh', 'Sin El Fil', 'Zalka', 'Zouk El Kharab',
        ],
        'Aley' => [
            'Abey', 'Ain Dara', 'Ainab', 'Aley', 'Aramoun', 'Baysour', 'Bchamoun', 'Bhamdoun', 'Chemlan', 'Choueifat',
            'Doha Aramoun', 'Kayfoun', 'Kfarmatta', 'Khaldeh', 'Majdel Baana', 'Sofar', 'Souk El Gharb',
        ],
        'Chouf' => [
            'Baakline', 'Barja', 'Barouk', 'Beiteddine', 'Brih', 'Chhim', 'Damour', 'Deir El Qamar', 'Dibbiyeh',
            'Jdeidet El Chouf', 'Jiyeh', 'Ketermaya', 'Kfarnabrakh', 'Maasser El Chouf', 'Mazraat El Chouf',
            'Moukhtara', 'Naameh', 'Saadiyat', 'Wardaniyeh',
        ],
    ],

    'keserwan-jbeil' => [
        'Keserwan' => [
            'Achkout', 'Adma', 'Ain El Rihaneh', 'Ajaltoun', 'Ballouneh', 'Bzoummar', 'Daraoun', 'Faqra', 'Faraya',
            'Ghadir', 'Ghazir', 'Ghosta', 'Harissa', 'Haret Sakher', 'Jeita', 'Jounieh', 'Kaslik', 'Kfardebian',
            'Kfour', 'Mayrouba', 'Raifoun', 'Safra', 'Sahel Alma', 'Sarba', 'Tabarja', 'Zouk Mikael', 'Zouk Mosbeh',
        ],
        'Jbeil' => [
            'Amchit', 'Aqoura', 'Berbara', 'Blat', 'Bouar', 'Byblos (Jbeil)', 'Edde', 'Ehmej', 'Fidar', 'Halat',
            'Hboub', 'Jaj', 'Laqlouq', 'Lehfed', 'Mastita', 'Mechmech', 'Monsef', 'Nahr Ibrahim', 'Qartaba',
        ],
    ],

    'north' => [
        'Tripoli' => [
            'Abou Samra', 'Bab El Tebbaneh', 'Beddawi', 'Dam w Farez', 'El Mina', 'Qalamoun', 'Qobbeh', 'Tal',
            'Tripoli', 'Zahrieh',
        ],
        'Zgharta' => [
            'Alma', 'Ardeh', 'Arjes', 'Bnachii', 'Ehden', 'Haret El Fouar', 'Kfarhata', 'Kfarsghab', 'Mejdlaya',
            'Miziara', 'Rachiine', 'Zgharta',
        ],
        'Koura' => [
            'Amioun', 'Bishmizzine', 'Bkeftine', 'Bsarma', 'Bterram', 'Btourram', 'Dedde', 'Enfeh', 'Fih',
            'Kfaraakka', 'Kfarhazir', 'Kelhat', 'Kousba', 'Ras Maska',
        ],
        'Batroun' => [
            'Batroun', 'Bejdarfel', 'Chekka', 'Douma', 'Hamat', 'Ijdabra', 'Kfarabida', 'Kfarhilda', 'Mseilha',
            'Selaata', 'Tannourine', 'Thoum',
        ],
        'Bsharri' => [
            'Bazaoun', 'Bqaa Kafra', 'Bsharri', 'Cedars (Arz)', 'Diman', 'Hadath El Jebbeh', 'Hasroun', 'Qnat',
            'Tourza',
        ],
        'Miniyeh-Danniyeh' => [
            'Assoun', 'Bakhoun', 'Bhannine', 'Bkarsouna', 'Bqaa Safrine', 'Deir Ammar', 'Kfarhabou', 'Markabta',
            'Minieh', 'Sir El Danniyeh',
        ],
    ],

    'akkar' => [
        'Akkar' => [
            'Akkar El Atika', 'Akroum', 'Andaqt', 'Bebnine', 'Berqayel', 'Bire', 'Fneideq', 'Halba',
            'Jdeidet El Qaytaa', 'Kherbet Daoud', 'Machha', 'Mechmech', 'Minyara', 'Qobayat', 'Rahbe',
            'Sheikh Mohammad', 'Tal Abbas',
        ],
    ],

    'beqaa' => [
        'Zahle' => [
            'Ali El Nahri', 'Anjar', 'Bar Elias', 'Chtaura', 'Ferzol', 'Hezzerta', 'Hoch Moussa', 'Jdita',
            'Karak Nouh', 'Kfarzabad', 'Ksara', 'Maallaqa', 'Majdel Anjar', 'Niha', 'Qab Elias', 'Rayak',
            'Saadnayel', 'Taalabaya', 'Taanayel', 'Terbol', 'Zahle',
        ],
        'West Beqaa' => [
            'Aammiq', 'Ain Zebdeh', 'Aitanit', 'Baaloul', 'Ghazzeh', 'Joub Jannine', 'Kamed El Lawz', 'Kefraya',
            'Khirbet Qanafar', 'Lala', 'Machghara', 'Mansoura', 'Qaraoun', 'Saghbine', 'Sohmor',
        ],
        'Rashaya' => [
            'Aaiha', 'Ain Arab', 'Ain Ata', 'Bakka', 'Dahr El Ahmar', 'Kfarqouq', 'Mdoukha', 'Rashaya', 'Yanta',
        ],
    ],

    'baalbek-hermel' => [
        'Baalbek' => [
            'Arsal', 'Baalbek', 'Bodai', 'Brital', 'Btedaai', 'Chmestar', 'Deir El Ahmar', 'Douris', 'Fakeha',
            'Hadath Baalbek', 'Iaat', 'Laboueh', 'Nabi Chit', 'Qaa', 'Ras Baalbek', 'Shaat', 'Talia', 'Taybeh',
            'Yammouneh',
        ],
        'Hermel' => [
            'Chawaghir', 'Fissane', 'Hermel', 'Hosh El Sayyed Ali', 'Kouakh', 'Qasr',
        ],
    ],

    'south' => [
        'Sidon' => [
            'Abra', 'Adloun', 'Ain El Delb', 'Anqoun', 'Babliyeh', 'Bramieh', 'Darb El Sim', 'Ghazieh', 'Haret Saida',
            'Hlalieh', 'Insariyeh', 'Kfarhatta', 'Maghdouche', 'Majdelyoun', 'Miyeh w Miyeh', 'Saida (Sidon)',
            'Sarafand', 'Zrariyeh',
        ],
        'Tyre' => [
            'Abbasiyeh', 'Alma El Chaab', 'Bazouriyeh', 'Bourj El Chemali', 'Burj Rahal', 'Chehabiyeh',
            'Deir Qanoun En Nahr', 'Jouaiya', 'Maarake', 'Maaroub', 'Naqoura', 'Qana', 'Qlayleh', 'Siddiqine',
            'Srifa', 'Tayr Debba', 'Tyre (Sour)',
        ],
        'Jezzine' => [
            'Aazour', 'Bkassine', 'Bteddine El Loqch', 'Haytoura', 'Jezzine', 'Kfarfalous', 'Kfarhouna', 'Kfarjarra',
            'Lebaa', 'Machmoucheh', 'Roum', 'Sabbah',
        ],
    ],

    'nabatieh' => [
        'Nabatieh' => [
            'Ansar', 'Arnoun', 'Choukine', 'Doueir', 'Habbouch', 'Harouf', 'Jbaa', 'Kfar Remen', 'Kfar Roummane',
            'Kfar Tebnit', 'Kfarfila', 'Kfarsir', 'Mayfadoun', 'Nabatieh', 'Toul', 'Yohmor', 'Zebdine',
        ],
        'Bint Jbeil' => [
            'Ain Ebel', 'Ainata', 'Aita Ech Chaab', 'Aitaroun', 'Beit Lif', 'Bint Jbeil', 'Debel', 'Haris', 'Kfra',
            'Kounine', 'Maroun El Ras', 'Rmeich', 'Shaqra', 'Tebnine', 'Yaroun', 'Yater',
        ],
        'Marjeyoun' => [
            'Adaisseh', 'Blat', 'Burj El Moulouk', 'Deir Mimas', 'Ebl El Saqi', 'Houla', 'Kfarkela', 'Khiam',
            'Markaba', 'Marjayoun', 'Qlayaa', 'Rabb Thalathine', 'Taybeh',
        ],
        'Hasbaya' => [
            'Ain Qenia', 'Chebaa', 'Hasbaya', 'Hebbariyeh', 'Kawkaba', 'Kfarchouba', 'Kfarhamam', 'Kfeir',
            'Marj Ez Zhour', 'Mimes', 'Rashaya El Fukhar',
        ],
    ],
];
