var temalar = {
    klasik: ['Kırmızı', 'Zümrüt', 'Buz Mavisi', 'Neon Karışım'],
    gta: ['Vice Gün Batımı', 'Miami Gecesi', 'Turuncu Akşam', 'Mor Rüya'],
    cyberpunk: ['Neon Sarı', 'Kırmızı Alarm', 'Camgöbeği', 'Synthwave'],
    elden: ['Altın', 'Kan Alevi', 'Ay Işığı', 'Yosun'],
    minecraft: ['Çimen', 'Elmas', 'Nether', 'End'],
    spiderman: ['Kırmızı Mavi', 'Siyah Kırmızı', 'Siyah Beyaz', 'Pembe Camgöbeği']
};

function tercihOku(anahtar, varsayilan) {
    try {
        var deger = JSON.parse(localStorage.getItem(anahtar));
        return deger === null ? varsayilan : deger;
    } catch (hata) {
        return varsayilan;
    }
}

function temaUygula(ad) {
    if (!temalar.hasOwnProperty(ad)) {
        ad = 'klasik';
    }
    var paletler = tercihOku('hl_palet', {});
    var palet = Number(paletler[ad]) || 1;
    if (palet < 1 || palet > temalar[ad].length) {
        palet = 1;
    }
    document.documentElement.setAttribute('data-tema', ad);
    document.documentElement.setAttribute('data-palet', palet);
    return ad;
}

function paletKaydet(ad, palet) {
    var paletler = tercihOku('hl_palet', {});
    paletler[ad] = palet;
    localStorage.setItem('hl_palet', JSON.stringify(paletler));
    temaUygula(ad);
}

function paletKutusuDoldur(kutu) {
    var ad = document.documentElement.getAttribute('data-tema');
    kutu.innerHTML = '';
    temalar[ad].forEach(function (palet, sira) {
        kutu.add(new Option(palet, sira + 1));
    });
    kutu.value = document.documentElement.getAttribute('data-palet');
}

var seciliTema = temaUygula(tercihOku('hl_tema', 'klasik'));

function modUygula(mod) {
    mod = mod === 'acik' ? 'acik' : 'koyu';
    document.documentElement.setAttribute('data-mod', mod);
    return mod;
}

var seciliMod = modUygula(tercihOku('hl_mod', 'koyu'));

document.addEventListener('DOMContentLoaded', function () {
    var dugme = document.getElementById('mod_dugmesi');
    if (dugme) {
        dugme.addEventListener('click', function () {
            seciliMod = modUygula(seciliMod === 'acik' ? 'koyu' : 'acik');
            localStorage.setItem('hl_mod', JSON.stringify(seciliMod));
        });
    }

    var temaKutusu = document.getElementById('tema_secimi');
    var paletKutusu = document.getElementById('palet_secimi');
    if (temaKutusu && paletKutusu) {
        paletKutusuDoldur(paletKutusu);
        temaKutusu.addEventListener('change', function () {
            paletKutusuDoldur(paletKutusu);
        });
        paletKutusu.addEventListener('change', function () {
            paletKaydet(temaKutusu.value, Number(paletKutusu.value));
        });
    }
});