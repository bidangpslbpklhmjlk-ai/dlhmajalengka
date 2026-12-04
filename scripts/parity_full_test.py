#!/usr/bin/env python3
"""
Suite uji paritas menyeluruh: PHP Native (MAMP :8888) vs Laravel (:8001).
Kedua backend membaca/menulis DB MySQL yang sama (db_ritasi), memakai
tanggal uji terpisah agar tidak saling mengganggu, dengan normalisasi
token backend-spesifik (ID auto-increment, tanggal, nopol, email uji).

Jalankan: python3 scripts/parity_full_test.py [--bersihkan]
"""
import json
import re
import sys
import urllib.error
import urllib.request

N = "http://localhost:8888/ritasi/api"
L = "http://127.0.0.1:8001/api"

PASS, FAILS = [], []

def call(url, method="GET", payload=None):
    data = json.dumps(payload).encode() if payload is not None else None
    req = urllib.request.Request(url, method=method, data=data,
                                 headers={"Content-Type": "application/json"})
    try:
        with urllib.request.urlopen(req, timeout=15) as r:
            return json.load(r), r.status
    except urllib.error.HTTPError as e:
        return json.load(e), e.code

# ---------- normalisasi ----------
TOKENS = [("TEST 801", "NP"), ("TEST 802", "NP"), ("TESTNADA", "NP"),
          ("2020-07-01", "DK"), ("2020-07-02", "DK"), ("2020-08-01", "DK"), ("2020-08-02", "DK"),
          ("uji_n@test.id", "EM"), ("uji_l@test.id", "EM")]
def norm(obj):
    s = json.dumps(obj)
    for a, b in TOKENS:
        s = s.replace(a, b)
    s = re.sub(r'"(period_id|transaction_id|deleted_period_id|db_id|id)":\s*(\d+|"period_\d+"|"db_\d+")', r'"\1":"X"', s)
    s = re.sub(r'"(savedAt|updatedAt)":\s*"[^"]*"', r'"\1":"TS"', s)
    return json.loads(s)

def cmp(name, a, b):
    ok = norm(a[0]) == norm(b[0]) and a[1] == b[1]
    (PASS if ok else FAILS).append(name)
    if ok:
        print(f"  {name}: IDENTIK ✓")
    else:
        print(f"  {name}: BEDA ✗  (native [{a[1]}] vs laravel [{b[1]}])")
        print(f"    native : {json.dumps(a[0])[:220]}")
        print(f"    laravel: {json.dumps(b[0])[:220]}")
    return ok

def ok(name, cond):
    (PASS if cond else FAILS).append(name)
    print(f"  {name}: {'OK ✓' if cond else 'GAGAL ✗'}")
    return cond

# =========================================================================
print("=== A. READ PARITAS ===")
cmp("health", call(f"{N}/test_koneksi.php"), call(f"{L}/health"))
cmp("armada", call(f"{N}/master_armada.php"), call(f"{L}/armada"))
cmp("riwayat", call(f"{N}/get_riwayat.php"), call(f"{L}/riwayat"))
riw = call(f"{N}/get_riwayat.php")[0]["data"]
pid, dk = riw[0]["db_id"], riw[0]["dateKey"]
cmp(f"periode by id ({pid})", call(f"{N}/get_periode.php?period_id={pid}"), call(f"{L}/periode?period_id={pid}"))
cmp("periode by date_key tertutup", call(f"{N}/get_periode.php?date_key={dk}"), call(f"{L}/periode?date_key={dk}"))
cmp("periode date_key kosong (hari ini)", call(f"{N}/get_periode.php"), call(f"{L}/periode"))
cmp("periode date_key kosong eksplisit", call(f"{N}/get_periode.php?date_key="), call(f"{L}/periode?date_key="))
cmp("periode id tidak ada", call(f"{N}/get_periode.php?period_id=999999"), call(f"{L}/periode?period_id=999999"))

# =========================================================================
print("=== B. AUTH PARITAS ===")
cmp("login kosong (400)", call(f"{N}/login.php", "POST", {}), call(f"{L}/login", "POST", {}))
cmp("login email tak ada (404)", call(f"{N}/login.php", "POST", {"email": "noone@x.id", "password": "a"}),
    call(f"{L}/login", "POST", {"email": "noone@x.id", "password": "a"}))
cmp("login password salah (401)", call(f"{N}/login.php", "POST", {"email": "abdulhakim12@gmail.com", "password": "xxxx"}),
    call(f"{L}/login", "POST", {"email": "abdulhakim12@gmail.com", "password": "xxxx"}))
cmp("login plaintext seed (200)", call(f"{N}/login.php", "POST", {"email": "admin@dlh.majalengka.go.id", "password": "jojojojoj"}),
    call(f"{L}/login", "POST", {"email": "admin@dlh.majalengka.go.id", "password": "jojojojoj"}))
