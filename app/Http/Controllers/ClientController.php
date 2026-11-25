<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BaganStruktur;
use App\Models\Berita;
use App\Models\Dokumen;

class ClientController extends Controller
{
    public function showBagan()
    {
         $all = BaganStruktur::orderBy('order', 'asc')->get();

        $leader           = $all->firstWhere('category', 'leader');
        $sekretaris       = $all->firstWhere('category', 'sekretaris');
        $fungsionalDinas  = $all->where('category', 'fungsional_dinas')->values();
        $sekretariat      = $all->where('category', 'sekretariat')->values();
        $bidangs          = $all->where('category', 'bidang')->values();

        // Fungsional per bidang, dikelompokkan berdasarkan id Kepala Bidang
        $fungsionalBidang = $all->where('category', 'fungsional_bidang')
            ->groupBy(fn ($item) => (string) $item->parent_id);

        return view('Client.bagan', compact(
            'leader', 'sekretaris', 'fungsionalDinas', 'sekretariat', 'bidangs', 'fungsionalBidang'
        ));
    }
        public function indexDokumen(Request $request)
        {
            $search = $request->input('search');
            $dokumens = Dokumen::when($search, function($query, $search) {
                return $query->where('nama_dokumen', 'like', "%{$search}%");
            })->latest()->paginate(10);

            return view('Client.dokumen', compact('dokumens', 'search'));
        }

} 

