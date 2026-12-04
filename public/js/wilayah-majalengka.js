// File: public/js/wilayah-majalengka.js
// Daftar kecamatan dan desa/kelurahan di Kabupaten Majalengka (26 kecamatan, 343 desa/kelurahan).
// Sumber: daftar wilayah per kecamatan (jumlah total sama dengan data resmi: 330 desa + 13 kelurahan).
// Kalau ada perubahan wilayah, cukup ubah daftar ini; form Lokasi Angkut mengikutinya otomatis.

const WILAYAH_MAJALENGKA = {
    "Argapura": [
        "Argalingga", "Argamukti", "Cibunut", "Cikaracak",
        "Gunungwangi", "Haurseah", "Heubeulisuk", "Mekarwangi",
        "Sadasari", "Sagara", "Sukadana", "Sukasari Kaler",
        "Sukasari Kidul", "Tejamulya"
    ],
    "Banjaran": [
        "Banjaran", "Cimeong", "Darmalarang", "Genteng",
        "Girimulya", "Hegarmanah", "Kagok", "Kareo",
        "Panyindangan", "Sangiang", "Sindangpala", "Sunia",
        "Sunia Baru"
    ],
    "Bantarujeg": [
        "Babakansari", "Bantarujeg", "Cikidang", "Cimangguhilir",
        "Cinambo", "Cipeundeuy", "Gununglarang", "Haurgeulis",
        "Salawangi", "Silihwangi", "Sindanghurip", "Sukamenak",
        "Wadowetan"
    ],
    "Cigasong": [
        "Baribis", "Batujaya", "Cicenang", "Cigasong",
        "Karayunan", "Kawunghilir", "Kutamanggu", "Simpeureum",
        "Tajur", "Tenjolayar"
    ],
    "Cikijing": [
        "Bagjasari", "Banjaransari", "Cidulang", "Cikijing",
        "Cilancang", "Cipulus", "Cisoka", "Jagasari",
        "Kancana", "Kasturi", "Sindang", "Sindangpanji",
        "Sukamukti", "Sukasari", "Sunalari"
    ],
    "Cingambul": [
        "Cidadap", "Cikondang", "Cimanggu", "Cingambul",
        "Cintaasih", "Ciranjeng", "Kondangmekar", "Maniis",
        "Muktisari", "Nagarakembang", "Rawa", "Sedareja",
        "Wangkelang"
    ],
    "Dawuan": [
        "Balida", "Baturuyuk", "Bojongcideres", "Dawuan",
        "Gandu", "Genteng", "Karanganyar", "Mandapa",
        "Pasirmalati", "Salawana", "Sinarjati"
    ],
    "Jatitujuh": [
        "Babajurang", "Biyawak", "Jatiraga", "Jatitengah",
        "Jatitujuh", "Pangkalanpari", "Panongan", "Panyingkiran",
        "Pasindangan", "Pilangsari", "Putridalem", "Randegan Kulon",
        "Randegan Wetan", "Sumber Kulon", "Sumber Wetan"
    ],
    "Jatiwangi": [
        "Andir", "Burujul Kulon", "Burujul Wetan", "Cibentar",
        "Cibolerang", "Cicadas", "Jatisura", "Jatiwangi",
        "Leuweunggede", "Loji", "Mekarsari", "Pinangraja",
        "Sukaraja Kulon", "Sukaraja Wetan", "Surawangi", "Sutawangi"
    ],
    "Kadipaten": [
        "Babakan Anyar", "Cipaku", "Heuleut", "Kadipaten",
        "Karangsambung", "Liangjulang", "Pagandon"
    ],
    "Kasokandel": [
        "Gandasari", "Girimukti", "Gunungsari", "Jatimulya",
        "Jatisawit", "Kasokandel", "Leuwikidang", "Ranji Kulon",
        "Ranji Wetan", "Wanajaya"
    ],
    "Kertajati": [
        "Babakan", "Bantarjati", "Kertajati", "Kertasari",
        "Kertawinangun", "Mekarjaya", "Mekarmulya", "Pakubeureum",
        "Palasah", "Pasiripis", "Sahbandar", "Sukakerta",
        "Sukamulya", "Sukawana"
    ],
    "Lemahsugih": [
        "Bangbayang", "Borogojol", "Cibulan", "Cigaleuh",
        "Cipasung", "Cisalak", "Dayeuhwangi", "Kalapadua",
        "Kepuh", "Lemahputih", "Lemahsugih", "Margajaya",
        "Mekarmulya", "Mekarwangi", "Padarek", "Sadawangi",
        "Sinargalih", "Sukajadi", "Sukamaju"
    ],
    "Leuwimunding": [
        "Ciparay", "Heuleut", "Karangasem", "Lame",
        "Leuwikujang", "Leuwimunding", "Mindi", "Mirat",
        "Nanggerang", "Parakan", "Parungjaya", "Patuanan",
        "Rajawangi", "Tanjungsari"
    ],
    "Ligung": [
        "Ampel", "Bantarwaru", "Beber", "Beusi",
        "Buntu", "Cibogor", "Gandawesi", "Kedungkencana",
        "Kedungsari", "Kertasari", "Kodasari", "Leuweunghapit",
        "Leuwiliang Baru", "Ligung", "Ligung Lor", "Majasari",
        "Sukawera", "Tegalaren", "Wanasalam"
    ],
    "Maja": [
        "Anggrawati", "Banjaran", "Cengal", "Cicalung",
        "Cieurih", "Cihaur", "Cipicung", "Kartabasuki",
        "Maja Selatan", "Maja Utara", "Malongpong", "Nunuk Baru",
        "Pageraji", "Paniis", "Pasanggrahan", "Sindangkerta",
        "Tegalsari", "Wanahayu"
    ],
    "Majalengka": [
        "Babakan Jawa", "Cibodas", "Cicurug", "Cijati",
        "Cikasarung", "Kawunggirang", "Kulur", "Majalengka Kulon",
        "Majalengka Wetan", "Munjul", "Sidamukti", "Sindangkasih",
        "Tarikolot", "Tonjong"
    ],
    "Malausma": [
        "Banyusari", "Buninagara", "Cimuncang", "Ciranca",
        "Girimukti", "Jagamulya", "Kramat Jaya", "Lebakwangi",
        "Malausma", "Sukadana", "Werasari"
    ],
    "Palasah": [
        "Buniwangi", "Cisambeng", "Enggalwangi", "Karamat",
        "Majasuka", "Palasah", "Pasir", "Sindanghaji",
        "Sindangwasa", "Tarikolot", "Trajaya", "Waringin",
        "Weragati"
    ],
    "Panyingkiran": [
        "Bantrangsana", "Bonang", "Cijurey", "Jatipamor",
        "Jatiserang", "Karyamukti", "Leuwiseeng", "Panyingkiran",
        "Pasirmuncang"
    ],
    "Rajagaluh": [
        "Babakankareo", "Cipinang", "Cisetu", "Kumbung",
        "Pajajar", "Payung", "Rajagaluh", "Rajagaluh Kidul",
        "Rajagaluh Lor", "Sadomas", "Sindangpano", "Singawada",
        "Teja"
    ],
    "Sindang": [
        "Bayureja", "Garawastu", "Gunungkuning", "Indrakila",
        "Pasirayu", "Sangkanhurip", "Sindang"
    ],
    "Sindangwangi": [
        "Balagedog", "Bantaragung", "Buahkapas", "Jerukleueut",
        "Lengkong Kulon", "Lengkong Wetan", "Leuwilaja", "Padaherang",
        "Sindangwangi", "Ujungberung"
    ],
    "Sukahaji": [
        "Babakanmanjeti", "Candrajaya", "Cikalong", "Cikeusik",
        "Cikoneng", "Ciomas", "Jayi", "Nanggewer",
        "Padahanten", "Palabuan", "Salagedang", "Sukahaji",
        "Tanjungsari"
    ],
    "Sumberjaya": [
        "Banjaran", "Bongas Kulon", "Bongas Wetan", "Cidenok",
        "Garawangi", "Gelok Mulya", "Lojikobong", "Pancaksuji",
        "Paningkiran", "Panjalin Kidul", "Panjalin Lor", "Parapatan",
        "Rancaputat", "Sepat", "Sumberjaya"
    ],
    "Talaga": [
        "Argasari", "Campaga", "Cibeureum", "Cicanir",
        "Cikeusal", "Ganeas", "Gunungmanik", "Jatipamor",
        "Kertahayu", "Lampuyang", "Margamukti", "Mekarhurip",
        "Mekarraharja", "Salado", "Sukaperna", "Talaga Kulon",
        "Talaga Wetan"
    ]
};