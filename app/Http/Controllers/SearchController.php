<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use App\Models\Berita;
use App\Models\Dokumen;
use App\Models\GaleriFoto;
use App\Models\GaleriVideo;
use App\Models\Inovasi;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SearchController extends Controller
{
    /** Maksimal hasil yang ditampilkan per kategori. */
    private const PER_GROUP = 5;

    /** Panjang maksimal kata kunci yang diproses. */
    private const MAX_QUERY_LENGTH = 100;

    /**
     * Halaman hasil pencarian global (dipakai search bar di beranda).
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $q = mb_substr($q, 0, self::MAX_QUERY_LENGTH);

        $results = $q === '' ? [] : $this->cari($q);
        $total = array_sum(array_map(fn (array $group) => count($group['items']), $results));

        return view('Client.search', compact('q', 'results', 'total'));
    }

    /**
     * Cari kata kunci di seluruh konten publik yang bisa dicari.
     *
     * @return array<string, array{icon: string, items: array<int, array<string, string>>, more_url: string}>
     */
    private function cari(string $q): array
    {
        // Escape karakter wildcard LIKE supaya diketik apa adanya (driver MongoDB
        // menerjemahkan "like" menjadi regex, escapes ini didukung driver).
        $like = '%'.addcslashes($q, '\\%_').'%';
        $results = [];

        $berita = Berita::query()
            ->where(fn ($w) => $w->where('judul', 'like', $like)->orWhere('isi', 'like', $like))
            ->orderBy('tanggal', 'desc')
            ->limit(self::PER_GROUP)
            ->get()
            ->map(fn ($b) => $this->item(
                icon: 'fa-newspaper',
                title: (string) $b->judul,
                url: $b->slug ? route('client.berita.detail', $b->slug) : route('client.berita'),
                excerpt: $this->excerpt($b->isi),
                meta: $this->tanggal($b->tanggal),
            ));

        $artikel = Artikel::query()
            ->where(fn ($w) => $w->where('judul', 'like', $like)->orWhere('isi', 'like', $like))
            ->orderBy('tanggal', 'desc')
            ->limit(self::PER_GROUP)
            ->get()
            ->map(fn ($a) => $this->item(
                icon: 'fa-book-open',
                title: (string) $a->judul,
                url: $a->slug ? route('client.artikel.detail', $a->slug) : route('client.artikel'),
                excerpt: $this->excerpt($a->isi),
                meta: $this->tanggal($a->tanggal),
            ));

        $dokumen = Dokumen::query()
            ->where(fn ($w) => $w->where('judul', 'like', $like)
                ->orWhere('nomor', 'like', $like)
                ->orWhere('keterangan', 'like', $like))
            ->orderBy('tahun', 'desc')
            ->limit(self::PER_GROUP)
            ->get()
            ->map(fn ($d) => $this->item(
                icon: 'fa-file-lines',
                title: (string) $d->judul,
                url: route('client.dokumen.lihat', (string) $d->_id),
                excerpt: $this->excerpt($d->keterangan ?: $d->nomor),
                meta: trim(($d->kategori ? $d->kategori.' • ' : '').($d->tahun ? (string) $d->tahun : '')),
            ));

        $inovasi = Inovasi::query()
            ->where(fn ($w) => $w->where('judul', 'like', $like)->orWhere('isi', 'like', $like))
            ->orderBy('tanggal', 'desc')
            ->limit(self::PER_GROUP)
            ->get()
            ->map(fn ($i) => $this->item(
                icon: 'fa-lightbulb',
                title: (string) $i->judul,
                url: $i->slug ? route('client.inovasi.detail', $i->slug) : route('client.inovasi'),
                excerpt: $this->excerpt($i->isi),
                meta: $this->tanggal($i->tanggal),
            ));

        $foto = GaleriFoto::query()
            ->where('judul', 'like', $like)
            ->orderBy('tanggal', 'desc')
            ->limit(self::PER_GROUP)
            ->get()
            ->map(fn ($f) => $this->item(
                icon: 'fa-image',
                title: (string) $f->judul,
                url: route('client.galeri.foto', ['q' => $q]),
                meta: $this->tanggal($f->tanggal),
            ));

        $video = GaleriVideo::query()
            ->where('judul', 'like', $like)
            ->orderBy('tanggal', 'desc')
            ->limit(self::PER_GROUP)
            ->get()
            ->map(fn ($v) => $this->item(
                icon: 'fa-video',
                title: (string) $v->judul,
                url: route('client.galeri.video', ['q' => $q]),
                meta: $this->tanggal($v->tanggal),
            ));

        $layanan = $this->cariArray(PelayananController::daftar(), 'judul', 'deskripsi', $q)
            ->map(fn ($l) => $this->item(
                icon: 'fa-list-check',
                title: (string) $l['judul'],
                url: route($l['route']),
                excerpt: $this->excerpt($l['deskripsi']),
                meta: 'Layanan publik',
            ));

        $faq = $this->cariArray(FaqController::daftar(), 'question', 'answer', $q, 'category')
            ->map(fn ($f, $index) => $this->item(
                icon: 'fa-circle-question',
                title: (string) $f['question'],
                url: route('client.faq', ['q' => $q]).'#faq-'.$index,
                excerpt: $this->excerpt($f['answer']),
                meta: (string) $f['category'],
            ));

        $groups = [
            'Berita' => [$berita, 'fa-newspaper', route('client.berita', ['q' => $q])],
            'Artikel' => [$artikel, 'fa-book-open', route('client.artikel', ['q' => $q])],
            'Layanan' => [$layanan, 'fa-list-check', route('pelayanan.index')],
            'Dokumen' => [$dokumen, 'fa-file-lines', route('client.dokumen', ['q' => $q])],
            'Inovasi' => [$inovasi, 'fa-lightbulb', route('client.inovasi', ['q' => $q])],
            'Galeri Foto' => [$foto, 'fa-image', route('client.galeri.foto', ['q' => $q])],
            'Galeri Video' => [$video, 'fa-video', route('client.galeri.video', ['q' => $q])],
            'FAQ' => [$faq, 'fa-circle-question', route('client.faq', ['q' => $q])],
        ];

        foreach ($groups as $label => [$items, $icon, $moreUrl]) {
            if ($items->isNotEmpty()) {
                $results[$label] = [
                    'icon' => $icon,
                    'items' => $items->all(),
                    'more_url' => $moreUrl,
                ];
            }
        }

        return $results;
    }

    /**
     * Filter array statis (layanan/FAQ) berdasarkan beberapa field teks.
     */
    private function cariArray(array $data, string $judul, string $isi, string $q, ?string $extra = null): Collection
    {
        $keyword = mb_strtolower($q);

        return collect($data)
            ->filter(function (array $row) use ($judul, $isi, $extra, $keyword) {
                $teks = mb_strtolower((string) $row[$judul].' '.(string) $row[$isi]
                    .($extra ? ' '.(string) ($row[$extra] ?? '') : ''));

                return str_contains($teks, $keyword);
            })
            ->take(self::PER_GROUP);
    }

    /**
     * Satu baris hasil pencarian.
     *
     * @return array<string, string>
     */
    private function item(string $icon, string $title, string $url, string $excerpt = '', string $meta = ''): array
    {
        return [
            'icon' => $icon,
            'title' => $title,
            'url' => $url,
            'excerpt' => $excerpt,
            'meta' => $meta,
        ];
    }

    /** Ringkasan teks tanpa tag HTML. */
    private function excerpt(mixed $text, int $limit = 150): string
    {
        if (is_array($text)) {
            $text = implode(' ', array_map('strval', $text));
        }

        $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $text)));

        return $text === '' ? '' : Str::limit($text, $limit, '…');
    }

    /** Tanggal dalam format Indonesia, aman jika kosong. */
    private function tanggal(mixed $tanggal): string
    {
        return $tanggal?->locale('id')->translatedFormat('d F Y') ?? '';
    }
}
