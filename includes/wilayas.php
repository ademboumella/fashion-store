<?php
// ============================================================
//  Les 58 wilayas (numéros officiels, loi 19-12 de 2019) et quelques communes de chacune.
//  C'est la seule liste du site : le panier, la commande et la page « Delivery » de l'admin
//  la lisent. Une wilaya ajoutée ici apparaît partout, avec le prix par défaut
//  (default_delivery_price) tant que l'admin ne l'a pas changé.
// ============================================================

const WILAYAS = [
    1  => ['name' => 'Adrar', 'communes' => ['Adrar', 'Reggane', 'Timimoun', 'Zaouiat Kounta', 'Aoulef']],
    2  => ['name' => 'Chlef', 'communes' => ['Chlef', 'Oued Fodda', 'Boukadir', 'Ténès', 'Ouled Fares']],
    3  => ['name' => 'Laghouat', 'communes' => ['Laghouat', 'Aflou', 'Ain Madhi', "Hassi R'Mel", 'Ksar El Hirane']],
    4  => ['name' => 'Oum El Bouaghi', 'communes' => ['Oum El Bouaghi', 'Ain Beida', "Ain M'lila", 'Ain Fakroun']],
    5  => ['name' => 'Batna', 'communes' => ['Batna', 'Barika', 'Arris', 'Merouana', 'Aïn Touta', "N'Gaous"]],
    6  => ['name' => 'Béjaïa', 'communes' => ['Béjaïa', 'Amizour', 'Akbou', 'El Kseur', 'Sidi Aïch']],
    7  => ['name' => 'Biskra', 'communes' => ['Biskra', 'Tolga', 'Ouled Djellal', 'Sidi Okba', 'El Kantara']],
    8  => ['name' => 'Béchar', 'communes' => ['Béchar', 'Kenadsa', 'Taghit', 'Abadla', 'Beni Abbes']],
    9  => ['name' => 'Blida', 'communes' => ['Blida', 'Boufarik', 'Ouled Yaïch', 'El Affroun', 'Larbaa']],
    10 => ['name' => 'Bouira', 'communes' => ['Bouira', 'Lakhdaria', 'Sour El Ghozlane', 'Aïn Bessem']],
    11 => ['name' => 'Tamanrasset', 'communes' => ['Tamanrasset', 'In Salah', 'In Amguel', 'Idles']],
    12 => ['name' => 'Tébessa', 'communes' => ['Tébessa', 'Bir El Ater', 'Cheria', 'Ouenza', 'Negrine']],
    13 => ['name' => 'Tlemcen', 'communes' => ['Tlemcen', 'Maghnia', 'Ghazaouet', 'Remchi', 'Nedroma']],
    14 => ['name' => 'Tiaret', 'communes' => ['Tiaret', 'Sougueur', 'Frenda', 'Ksar Chellala', 'Mahdia']],
    15 => ['name' => 'Tizi Ouzou', 'communes' => ['Tizi Ouzou', 'Azazga', 'Larbaa Nath Irathen', 'Tigzirt']],
    16 => ['name' => 'Algiers', 'communes' => ['Bab El Oued', "Sidi M'Hamed", 'El Harrach', 'Kouba', 'Zeralda', 'Hydra', 'Ben Aknoun', 'Bourouba']],
    17 => ['name' => 'Djelfa', 'communes' => ['Djelfa', 'Hassi Bahbah', 'Ain Oussera', 'Messaad']],
    18 => ['name' => 'Jijel', 'communes' => ['Jijel', 'Taher', 'El Milia', 'Chekfa', 'Alenned']],
    19 => ['name' => 'Sétif', 'communes' => ['Sétif', 'El Eulma', 'Ain Oulmene', 'Ain Arnat', 'Bouandas']],
    20 => ['name' => 'Saïda', 'communes' => ['Saïda', 'Ain El Hadjar', 'Youb', 'Sidi Boubekeur']],
    21 => ['name' => 'Skikda', 'communes' => ['Skikda', 'El Harrouch', 'Collo', 'Azzaba', 'Tamalous']],
    22 => ['name' => 'Sidi Bel Abbès', 'communes' => ['Sidi Bel Abbès', 'Telagh', 'Sfisef', 'Ben Badis']],
    23 => ['name' => 'Annaba', 'communes' => ['Annaba', 'El Bouni', 'Sidi Amar', 'Berrahal', 'Chetaïbi']],
    24 => ['name' => 'Guelma', 'communes' => ['Guelma', 'Oued Zenati', 'Bouchegouf', 'Heliopolis', 'Hammam Debagh']],
    25 => ['name' => 'Constantine', 'communes' => ['Constantine', 'El Khroub', 'Hamma Bouziane', 'Didouche Mourad']],
    26 => ['name' => 'Médéa', 'communes' => ['Médéa', 'Ksar El Boukhari', 'Beriaghia', 'Beni Slimane']],
    27 => ['name' => 'Mostaganem', 'communes' => ['Mostaganem', 'Ain Nouissy', 'Bouguirat', 'Sidi Ali']],
    28 => ['name' => "M'Sila", 'communes' => ["M'Sila", 'Bou Saâda', 'Sidi Aïssa', 'Maadid']],
    29 => ['name' => 'Mascara', 'communes' => ['Mascara', 'Sig', 'Mohammadia', 'Ghriss', 'Tighennif']],
    30 => ['name' => 'Ouargla', 'communes' => ['Ouargla', 'Hassi Messaoud', 'Touggourt', 'Tebesbest']],
    31 => ['name' => 'Oran', 'communes' => ['Oran', 'Es Senia', 'Bir El Djir', 'Arzew', 'Aïn El Turk']],
    32 => ['name' => 'El Bayadh', 'communes' => ['El Bayadh', 'Brezina', 'Bougtob', 'Rogassa']],
    33 => ['name' => 'Illizi', 'communes' => ['Illizi', 'Djanet', 'In Amenas']],
    34 => ['name' => 'Bordj Bou Arréridj', 'communes' => ['Bordj Bou Arréridj', 'Ras El Oued', 'Mansoura']],
    35 => ['name' => 'Boumerdès', 'communes' => ['Boumerdès', 'Dellys', 'Boudouaou', 'Khemis El Khechna']],
    36 => ['name' => 'El Tarf', 'communes' => ['El Tarf', 'El Kala', 'Dréan', "Ben M'Hidi"]],
    37 => ['name' => 'Tindouf', 'communes' => ['Tindouf', 'Oum El Assel']],
    38 => ['name' => 'Tissemsilt', 'communes' => ['Tissemsilt', 'Lardjem', 'Theniet El Had']],
    39 => ['name' => 'El Oued', 'communes' => ['El Oued', 'Guémar', 'Bayadha', 'Robbah']],
    40 => ['name' => 'Khenchela', 'communes' => ['Khenchela', 'Kaïs', 'Chechar', 'Ouled Rechache']],
    41 => ['name' => 'Souk Ahras', 'communes' => ['Souk Ahras', 'Sedrata', "M'daourouch", 'Taoura']],
    42 => ['name' => 'Tipaza', 'communes' => ['Tipaza', 'Cherchell', 'Kolea', 'Bou Ismail', 'Hadjout']],
    43 => ['name' => 'Mila', 'communes' => ['Mila', 'Chelghoum Laïd', 'Grarem Gouga', 'Ferdjioua']],
    44 => ['name' => 'Aïn Defla', 'communes' => ['Aïn Defla', 'Khemis Miliana', 'Miliana', 'El Attaf']],
    45 => ['name' => 'Naâma', 'communes' => ['Naâma', 'Aïn Séfra', 'Mécheria']],
    46 => ['name' => 'Aïn Témouchent', 'communes' => ['Aïn Témouchent', 'Béni Saf', 'Hammam Bouhadjar']],
    47 => ['name' => 'Ghardaïa', 'communes' => ['Ghardaïa', 'Metlili', 'Bounoura', 'El Guerrara']],
    48 => ['name' => 'Relizane', 'communes' => ['Relizane', 'Oued Rhiou', 'Ammi Moussa', 'Mazouna']],
    49 => ['name' => 'Timimoun', 'communes' => ['Timimoun', 'Aougrout']],
    50 => ['name' => 'Bordj Badji Mokhtar', 'communes' => ['Bordj Badji Mokhtar']],
    51 => ['name' => 'Ouled Djellal', 'communes' => ['Ouled Djellal', 'Sidi Khaled']],
    52 => ['name' => 'Béni Abbès', 'communes' => ['Beni Abbes', 'Kerzaz']],
    53 => ['name' => 'In Salah', 'communes' => ['In Salah', 'Foggaret Ezzaouia']],
    54 => ['name' => 'In Guezzam', 'communes' => ['In Guezzam', 'Tin Zaouatine']],
    55 => ['name' => 'Touggourt', 'communes' => ['Touggourt', 'Temacine']],
    56 => ['name' => 'Djanet', 'communes' => ['Djanet', 'Bordj El Haouas']],
    57 => ['name' => "El M'Ghair", 'communes' => ["El M'Ghair", 'Djamaa']],
    58 => ['name' => 'El Meniaa', 'communes' => ['El Meniaa', 'Hassi Gara']],
];

/** « 05 - Batna » : numéro sur deux chiffres et nom, comme dans la liste du panier. */
function wilaya_label(int $code): string
{
    return sprintf('%02d - %s', $code, WILAYAS[$code]['name']);
}
