var temalar = { kirmizi: '#EB1616', zumrut: '#10A56A', altin: '#C9950C', buz: '#1E90D6' };
var filtreAlanlari = ['oda', 'tur', 'durum'];

function tercihOku(anahtar, varsayilan) {
    try {
        var deger = JSON.parse(localStorage.getItem(anahtar));
        return deger === null ? varsayilan : deger;
    } catch (hata) {
        return varsayilan;
    }
}

function tercihKaydet(anahtar, deger) {
    localStorage.setItem(anahtar, JSON.stringify(deger));
}

function temaUygula(ad) {
    if (!temalar[ad]) {
        ad = 'kirmizi';
    }
    document.documentElement.style.setProperty('--primary', temalar[ad]);
    return ad;
}

var seciliTema = temaUygula(tercihOku('hl_tema', 'kirmizi'));
var temaKutusu = document.getElementById('tema_secimi');

if (temaKutusu) {
    temaKutusu.value = seciliTema;
    temaKutusu.addEventListener('change', function () {
        tercihKaydet('hl_tema', temaUygula(temaKutusu.value));
    });
}

var filtreAlani = document.getElementById('filtre_alani');

if (filtreAlani) {
    var satirlar = document.querySelectorAll('tr[data-id]');
    var sadeceFavori = document.getElementById('sadece_favori');
    var favoriler = tercihOku('hl_favoriler', []);
    var kayitliFiltre = tercihOku('hl_filtre', {});

    if (!Array.isArray(favoriler)) {
        favoriler = [];
    }

    filtreAlanlari.forEach(function (alan) {
        var kutu = document.getElementById('filtre_' + alan);
        kutu.value = kayitliFiltre[alan] || '';
    });
    sadeceFavori.checked = kayitliFiltre.favori === true;

    function yildizlariCiz() {
        satirlar.forEach(function (satir) {
            var favori = favoriler.indexOf(satir.dataset.id) !== -1;
            satir.querySelector('.favori-dugmesi i').className = favori ? 'fas fa-star text-warning' : 'far fa-star';
        });
    }

    function filtrele() {
        var gorunenSayisi = 0;

        satirlar.forEach(function (satir) {
            var uygun = filtreAlanlari.every(function (alan) {
                var secilen = document.getElementById('filtre_' + alan).value;
                return secilen === '' || satir.dataset[alan] === secilen;
            });

            if (sadeceFavori.checked && favoriler.indexOf(satir.dataset.id) === -1) {
                uygun = false;
            }

            satir.classList.toggle('d-none', !uygun);
            if (uygun) {
                gorunenSayisi++;
            }
        });

        document.getElementById('sonuc_yok').classList.toggle('d-none', gorunenSayisi > 0);
    }

    function filtreKaydet() {
        var filtre = { favori: sadeceFavori.checked };
        filtreAlanlari.forEach(function (alan) {
            filtre[alan] = document.getElementById('filtre_' + alan).value;
        });
        tercihKaydet('hl_filtre', filtre);
    }

    filtreAlani.addEventListener('change', function () {
        filtreKaydet();
        filtrele();
    });

    document.getElementById('filtre_temizle').addEventListener('click', function () {
        filtreAlanlari.forEach(function (alan) {
            document.getElementById('filtre_' + alan).value = '';
        });
        sadeceFavori.checked = false;
        filtreKaydet();
        filtrele();
    });

    satirlar.forEach(function (satir) {
        satir.querySelector('.favori-dugmesi').addEventListener('click', function () {
            var sira = favoriler.indexOf(satir.dataset.id);
            if (sira === -1) {
                favoriler.push(satir.dataset.id);
            } else {
                favoriler.splice(sira, 1);
            }
            tercihKaydet('hl_favoriler', favoriler);
            yildizlariCiz();
            filtrele();
        });
    });

    yildizlariCiz();
    filtrele();
}