cmp("register kosong (400)", call(f"{N}/register.php", "POST", {}), call(f"{L}/register", "POST", {}))
cmp("register parsial (422)", call(f"{N}/register.php", "POST", {"fullname": "X"}), call(f"{L}/register", "POST", {"fullname": "X"}))

# =========================================================================
print("=== C. CRUD CYCLE (tanggal uji terpisah per backend) ===")
for i in range(2):
    cmp(f"kedatangan rit-{i+1}",
        call(f"{N}/simpan_kedatangan.php", "POST", {"tanggal": "2020-07-01", "nopol": "TEST 801", "sopir": "SOPIR A", "tonase": 1.5, "sumber": "PASAR UJI"}),
        call(f"{L}/kedatangan", "POST", {"tanggal": "2020-07-02", "nopol": "TEST 802", "sopir": "SOPIR A", "tonase": 1.5, "sumber": "PASAR UJI"}))
# kedatangan tanpa sumber & tonase (nilai default native: KEDATANGAN TPA / 2.5)
cmp("kedatangan default sumber+tonase",
    call(f"{N}/simpan_kedatangan.php", "POST", {"tanggal": "2020-07-01", "nopol": "TEST 801", "sopir": "SOPIR A"}),
    call(f"{L}/kedatangan", "POST", {"tanggal": "2020-07-02", "nopol": "TEST 802", "sopir": "SOPIR A"}))

payload = lambda dk, np, idform="period_0": {
    "id": idform, "dateKey": dk, "title": f"PERIODE UJI {dk}", "is_closed": 0,
    "categories": [
        {"name": "arm roll", "trucks": [  # kategori huruf kecil -> harus upper-match
            {"nopol": np, "sopir": "SOPIR A", "rit": 3, "tonase": 4.2, "sources": ["PASAR UJI", "PASAR SAWANGAN", "RS UJI"]},
            {"nopol": "", "sopir": "", "rit": 0, "sources": [""]}  # baris kosong -> dilewati
        ]},
        {"name": "D TRUCK", "trucks": []}, {"name": "APV", "trucks": []},
        {"name": "BECAK MOTOR", "trucks": []}, {"name": "LAINNYA", "trucks": []}
    ]}
cmp("save periode (id=period_N, kategori lowercase, baris kosong)",
    call(f"{N}/save_periode_data.php", "POST", payload("2020-08-01", "TEST 801")),
    call(f"{L}/periode", "POST", payload("2020-08-02", "TEST 802")))
cmp("muat ulang periode tersimpan",
    call(f"{N}/get_periode.php?date_key=2020-08-01"),
    call(f"{L}/periode?date_key=2020-08-02"))
b_load = call(f"{L}/periode?date_key=2020-08-02")[0]["data"]
tr = b_load["categories"][0]["trucks"]
ok("konten: 1 truck, rit=3, tonase=4.2, 3 sumber terurut",
   len(tr) == 1 and tr[0]["rit"] == 3 and tr[0]["tonase"] == 4.2
   and tr[0]["sources"] == ["PASAR UJI", "PASAR SAWANGAN", "RS UJI"])
ok("baris kosong tidak tersimpan", len(tr) == 1)

cmp("close periode", call(f"{N}/close_periode.php", "POST", {"date_key": "2020-08-01"}),
    call(f"{L}/periode/close", "POST", {"date_key": "2020-08-02"}))

# --- proteksi: periode tertutup tidak boleh terbuka kembali ---
save_open = lambda dk, np: payload(dk, np, "period_0") | {"is_closed": 0}
a = call(f"{N}/save_periode_data.php", "POST", save_open("2020-08-01", "TEST 801"))
b = call(f"{L}/periode", "POST", save_open("2020-08-02", "TEST 802"))
cmp("re-save periode tertutup (tetap tertutup)", a, b)
# Muat by period_id (muat by date_key pada periode tertutup memang kosong — perilaku native)
a_state = call(f"{N}/get_periode.php?period_id={a[0]['period_id']}")[0]["data"]
b_state = call(f"{L}/periode?period_id={b[0]['period_id']}")[0]["data"]
ok("status tetap is_closed=1 setelah re-save (muat by id)", a_state["is_closed"] == 1 and b_state["is_closed"] == 1)
ok("transaksi re-save tetap tersinkron", len(a_state["categories"][0]["trucks"]) == 1 and len(b_state["categories"][0]["trucks"]) == 1)
cmp("muat ulang after re-save identik", (a_state, 200), (b_state, 200))

cmp("delete periode", call(f"{N}/delete_periode.php", "POST", {"date_key": "2020-08-01"}),
    call(f"{L}/periode/delete", "POST", {"date_key": "2020-08-02"}))
