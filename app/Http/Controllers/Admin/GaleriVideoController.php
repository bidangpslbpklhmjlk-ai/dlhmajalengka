<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GaleriVideo;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GaleriVideoController extends Controller
{
    private const MESSAGES = [
        'file.uploaded' => 'Video gagal diunggah. Ukuran kemungkinan melebihi batas server (cek upload_max_filesize dan post_max_size di php.ini).',
        'file.max'      => 'Ukuran video maksimal 50 MB.',
        'file.mimes'    => 'Format video harus MP4, WEBM, atau OGG.',
    ];

    public function index()
    {
        $videos = GaleriVideo::orderBy('tanggal', 'desc')->paginate(10);

        return view('Admin.galeri-video', compact('videos'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'judul'       => 'required|string|max:255',
            'tanggal'     => 'required|date',
            'sumber'      => 'required|in:lokal,youtube',
            'file'        => 'required_if:sumber,lokal|nullable|file|mimes:mp4,webm,ogg|max:51200',
            'youtube_url' => 'required_if:sumber,youtube|nullable|string|max:255',
            // Sampul wajib untuk video unggahan; untuk YouTube otomatis dari YouTube
            'thumbnail'   => 'required_if:sumber,lokal|nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ], self::MESSAGES);

        $youtubeId = null;
        if ($data['sumber'] === 'youtube') {
            $youtubeId = $this->youtubeId($data['youtube_url'] ?? null);
            if (!$youtubeId) {
                return back()->withErrors(['youtube_url' => 'Link YouTube tidak valid. Contoh: https://www.youtube.com/watch?v=xxxxxxxxxxx'])->withInput();
            }
        }

        GaleriVideo::create([
            'judul'      => $data['judul'],
            'sumber'     => $data['sumber'],
            'tanggal'    => Carbon::parse($data['tanggal'])->setTimeFrom(now()),
            'youtube_id' => $youtubeId,
            'file'       => $data['sumber'] === 'lokal' ? $request->file('file')->store('galeri/video-file', 'assets_img') : null,
            'thumbnail'  => $request->hasFile('thumbnail') ? $request->file('thumbnail')->store('galeri/video-thumb', 'assets_img') : null,
        ]);

        return redirect()->route('admin.galeri.video.index')->with('success', 'Video berhasil ditambahkan!');
    }

    // Jenis sumber (lokal/youtube) tidak bisa diubah setelah dibuat
    public function update(Request $request, $id)
    {
        $video = GaleriVideo::findOrFail($id);
        $isYoutube = $video->isYoutube();

        $data = $request->validate([
            'judul'       => 'required|string|max:255',
            'tanggal'     => 'required|date',
            'file'        => 'nullable|file|mimes:mp4,webm,ogg|max:51200',
            'youtube_url' => ($isYoutube ? 'required' : 'nullable') . '|string|max:255',
            'thumbnail'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ], self::MESSAGES);

        $payload = [
            'judul'   => $data['judul'],
            'tanggal' => Carbon::parse($data['tanggal'])->setTimeFrom($video->tanggal ?? now()),
        ];

        if ($isYoutube) {
            $youtubeId = $this->youtubeId($data['youtube_url'] ?? null);
            if (!$youtubeId) {
                return back()->withErrors(['youtube_url' => 'Link YouTube tidak valid.'])->withInput();
            }
            $payload['youtube_id'] = $youtubeId;
        } elseif ($request->hasFile('file')) {
            if ($video->file) {
                Storage::disk('assets_img')->delete($video->file);
            }
            $payload['file'] = $request->file('file')->store('galeri/video-file', 'assets_img');
        }

        if ($request->hasFile('thumbnail')) {
            if ($video->thumbnail) {
                Storage::disk('assets_img')->delete($video->thumbnail);
            }
            $payload['thumbnail'] = $request->file('thumbnail')->store('galeri/video-thumb', 'assets_img');
        }

        $video->update($payload);

        return redirect()->back()->with('success', 'Video berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $video = GaleriVideo::findOrFail($id);

        foreach ([$video->file, $video->thumbnail] as $path) {
            if ($path) {
                Storage::disk('assets_img')->delete($path);
            }
        }
        $video->delete();

        return redirect()->back()->with('success', 'Video berhasil dihapus!');
    }

    // Ambil ID video (11 karakter) dari berbagai bentuk link YouTube
    private function youtubeId(?string $url): ?string
    {
        $url = trim((string) $url);

        if (preg_match('~^[A-Za-z0-9_-]{11}$~', $url)) {
            return $url;
        }

        if (preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})~', $url, $m)) {
            return $m[1];
        }

        return null;
    }
}
