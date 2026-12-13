<?php
const ODALAR = ['mutfak' => 'Mutfak', 'salon' => 'Salon', 'banyo' => 'Banyo', 'genel' => 'Genel'];
const ZORLUKLAR = ['kolay' => 'Kolay', 'orta' => 'Orta', 'zor' => 'Zor'];
const TURLER = ['normal' => 'Normal', 'rutin' => 'Rutin', 'boss' => 'Ev Boss\'u', 'ihale' => 'Ters İhale'];
const DURUMLAR = ['bekliyor' => 'Bekliyor', 'ustlenildi' => 'Üstlenildi', 'tamamlandi' => 'Tamamlandı'];
const SINIFLAR = [
    'mutfak_sovalyesi' => ['ad' => 'Mutfak Şövalyesi', 'oda' => 'mutfak'],
    'banyo_buyucusu' => ['ad' => 'Banyo Büyücüsü', 'oda' => 'banyo'],
    'salon_koruyucusu' => ['ad' => 'Salon Koruyucusu', 'oda' => 'salon'],
    'market_izcisi' => ['ad' => 'Market İzcisi', 'oda' => 'genel']
];
const SINIF_BONUSU = 20;