call(f"{N}/delete_periode.php", "POST", {"date_key": "2020-07-01"})
call(f"{L}/periode/delete", "POST", {"date_key": "2020-07-02"})
cmp("delete tanpa param (400)", call(f"{N}/delete_periode.php", "POST", {}), call(f"{L}/periode/delete", "POST", {}))
cmp("save payload kosong (500)", call(f"{N}/save_periode_data.php", "POST", {}), call(f"{L}/periode", "POST", {}))

# =========================================================================
print("=== D. REGISTER + PROFILE (akun uji) ===")
reg = lambda em: {"fullname": "PENGUJI UJI", "email": em, "phone": "0800000000", "password": "passUji@12345"}
cmp("register", call(f"{N}/register.php", "POST", reg("uji_n@test.id")), call(f"{L}/register", "POST", reg("uji_l@test.id")))
cmp("register duplikat (409)", call(f"{N}/register.php", "POST", reg("uji_n@test.id")), call(f"{L}/register", "POST", reg("uji_n@test.id")))
cmp("profile update", call(f"{N}/profile.php", "POST", {"email": "uji_n@test.id", "fullname": "PENGUJI DIUBAH", "phone": "08111", "bio": "BIO UJI"}),
    call(f"{L}/profile", "POST", {"email": "uji_l@test.id", "fullname": "PENGUJI DIUBAH", "phone": "08111", "bio": "BIO UJI"}))
cmp("profile kosong (422)", call(f"{N}/profile.php", "POST", {}), call(f"{L}/profile", "POST", {}))
r, s = call(f"{L}/login", "POST", {"email": "uji_l@test.id", "password": "passUji@12345"})
ok("login akun hasil register + hash bcrypt", r["success"] and s == 200 and r["user"]["fullname"] == "PENGUJI DIUBAH")

# =========================================================================
print("=== E. VALIDASI KEDATANGAN ===")
cmp("kedatangan tanpa tanggal (422)", call(f"{N}/simpan_kedatangan.php", "POST", {"nopol": "X", "sopir": "Y"}),
    call(f"{L}/kedatangan", "POST", {"nopol": "X", "sopir": "Y"}))
cmp("kedatangan tanggal masa depan (422)", call(f"{N}/simpan_kedatangan.php", "POST", {"tanggal": "2030-01-01", "nopol": "X", "sopir": "Y"}),
    call(f"{L}/kedatangan", "POST", {"tanggal": "2030-01-01", "nopol": "X", "sopir": "Y"}))
cmp("kedatangan kosong (400 format)", call(f"{N}/simpan_kedatangan.php", "POST", {}), call(f"{L}/kedatangan", "POST", {}))

# =========================================================================
print("=== F. PEMBERSIHAN DATA UJI ===")
CLEAN_SQL = ('DELETE FROM periods WHERE date_key IN ("2020-07-01","2020-07-02","2020-08-01","2020-08-02","2020-09-01","2020-09-02");'
             'DELETE FROM trucks WHERE nopol LIKE "TEST 80%" OR nopol = "UJI HARI" OR nopol LIKE "RELTEST%";'
             'DELETE FROM users WHERE email LIKE "uji_%";'
             'DELETE x FROM ritasi_transactions x LEFT JOIN periods p ON x.period_id = p.id WHERE p.id IS NULL;'
             'DELETE s FROM ritasi_sources s LEFT JOIN ritasi_transactions x ON s.transaction_id = x.id WHERE x.id IS NULL;')
import subprocess
r = subprocess.run(["php", "-r",
    '$pdo = new PDO("mysql:host=127.0.0.1;port=8889;dbname=db_ritasi","root","root");'
    'foreach (explode(";", $argv[1]) as $q) { if (trim($q)) $pdo->exec($q); }'
    '$base = ["categories_truck"=>5,"trucks"=>15,"periods"=>6,"ritasi_transactions"=>16,"ritasi_sources"=>23,"users"=>2];'
    '$bad = 0; foreach ($base as $t=>$e) { $c = $pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn(); if ($c != $e) { echo "$t: $c (harus $e)\\n"; $bad++; } }'
    'echo $bad === 0 ? "SNAPSHOT PULIH\\n" : "$bad TABEL TIDAK PULIH\\n"; exit($bad ? 1 : 0);',
    CLEAN_SQL], capture_output=True, text=True)
ok("data uji dibersihkan & snapshot pulih", r.returncode == 0)
print("  " + r.stdout.strip().replace("\n", "\n  "))

# =========================================================================
print(f"HASIL: {len(PASS)} LOLOS, {len(FAILS)} GAGAL")
if FAILS:
    print("Gagal:", *FAILS, sep="\n  - ")
sys.exit(1 if FAILS else 0)
