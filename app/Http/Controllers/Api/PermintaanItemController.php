<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePermintaanItemRequest;
use App\Http\Requests\UpdatePermintaanItemRequest;
use App\Models\Permintaan;
use App\Models\PermintaanItem;
use App\Models\Inbox;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API Controller untuk Pengelolaan Detail Item Obat pada Permintaan (PBI-08).
 */
class PermintaanItemController extends Controller
{
    /**
     * GET /api/permintaan/{id}/items
     */
    public function index(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $query = Permintaan::query();

        if ($user->hasRole('faskes')) {
            $query->where('faskes_id', $user->faskes_id);
        }

        $permintaan = $query->find($id);

        if (! $permintaan) {
            return response()->json([
                'status' => 'error',
                'message' => "Permintaan dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $items = $permintaan->items()
            ->orderBy('id')
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar item obat permintaan berhasil diambil.',
            'data' => $items,
        ]);
    }

    /**
     * POST /api/permintaan/{id}/items
     */
    public function store(StorePermintaanItemRequest $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $permintaan = Permintaan::where('faskes_id', $user->faskes_id)
            ->find($id);

        if (! $permintaan) {
            return response()->json([
                'status' => 'error',
                'message' => "Permintaan dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        if (! $permintaan->isEditable()) {
            return response()->json([
                'status' => 'error',
                'message' => "Permintaan dengan status \"{$permintaan->status}\" tidak dapat ditambahkan item obat.",
            ], 422);
        }

        $validated = $request->validated();

        // Simpan item obat ke permintaan.
        $item = $permintaan->items()->create([
            'nama_obat' => trim($validated['nama_obat']),
            'satuan' => isset($validated['satuan'])
                && trim((string) $validated['satuan']) !== ''
                    ? trim((string) $validated['satuan'])
                    : 'Box',
            'qty' => (int) $validated['qty'],
        ]);

        // Muat informasi fasilitas, urgensi, dan seluruh item permintaan.
        $permintaan->load([
            'faskes',
            'urgensi',
            'items',
        ]);

        // Kirim notifikasi kepada penyedia aktif.
        $this->notifyProvidersForNewRequest($user, $permintaan);

        return response()->json([
            'status' => 'success',
            'message' => 'Item obat berhasil ditambahkan dan notifikasi telah dikirim kepada penyedia.',
            'data' => $item,
        ], 201);
    }

    /**
     * Beri tahu seluruh penyedia aktif ketika faskes mengajukan permintaan obat.
     *
     * Notifikasi pertama dibuat saat item permintaan pertama disimpan.
     * Pesan yang sama diperbarui jika peminta menambahkan item lainnya.
     */
    private function notifyProvidersForNewRequest(
        User $pengirim,
        Permintaan $permintaan
    ): void {
        $subjek = "[Permintaan Bantuan Baru] #{$permintaan->id} - "
            . ($permintaan->faskes?->nama_faskes ?? 'Faskes');

        $items = $permintaan->items
            ->map(fn (PermintaanItem $item) =>
                "- {$item->nama_obat}: {$item->qty} {$item->satuan}"
            )
            ->implode("\n");

        $isi = "Fasilitas kesehatan mengajukan kebutuhan obat darurat "
            . "yang mungkin dapat dipenuhi melalui stok surplus Anda.\n\n"
            . "Nomor permintaan: #{$permintaan->id}\n"
            . "Peminta: " . ($permintaan->faskes?->nama_faskes ?? '-') . "\n"
            . "Urgensi: " . ($permintaan->urgensi?->nama_level ?? '-') . "\n"
            . "Daftar kebutuhan:\n{$items}\n\n"
            . "Silakan periksa stok internal Anda dan buat Penawaran Surplus "
            . "jika memiliki stok yang sesuai. "
            . "Dinkes akan melakukan pencocokan dan menerbitkan rekomendasi distribusi.";

        // Cari seluruh akun penyedia aktif dari fasilitas lain.
        $recipients = User::query()
            ->where('role', 'penyedia')
            ->where('is_active', true)
            ->whereNotNull('faskes_id')
            ->where('faskes_id', '!=', $permintaan->faskes_id)
            ->get(['id']);

        foreach ($recipients as $recipient) {
            // Periksa apakah notifikasi untuk permintaan ini sudah ada.
            $existing = Inbox::query()
                ->where('pengirim_id', $pengirim->id)
                ->where('penerima_id', $recipient->id)
                ->where('subjek', $subjek)
                ->first();

            if ($existing) {
                // Perbarui isi pesan agar mencakup semua item terbaru.
                $existing->update([
                    'isi' => $isi,
                    'is_read' => false,
                    'read_at' => null,
                ]);

                continue;
            }

            // Buat notifikasi baru.
            Inbox::create([
                'pengirim_id' => $pengirim->id,
                'penerima_id' => $recipient->id,
                'subjek' => $subjek,
                'isi' => $isi,
                'is_read' => false,
            ]);
        }
    }

    /**
     * PUT /api/permintaan/items/{item_id}
     */
    public function update(
        UpdatePermintaanItemRequest $request,
        int $itemId
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $item = PermintaanItem::with('permintaan')
            ->whereHas(
                'permintaan',
                fn ($q) => $q->where('faskes_id', $user->faskes_id)
            )
            ->find($itemId);

        if (! $item) {
            return response()->json([
                'status' => 'error',
                'message' => "Item obat dengan ID {$itemId} tidak ditemukan.",
            ], 404);
        }

        if (
            $item->permintaan === null
            || ! $item->permintaan->isEditable()
        ) {
            $status = $item->permintaan?->status ?? 'tidak diketahui';

            return response()->json([
                'status' => 'error',
                'message' => "Item obat pada permintaan berstatus \"{$status}\" tidak dapat diubah.",
            ], 422);
        }

        $validated = $request->validated();

        $updates = [
            'qty' => (int) $validated['qty'],
        ];

        if (array_key_exists('nama_obat', $validated)) {
            $updates['nama_obat'] = trim($validated['nama_obat']);
        }

        if (
            array_key_exists('satuan', $validated)
            && trim((string) $validated['satuan']) !== ''
        ) {
            $updates['satuan'] = trim((string) $validated['satuan']);
        }

        $item->update($updates);

        // Perbarui isi notifikasi jika item permintaan berubah.
        $permintaan = $item->permintaan->fresh([
            'faskes',
            'urgensi',
            'items',
        ]);

        $this->notifyProvidersForNewRequest($user, $permintaan);

        return response()->json([
            'status' => 'success',
            'message' => 'Jumlah (qty) item obat berhasil diperbarui.',
            'data' => $item->fresh(),
        ]);
    }

    /**
     * DELETE /api/permintaan/items/{item_id}
     */
    public function destroy(Request $request, int $itemId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($guardError = $this->guardActiveAccount($user)) {
            return $guardError;
        }

        $item = PermintaanItem::with('permintaan')
            ->whereHas(
                'permintaan',
                fn ($q) => $q->where('faskes_id', $user->faskes_id)
            )
            ->find($itemId);

        if (! $item) {
            return response()->json([
                'status' => 'error',
                'message' => "Item obat dengan ID {$itemId} tidak ditemukan.",
            ], 404);
        }

        if (
            $item->permintaan === null
            || ! $item->permintaan->isEditable()
        ) {
            $status = $item->permintaan?->status ?? 'tidak diketahui';

            return response()->json([
                'status' => 'error',
                'message' => "Item obat pada permintaan berstatus \"{$status}\" tidak dapat dihapus.",
            ], 422);
        }

        $permintaan = $item->permintaan;

        $item->delete();

        // Perbarui notifikasi agar item yang sudah dihapus tidak ditampilkan.
        $permintaan->load([
            'faskes',
            'urgensi',
            'items',
        ]);

        $this->notifyProvidersForNewRequest($user, $permintaan);

        return response()->json([
            'status' => 'success',
            'message' => 'Item obat berhasil dihapus dari permintaan.',
            'data' => null,
        ]);
    }

    /**
     * Validasi akun aktif dan keterhubungan fasilitas kesehatan.
     */
    private function guardActiveAccount(User $user): ?JsonResponse
    {
        if (! $user->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda tidak aktif. Hubungi administrator sistem.',
            ], 403);
        }

        if (
            $user->hasRole('faskes')
            && $user->faskes_id === null
        ) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda belum terhubung dengan fasilitas kesehatan.',
            ], 403);
        }

        return null;
    }
}
