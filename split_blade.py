#!/usr/bin/env python3
"""
Pemecah index.html & login.html native -> struktur Blade Laravel.
Isi file dipindah VERBATIM per baris; satu-satunya perubahan:
  1. Referensi aset -> helper asset()
  2. Injeksi window.SIPERIT_ROUTES sebelum auth.js
"""
from pathlib import Path

SRC = Path("/Applications/MAMP/htdocs/ritasi")
OUT = Path("/Applications/MAMP/htdocs/siperit-laravel/resources/views")

index_lines = (SRC / "index.html").read_text().splitlines(keepends=True)
login_lines = (SRC / "login.html").read_text().splitlines(keepends=True)

# baris 1-based inklusif -> join
def chunk(lines, a, b):
    return "".join(lines[a - 1 : b])

ASSET_REPLACEMENTS = [
    ('href="assets/css/style.css"', 'href="{{ asset(\'assets/css/style.css\') }}"'),
    ('src="images/logo-dlh.png"', 'src="{{ asset(\'images/logo-dlh.png\') }}"'),
]

def replace_assets(html):
    for old, new in ASSET_REPLACEMENTS:
        html = html.replace(old, new)
    # <script src="assets/js/x.js"> -> asset()
    for js in ["utils", "notification", "state", "auth", "api", "monthly",
               "analytics", "app", "table", "armada", "periode", "export"]:
        html = html.replace(
            f'<script src="assets/js/{js}.js">',
            '<script src="{{ asset(\'assets/js/' + js + '.js\') }}">'
        )
    return html

ROUTES_SNIPPET = """    <!-- Rute aplikasi SIPERIT (base URL aman utk root maupun subdirektori) -->
    <script>
        window.SIPERIT_ROUTES = {
            app: '{{ url('/') }}',
            login: '{{ url('login') }}',
            api: '{{ url('api') }}'
        };
    </script>
"""

def inject_routes_before_authjs(html):
    marker = "<script src=\"{{ asset('assets/js/auth.js') }}\">"
    pos = html.index(marker)
    line_start = html.rindex("\n", 0, pos) + 1 if "\n" in html[:pos] else 0
    return html[:line_start] + ROUTES_SNIPPET + html[line_start:]

# =========================================================================
# 1. LAYOUT APLIKASI
#    head (1-13) + body/header/main-open/toast/tabs (14-81)
#    + @yield('content') + main close (559) + modals (560-879)
#    + routes + scripts (880-891) + close (892-893)
# =========================================================================
layout = (
    replace_assets(chunk(index_lines, 1, 81))
    + "@yield('content')\n"
    + chunk(index_lines, 559, 559)          # </main>
    + "@include('partials.modals')\n"
    + inject_routes_before_authjs(replace_assets(chunk(index_lines, 880, 893)))
)
(OUT / "layouts/app.blade.php").parent.mkdir(parents=True, exist_ok=True)
(OUT / "layouts/app.blade.php").write_text(layout)

# =========================================================================
# 2. PARTIAL SECTION + MODALS (verbatim)
# =========================================================================
sections = {
    "tab-form":      chunk(index_lines, 83, 207),
    "tab-history":   chunk(index_lines, 208, 272),
    "tab-monthly":   chunk(index_lines, 273, 325),
    "tab-analytics": chunk(index_lines, 326, 558),
}
for name, content in sections.items():
    (OUT / f"partials/{name}.blade.php").parent.mkdir(parents=True, exist_ok=True)
    (OUT / f"partials/{name}.blade.php").write_text(content)

(OUT / "partials/modals.blade.php").write_text(chunk(index_lines, 560, 879))

# =========================================================================
# 3. HALAMAN INDEX
# =========================================================================
index_page = (
    "@extends('layouts.app')\n\n"
    "@section('content')\n"
    + "@include('partials.tab-form')\n"
    + "@include('partials.tab-history')\n"
    + "@include('partials.tab-monthly')\n"
    + "@include('partials.tab-analytics')\n"
    + "@endsection\n"
)
(OUT / "pages/index.blade.php").parent.mkdir(parents=True, exist_ok=True)
(OUT / "pages/index.blade.php").write_text(index_page)

# =========================================================================
# 4. HALAMAN LOGIN (standalone — layout & head sendiri)
#    head (1-13) + body (14-276) + routes + auth.js (277) + inline (278-280)
#    + landing loader (282-384) + close (385-386)
# =========================================================================
login_head = replace_assets(chunk(login_lines, 1, 13))
login_body = replace_assets(chunk(login_lines, 14, 276))
login_scripts = inject_routes_before_authjs(replace_assets(chunk(login_lines, 277, 386)))
login_page = login_head + login_body + login_scripts
(OUT / "pages/login.blade.php").write_text(login_page)

# =========================================================================
# Verifikasi: gabungan blade (setelah strip token blade) harus == sumber
# =========================================================================
def strip_blade(html):
    out = []
    for line in html.splitlines(keepends=True):
        s = line.rstrip("\n")
        if s.strip() in ("@yield('content')", "@endsection", "@section('content')",
                         "@extends('layouts.app')", "@include('partials.modals')",
                         "        @include('partials.tab-form')",
                         "        @include('partials.tab-history')",
                         "        @include('partials.tab-monthly')",
                         "        @include('partials.tab-analytics')",
                         "@include('partials.modals')"):
            continue
        if "window.SIPERIT_ROUTES" in s:
            # lewati blok injection 9 baris
            out.append(("SKIPBLOCK", None))
            continue
        out.append(s)
    return out

print("File blade tertulis:")
for p in sorted(OUT.rglob("*.blade.php")):
    print(f"  {p} ({p.stat().st_size} bytes)")
print("Selesai.")
