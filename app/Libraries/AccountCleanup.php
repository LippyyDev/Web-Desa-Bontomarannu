<?php

namespace App\Libraries;

use App\Models\LetterAttachmentModel;
use App\Models\LetterModel;
use App\Models\LetterReplyModel;
use App\Models\NotificationModel;
use App\Models\ReplyAttachmentModel;
use App\Models\UmkmEcommerceModel;
use App\Models\UmkmModel;
use App\Models\UmkmProdukGambarModel;
use App\Models\UmkmProdukModel;
use App\Models\UserProfileModel;

/**
 * Membersihkan milik sebuah akun yang tidak ikut hilang lewat relasi database:
 * toko UMKM (tidak berelasi ke users), berkas unggahan, dan notifikasi staf tentang keduanya.
 *
 * kumpulkan() dipanggil SEBELUM akun dihapus, karena sesudahnya baris surat sudah tidak ada.
 * bersihkan() dipanggil SESUDAH penghapusan akun berhasil, supaya tidak ada data yang
 * hilang kalau penghapusan akun ditolak database.
 */
class AccountCleanup
{
    public function kumpulkan(int $userId): array
    {
        $profile  = (new UserProfileModel())->find($userId);
        $berkas   = [$profile['foto_profil'] ?? null];
        $notifIds = [];
        $produkIds = [];

        $letterIds = array_column((new LetterModel())->where('user_id', $userId)->findAll(), 'id');
        if ($letterIds !== []) {
            $lampiran = (new LetterAttachmentModel())->whereIn('letter_id', $letterIds)->findAll();
            $berkas   = array_merge($berkas, array_column($lampiran, 'file_path'));

            $replyIds = array_column((new LetterReplyModel())->whereIn('letter_id', $letterIds)->findAll(), 'id');
            if ($replyIds !== []) {
                $balasan = (new ReplyAttachmentModel())->whereIn('reply_id', $replyIds)->findAll();
                $berkas  = array_merge($berkas, array_column($balasan, 'file_path'));
            }

            $notif    = (new NotificationModel())->whereIn('related_letter_id', $letterIds)->findAll();
            $notifIds = array_merge($notifIds, array_column($notif, 'id'));
        }

        $umkm    = (new UmkmModel())->where('user_id', $userId)->findAll();
        $umkmIds = array_column($umkm, 'id');
        if ($umkmIds !== []) {
            $berkas    = array_merge($berkas, array_column($umkm, 'foto_toko'));
            $produkIds = array_column((new UmkmProdukModel())->whereIn('umkm_id', $umkmIds)->findAll(), 'id');
            if ($produkIds !== []) {
                $gambar = (new UmkmProdukGambarModel())->whereIn('produk_id', $produkIds)->findAll();
                $berkas = array_merge($berkas, array_column($gambar, 'gambar_path'));
            }

            $notif    = (new NotificationModel())->whereIn('related_umkm_id', $umkmIds)->findAll();
            $notifIds = array_merge($notifIds, array_column($notif, 'id'));
        }

        return [
            'berkas'    => array_values(array_filter($berkas)),
            'notifIds'  => $notifIds,
            'umkmIds'   => $umkmIds,
            'produkIds' => $produkIds,
        ];
    }

    public function bersihkan(array $data): void
    {
        if ($data['notifIds'] !== []) {
            (new NotificationModel())->whereIn('id', $data['notifIds'])->delete();
        }

        if ($data['produkIds'] !== []) {
            (new UmkmProdukGambarModel())->whereIn('produk_id', $data['produkIds'])->delete();
        }

        if ($data['umkmIds'] !== []) {
            (new UmkmProdukModel())->whereIn('umkm_id', $data['umkmIds'])->delete();
            (new UmkmEcommerceModel())->whereIn('umkm_id', $data['umkmIds'])->delete();
            (new UmkmModel())->whereIn('id', $data['umkmIds'])->delete();
        }

        helper('upload');
        foreach ($data['berkas'] as $path) {
            hapus_berkas_upload($path);
        }
    }
}
