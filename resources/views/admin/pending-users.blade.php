<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Persetujuan Akun - SIREKAP DLH Majalengka</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="min-h-screen bg-gray-100 text-gray-800">
    <header class="bg-emerald-700 text-white shadow">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4">
            <div>
                <h1 class="text-lg font-bold">Persetujuan Akun Petugas</h1>
                <p class="text-xs text-emerald-100">SIREKAP DLH Kabupaten Majalengka</p>
            </div>
            <a href="{{ route('dashboard') }}" class="rounded-lg bg-emerald-900 px-4 py-2 text-sm font-bold hover:bg-emerald-950">
                Kembali ke Dashboard
            </a>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-8">
        @if (session('status'))
            <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">
                {{ session('status') }}
            </div>
        @endif

        <section class="overflow-hidden rounded-xl bg-white shadow">
            <div class="border-b border-gray-200 px-5 py-4">
                <h2 class="font-bold">Permohonan Menunggu</h2>
                <p class="mt-1 text-sm text-gray-600">Akun yang disetujui baru dapat masuk setelah persetujuan admin.</p>
            </div>

            @if ($pendingUsers->isEmpty())
                <p class="px-5 py-10 text-center text-sm text-gray-500">Tidak ada permohonan akun yang menunggu.</p>
            @else
                <div class="divide-y divide-gray-200">
                    @foreach ($pendingUsers as $pendingUser)
                        <article class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="font-semibold">{{ $pendingUser->name }}</h3>
                                <p class="text-sm text-gray-600">{{ $pendingUser->email }}</p>
                                <p class="text-xs text-gray-500">
                                    Mendaftar {{ $pendingUser->created_at?->format('d/m/Y H:i') ?? '—' }}
                                </p>
                            </div>
                            <div class="flex gap-2">
                                <form action="{{ route('admin.users.approve', $pendingUser) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-800">
                                        <i class="fas fa-check mr-1"></i> Setujui
                                    </button>
                                </form>
                                <form action="{{ route('admin.users.reject', $pendingUser) }}" method="POST"
                                    onsubmit="return confirm('Tolak dan hapus permohonan akun ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-bold text-white hover:bg-red-700">
                                        <i class="fas fa-xmark mr-1"></i> Tolak
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </main>
</body>
</html>
