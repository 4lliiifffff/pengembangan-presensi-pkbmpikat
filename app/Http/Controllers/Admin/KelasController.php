<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenjangPaket;
use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KelasController extends Controller
{
    public function index(Request $request)
    {
        $query = Kelas::with(['jenjangPaket'])->withCount('siswas');

        if ($request->filled('jenjang')) {
            $val = $request->jenjang;
            if (is_numeric($val)) {
                $query->where('jenjang_paket_id', (int) $val);
            } else {
                $query->whereHas('jenjangPaket', fn ($q) => $q->where('kode', $val));
            }
        }

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('nama_kelas', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%")
                    ->orWhere('tingkat', 'like', "%{$search}%");
            });
        }

        $kelas = $query->orderBy('jenjang_paket_id')
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->paginate(15)
            ->withQueryString();

        $jenjangPakets = JenjangPaket::ordered()->get();

        $stats = [
            'total_kelas' => Kelas::count(),
            'total_siswa' => Siswa::whereNotNull('kelas_id')->count(),
            'total_jenjang' => JenjangPaket::whereHas('kelas')->count(),
        ];

        return view('admin.kelas.index', compact('kelas', 'jenjangPakets', 'stats'));
    }

    public function create()
    {
        $jenjangPakets = JenjangPaket::aktif()->ordered()->get();

        return view('admin.kelas.create', compact('jenjangPakets'));
    }

    public function store(Request $request)
    {
        // Support backward compatibility jika form mengirim jenjang_paket (kode)
        if ($request->filled('jenjang_paket') && ! $request->filled('jenjang_paket_id')) {
            $jp = JenjangPaket::where('kode', $request->jenjang_paket)->first();
            if ($jp) {
                $request->merge(['jenjang_paket_id' => $jp->id]);
            }
        }

        $validated = $request->validate([
            'nama_kelas' => ['required', 'string', 'max:100', 'unique:kelas,nama_kelas'],
            'jenjang_paket_id' => ['required', 'exists:jenjang_paket,id'],
            'tingkat' => ['nullable', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        Kelas::create($validated);

        return redirect()
            ->route('admin.kelas.index')
            ->with('success', 'Data kelas berhasil ditambahkan.');
    }

    public function edit(Kelas $kelas)
    {
        $jenjangPakets = JenjangPaket::ordered()->get();

        return view('admin.kelas.edit', ['kelas' => $kelas, 'jenjangPakets' => $jenjangPakets]);
    }

    public function show(Kelas $kelas)
    {
        return redirect()->route('admin.kelas.edit', $kelas);
    }

    public function update(Request $request, Kelas $kelas)
    {
        // Support backward compatibility jika form mengirim jenjang_paket (kode)
        if ($request->filled('jenjang_paket') && ! $request->filled('jenjang_paket_id')) {
            $jp = JenjangPaket::where('kode', $request->jenjang_paket)->first();
            if ($jp) {
                $request->merge(['jenjang_paket_id' => $jp->id]);
            }
        }

        $validated = $request->validate([
            'nama_kelas' => [
                'required',
                'string',
                'max:100',
                Rule::unique('kelas', 'nama_kelas')->ignore($kelas->id),
            ],
            'jenjang_paket_id' => ['required', 'exists:jenjang_paket,id'],
            'tingkat' => ['nullable', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $kelas->update($validated);

        return redirect()
            ->route('admin.kelas.index')
            ->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(Kelas $kelas)
    {
        if ($kelas->siswas()->withTrashed()->exists()) {
            $count = $kelas->siswas()->withTrashed()->count();

            return redirect()
                ->route('admin.kelas.index')
                ->with('warning', 'Kelas tidak bisa dihapus karena masih dipakai oleh '.$count.' data murid (termasuk riwayat arsip).');
        }

        $kelas->delete();

        return redirect()
            ->route('admin.kelas.index')
            ->with('success', 'Data kelas berhasil dihapus.');
    }
}
