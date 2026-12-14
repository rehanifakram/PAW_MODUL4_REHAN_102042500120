<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Menampilkan halaman katalog buku dengan fitur pencarian, filter, sorting, dan paginasi.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $penerbit = $request->input('penerbit');
        $status = $request->input('status');
        $sort = $request->input('sort');

        $query = Buku::query();

        // 1. Pencarian kata kunci (judul, penulis, penerbit)
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                  ->orWhere('penulis', 'like', "%{$search}%")
                  ->orWhere('penerbit', 'like', "%{$search}%");
            });
        }

        // 2. Filter penerbit
        if ($penerbit) {
            $query->where('penerbit', $penerbit);
        }

        // 3. Filter status ketersediaan stok
        if ($status === 'tersedia') {
            $query->where('stok', '>', 0);
        } elseif ($status === 'habis') {
            $query->where('stok', '<=', 0);
        }

        // 4. Pengurutan data (sort)
        match ($sort) {
            'judul_asc' => $query->orderBy('judul', 'asc'),
            'judul_desc' => $query->orderBy('judul', 'desc'),
            'tahun_desc' => $query->orderBy('tahun_terbit', 'desc'),
            'tahun_asc' => $query->orderBy('tahun_terbit', 'asc'),
            'stok_desc' => $query->orderBy('stok', 'desc'),
            default => $query->latest(),
        };

        // 5. Paginasi 8 data dengan mempertahankan query string
        $buku = $query->paginate(8)->withQueryString();

        // 6. List penerbit unik
        $listPenerbit = Buku::select('penerbit')
            ->distinct()
            ->whereNotNull('penerbit')
            ->orderBy('penerbit')
            ->pluck('penerbit');

        return view('home', compact('buku', 'listPenerbit'));
    }

    /**
     * Menampilkan halaman detail informasi sebuah buku untuk publik/mahasiswa.
     */
    public function show(Buku $buku)
    {
        return view('home_show', compact('buku'));
    }
}
