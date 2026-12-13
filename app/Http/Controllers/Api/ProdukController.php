<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Satuan;
use App\Services\GambarProdukService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class ProdukController extends Controller
{
    public function __construct(private GambarProdukService $gambarService)
    {
    }

    // 1. Ambil Referensi Kategori & Satuan untuk Dropdown/Chip Form Mobile
    public function referensi()
    {
        return response()->json([
            'success' => true,
            'kategori' => Kategori::orderBy('nama_kategori')->get(),
            'satuan' => Satuan::orderBy('nama_satuan')->get(),
        ], 200);
    }

    // 2. Quick-Add Kategori Baru langsung dari Form Produk
    public function storeKategori(Request $request)
    {
        $validated = $request->validate([
            'nama_kategori' => 'required|string|max:100|unique:kategori,nama_kategori',
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.unique' => 'Kategori ini sudah tersedia.',
        ]);

        $kategori = Kategori::create([
            'nama_kategori' => trim($validated['nama_kategori']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kategori baru berhasil ditambahkan.',
            'kategori' => $kategori,
        ], 201);
    }

    // 3. Quick-Add Satuan Baru langsung dari Form Produk
    public function storeSatuan(Request $request)
    {
        $validated = $request->validate([
            'nama_satuan' => 'required|string|max:50|unique:satuan,nama_satuan',
        ], [
            'nama_satuan.required' => 'Nama satuan wajib diisi.',
            'nama_satuan.unique' => 'Satuan ini sudah tersedia.',
        ]);

        $satuan = Satuan::create([
            'nama_satuan' => trim($validated['nama_satuan']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Satuan baru berhasil ditambahkan.',
            'satuan' => $satuan,
        ], 201);
    }

    // 4. Tampilkan Daftar Produk + Pencarian + Filter Kategori + Ringkasan
    public function index(Request $request)
    {
        $query = Produk::with(['kategori', 'satuan', 'stokProduk'])->latest('id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_produk', 'like', "%{$search}%")
                    ->orWhere('kode_produk', 'like', "%{$search}%");
            });
        }

        if ($kategoriId = $request->query('kategori_id')) {
            $query->where('kategori_id', $kategoriId);
        }

        $daftarProduk = $query->get();

        $totalProduk = Produk::count();
        $stokMenipis = Produk::whereHas('stokProduk', function ($q) {
            $q->whereColumn('stok_sekarang', '<=', 'stok_minimum');
        })->count();

        return response()->json([
            'success' => true,
            'data' => $daftarProduk,
            'ringkasan' => [
                'total_produk' => $totalProduk,
                'stok_menipis' => $stokMenipis,
            ],
        ], 200);
    }

    // 5. Simpan Produk Baru & Stok Awal (2 Tabel Sekaligus via DB::transaction)
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_produk' => 'required|string|max:50|unique:produk,kode_produk',
            'nama_produk' => 'required|string|max:255',
            'kategori_id' => 'required|exists:kategori,id',
            'satuan_id' => 'required|exists:satuan,id',
            'harga_beli' => 'required|integer|min:0',
            'harga_jual' => 'required|integer|min:0',
            'stok_awal' => 'required|integer|min:0',
            'stok_minimum' => 'nullable|integer|min:0',
            'deskripsi' => 'nullable|string',
            'gambar_produk' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:5120',
            ],
        ], [
            'kode_produk.required' => 'Kode produk wajib diisi.',
            'kode_produk.unique' => 'Kode produk ini sudah digunakan.',
            'nama_produk.required' => 'Nama produk wajib diisi.',
            'kategori_id.required' => 'Kategori produk wajib dipilih.',
            'satuan_id.required' => 'Satuan produk wajib dipilih.',
            'harga_beli.required' => 'Harga beli wajib diisi.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'stok_awal.required' => 'Stok awal wajib diisi.',
            'gambar_produk.image' => 'File gambar produk harus berupa gambar valid.',
            'gambar_produk.mimes' => 'Format gambar hanya mendukung JPG, JPEG, PNG, atau WebP.',
            'gambar_produk.mimetypes' => 'Tipe MIME gambar tidak diizinkan oleh server.',
            'gambar_produk.max' => 'Ukuran maksimal gambar produk adalah 5 MB.',
        ]);

        $pathGambarBaru = null;

        try {
            if ($request->hasFile('gambar_produk')) {
                $pathGambarBaru = $this->gambarService->simpanDanOptimasi(
                    $request->file('gambar_produk')
                );
            }

            $produk = DB::transaction(function () use ($validated, $pathGambarBaru) {
                $item = Produk::create([
                    'kode_produk' => strtoupper(trim($validated['kode_produk'])),
                    'nama_produk' => trim($validated['nama_produk']),
                    'kategori_id' => $validated['kategori_id'],
                    'satuan_id' => $validated['satuan_id'],
                    'harga_beli' => $validated['harga_beli'],
                    'harga_jual' => $validated['harga_jual'],
                    'gambar_produk' => $pathGambarBaru,
                    'deskripsi' => $validated['deskripsi'] ?? null,
                ]);

                // Simpan Stok Awal ke tabel terpisah stok_produk
                $item->stokProduk()->create([
                    'stok_awal' => $validated['stok_awal'],
                    'stok_sekarang' => $validated['stok_awal'],
                    'stok_minimum' => $validated['stok_minimum'] ?? 5,
                ]);

                return $item;
            });

            return response()->json([
                'success' => true,
                'message' => 'Produk baru dan stok awal berhasil disimpan.',
                'data' => $produk->load(['kategori', 'satuan', 'stokProduk']),
            ], 201);
        } catch (Throwable $e) {
            $this->gambarService->hapusGambar($pathGambarBaru);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Gagal menyimpan data produk.',
            ], 422);
        }
    }

    // 6. Detail 1 Produk
    public function show(Produk $produk)
    {
        return response()->json([
            'success' => true,
            'data' => $produk->load(['kategori', 'satuan', 'stokProduk']),
        ], 200);
    }

    // 7. Perbarui Master Produk & Stok Minimum (stok_awal & stok_sekarang TERKUNCI)
    public function update(Request $request, Produk $produk)
    {
        $validated = $request->validate([
            'kode_produk' => [
                'required',
                'string',
                'max:50',
                Rule::unique('produk', 'kode_produk')->ignore($produk->id),
            ],
            'nama_produk' => 'required|string|max:255',
            'kategori_id' => 'required|exists:kategori,id',
            'satuan_id' => 'required|exists:satuan,id',
            'harga_beli' => 'required|integer|min:0',
            'harga_jual' => 'required|integer|min:0',
            'stok_minimum' => 'nullable|integer|min:0',
            'deskripsi' => 'nullable|string',
            'gambar_produk' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:5120',
            ],
        ], [
            'kode_produk.required' => 'Kode produk wajib diisi.',
            'kode_produk.unique' => 'Kode produk ini sudah dipakai barang lain.',
            'nama_produk.required' => 'Nama produk wajib diisi.',
            'kategori_id.required' => 'Kategori produk wajib dipilih.',
            'satuan_id.required' => 'Satuan produk wajib dipilih.',
            'harga_beli.required' => 'Harga beli wajib diisi.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'gambar_produk.max' => 'Ukuran maksimal gambar produk adalah 5 MB.',
        ]);

        try {
            $pathGambar = $produk->gambar_produk;

            if ($request->hasFile('gambar_produk')) {
                $pathGambar = $this->gambarService->simpanDanOptimasi(
                    $request->file('gambar_produk'),
                    $produk->gambar_produk
                );
            }

            DB::transaction(function () use ($produk, $validated, $pathGambar) {
                $produk->update([
                    'kode_produk' => strtoupper(trim($validated['kode_produk'])),
                    'nama_produk' => trim($validated['nama_produk']),
                    'kategori_id' => $validated['kategori_id'],
                    'satuan_id' => $validated['satuan_id'],
                    'harga_beli' => $validated['harga_beli'],
                    'harga_jual' => $validated['harga_jual'],
                    'gambar_produk' => $pathGambar,
                    'deskripsi' => $validated['deskripsi'] ?? null,
                ]);

                // Hanya stok_minimum yang boleh diubah; stok_awal & stok_sekarang tetap terkunci
                if (isset($validated['stok_minimum']) && $produk->stokProduk) {
                    $produk->stokProduk->update([
                        'stok_minimum' => $validated['stok_minimum'],
                    ]);
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Data produk berhasil diperbarui.',
                'data' => $produk->fresh()->load(['kategori', 'satuan', 'stokProduk']),
            ], 200);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Gagal memperbarui produk.',
            ], 422);
        }
    }

    // 8. Hapus Produk + Gambar dari Storage (stok_produk otomatis terhapus via cascade)
    public function destroy(Produk $produk)
    {
        $this->gambarService->hapusGambar($produk->gambar_produk);
        $produk->delete();

        return response()->json([
            'success' => true,
            'message' => 'Produk dan data stok terkait berhasil dihapus.',
        ], 200);
    }
}