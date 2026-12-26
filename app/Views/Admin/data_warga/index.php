<?= $this->extend('Admin/layout') ?>

<?= $this->section('content') ?>
<?php $importResult = session()->getFlashdata('import_result'); ?>
<style>
.search-bar-container:focus-within {
    border-color: #198754 !important;
    box-shadow: 0 0 0 0.2rem rgba(25, 135, 84, 0.15);
}
.custom-pagination { text-align: center; }
.pagination-wrapper { display: inline-flex; justify-content: center; align-items: center; gap: 6px; }
/* Tanpa min-width:0, tabel lebar ikut melebarkan seluruh halaman. */
.main-content { min-width: 0; }
.kk-card table { font-size: 0.875rem; }
.kk-card th { white-space: nowrap; }
.kk-card td.nowrap { white-space: nowrap; }
.kk-card td.alamat { min-width: 220px; }
/* Kartu per warga untuk layar < 992px (lihat .mobile-card-view di admin/responsive.css). */
.warga-list { padding: 0.75rem; }
.warga-item {
    border: 1px solid rgba(0, 0, 0, 0.08);
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
    padding: 0.875rem 1rem;
}
.warga-item + .warga-item { margin-top: 0.75rem; }
.warga-item dl {
    display: grid;
    grid-template-columns: 6.75rem minmax(0, 1fr);
    gap: 0.35rem 0.75rem;
    margin: 0.75rem 0;
    font-size: 0.85rem;
}
.warga-item dt { font-weight: 500; color: #6c757d; }
.warga-item dd { margin: 0; color: #212529; overflow-wrap: anywhere; }
.warga-actions { display: flex; gap: 0.5rem; }
.warga-actions .btn { flex: 1; }
</style>

<div class="mb-4 mt-2 d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3">
    <div>
        <div class="text-uppercase fw-semibold mb-2" style="font-size: 0.75rem; letter-spacing: 2px; color: #64748b;">
            <span style="display: inline-block; width: 24px; height: 2px; background-color: #cbd5e1; margin-bottom: 4px; margin-right: 8px;"></span>
            KEPENDUDUKAN
        </div>
        <h2 class="fw-bold text-dark mb-2" style="font-size: 2.2rem; letter-spacing: -0.5px;">
            Data <span style="color: #15803d;">Warga</span>
        </h2>
        <p class="text-muted fs-6 mb-0">Dikelompokkan per kartu keluarga. Data tersimpan terenkripsi.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#importModal">
            <i class="bi bi-upload me-1"></i> Import
        </button>
        <form method="post" action="<?= base_url('/admin/warga/export') ?>" id="exportForm">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-success"><i class="bi bi-download me-1"></i> Export</button>
        </form>
        <a href="<?= base_url('/admin/warga/tambah') ?>" class="btn btn-success">
            <i class="bi bi-plus-lg me-1"></i> Tambah Warga
        </a>
    </div>
</div>

<?php if (is_array($importResult)): ?>
    <div class="alert <?= $importResult['errors'] === [] ? 'alert-success' : 'alert-warning' ?>" role="alert">
        <strong>Hasil import:</strong>
        <?= (int) $importResult['added'] ?> ditambahkan,
        <?= (int) $importResult['updated'] ?> diperbarui,
        <?= count($importResult['errors']) ?> baris gagal.
        <?php if ($importResult['errors'] !== []): ?>
            <ul class="mb-0 mt-2 small">
                <?php foreach (array_slice($importResult['errors'], 0, 30) as $message): ?>
                    <li><?= esc($message) ?></li>
                <?php endforeach; ?>
                <?php if (count($importResult['errors']) > 30): ?>
                    <li>... dan <?= count($importResult['errors']) - 30 ?> baris lainnya.</li>
                <?php endif; ?>
            </ul>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-body d-flex align-items-start gap-3">
        <div class="form-check form-switch m-0">
            <input class="form-check-input" type="checkbox" role="switch" id="nikOnlyToggle" <?= $nikOnly ? 'checked' : '' ?>>
        </div>
        <label for="nikOnlyToggle">
            <span class="fw-semibold d-block">Registrasi akun hanya pakai NIK</span>
            <span class="text-muted small">Aktif: warga hanya bisa daftar dengan NIK yang ada di data ini. Nonaktif: bisa pakai email atau NIK.</span>
        </label>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-md">
                <label class="form-label" for="searchInput">Cari</label>
                <div class="d-flex align-items-center bg-white border px-3 rounded-2 search-bar-container" style="height: 38px;">
                    <i class="bi bi-search text-muted"></i>
                    <input type="search" id="searchInput" class="form-control border-0 shadow-none bg-transparent px-2" placeholder="Nama, NIK, atau No KK" autocomplete="off">
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label" for="lengthSelect">KK per halaman</label>
                <select id="lengthSelect" class="form-select">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                </select>
            </div>
            <div class="col-6 col-md-auto text-muted small" id="summaryText"></div>
        </div>
    </div>
</div>

<div id="kkContainer"></div>
<div id="pagination" class="custom-pagination mt-3"></div>

<form method="post" id="deleteForm" class="d-none">
    <?= csrf_field() ?>
</form>

<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post" action="<?= base_url('/admin/warga/import') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title" id="importModalLabel">Import Data Warga</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">
                    Gunakan <a href="<?= base_url('/admin/warga/template') ?>">template Excel</a> ini.
                    NIK yang sudah ada akan diperbarui; kolom yang kosong tidak menghapus data lama.
                </p>
                <input type="file" class="form-control" name="file_excel" accept=".xlsx" required>
                <div class="form-text">File .xlsx, maksimal 2 MB atau 5.000 baris.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success">Import</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const baseUrl        = '<?= base_url('/admin/warga') ?>';
    const csrfHeaderName = document.querySelector('meta[name="csrf-header"]')?.content || 'X-CSRF-TOKEN';
    const getCsrfHash    = () => document.querySelector(`meta[name="${csrfHeaderName}"]`)?.content || '';
    const container      = document.getElementById('kkContainer');

    let currentPage = 1;
    let requestId   = 0;
    let searchTimeout;

    function escapeHtml(value) {
        return (value || '').toString()
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }

    function postData(url, params) {
        const body = new URLSearchParams(params);
        body.append(csrfHeaderName, getCsrfHash());

        return fetch(url, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => {
                if (!res.ok) throw new Error(res.status);
                return res.json();
            });
    }

    function formatDate(value) {
        return value ? value.split('-').reverse().join('-') : '';
    }

    function formatBirth(w) {
        return [w.tempat_lahir, formatDate(w.tanggal_lahir)].filter(Boolean).join(', ');
    }

    const accountBadge = w => w.punya_akun ? '<span class="badge bg-success-subtle text-success">Punya akun</span>' : '';

    // Tombol Edit/Hapus yang sama untuk tabel dan kartu; kartu menampilkan teksnya.
    function renderActions(w, withText = false) {
        return `
            <a href="${baseUrl}/${w.id}/edit" class="btn btn-sm btn-outline-primary" title="Edit" aria-label="Edit"><i class="bi bi-pencil"></i>${withText ? ' Edit' : ''}</a>
            <button type="button" class="btn btn-sm btn-outline-danger btn-delete" title="Hapus" aria-label="Hapus"
                data-id="${w.id}" data-name="${escapeHtml(w.nama_lengkap)}" data-account="${w.punya_akun ? '1' : ''}">
                <i class="bi bi-trash"></i>${withText ? ' Hapus' : ''}
            </button>`;
    }

    function renderMemberRow(w) {
        return `
        <tr>
            <td>
                <span class="fw-semibold me-1">${escapeHtml(w.nama_lengkap)}</span>
                ${accountBadge(w)}
                <div class="text-muted small">${escapeHtml(w.status_keluarga || '-')}</div>
            </td>
            <td class="font-monospace nowrap">${escapeHtml(w.nik)}</td>
            <td>${escapeHtml(w.jenis_kelamin)}<div class="text-muted small">${escapeHtml(formatBirth(w) || '-')}</div></td>
            <td>${escapeHtml(w.agama || '-')}<div class="text-muted small">Gol. darah: ${escapeHtml(w.golongan_darah || '-')}</div></td>
            <td>${escapeHtml(w.pekerjaan || '-')}<div class="text-muted small">${escapeHtml(w.pendidikan || '-')}</div></td>
            <td class="alamat">${escapeHtml(w.alamat || '-')}</td>
            <td class="nowrap">${renderActions(w)}</td>
        </tr>`;
    }

    function renderMemberCard(w) {
        const details = [
            ['NIK', w.nik],
            ['Jenis kelamin', w.jenis_kelamin],
            ['Lahir', formatBirth(w)],
            ['Agama', w.agama],
            ['Gol. darah', w.golongan_darah],
            ['Pekerjaan', w.pekerjaan],
            ['Pendidikan', w.pendidikan],
            ['Alamat', w.alamat],
        ];

        return `
        <div class="warga-item">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="fw-semibold">${escapeHtml(w.nama_lengkap)}</div>
                    <div class="text-muted small">${escapeHtml(w.status_keluarga || '-')}</div>
                </div>
                ${accountBadge(w)}
            </div>
            <dl>${details.map(([label, value]) => `<dt>${label}</dt><dd>${escapeHtml(value || '-')}</dd>`).join('')}</dl>
            <div class="warga-actions">${renderActions(w, true)}</div>
        </div>`;
    }

    function renderGroup(group) {
        return `
        <div class="card mb-3 kk-card">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <div class="fw-bold">No KK <span class="font-monospace">${escapeHtml(group.no_kk)}</span></div>
                    <div class="text-muted small">
                        ${group.kepala ? 'Kepala keluarga: ' + escapeHtml(group.kepala) + ' &middot; ' : ''}${group.anggota.length} anggota
                    </div>
                </div>
                <a href="${baseUrl}/${group.anggota[0].id}/tambah-anggota" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-person-plus me-1"></i> Tambah anggota
                </a>
            </div>
            <div class="table-responsive desktop-table-view">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th><th>NIK</th><th>Kelamin &amp; Lahir</th><th>Agama</th>
                            <th>Pekerjaan &amp; Pendidikan</th><th>Alamat</th><th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>${group.anggota.map(renderMemberRow).join('')}</tbody>
                </table>
            </div>
            <div class="mobile-card-view warga-list">${group.anggota.map(renderMemberCard).join('')}</div>
        </div>`;
    }

    function renderPagination(total) {
        const el = document.getElementById('pagination');
        if (total <= 1) { el.innerHTML = ''; return; }

        const start = Math.max(1, Math.min(currentPage - 1, total - 2));
        const pages = [];
        for (let i = start; i <= Math.min(total, start + 2); i++) pages.push(i);

        const button = (page, label, extra = '') =>
            `<button type="button" class="pagination-btn ${extra}" data-page="${page}" ${extra === 'disabled' ? 'disabled' : ''}>${label}</button>`;

        el.innerHTML = '<div class="pagination-wrapper">'
            + button(currentPage - 1, '<i class="bi bi-chevron-left"></i>', currentPage > 1 ? '' : 'disabled')
            + pages.map(i => button(i, i, i === currentPage ? 'active' : '')).join('')
            + button(currentPage + 1, '<i class="bi bi-chevron-right"></i>', currentPage < total ? '' : 'disabled')
            + '</div>';
    }

    function load(page = 1) {
        const id = ++requestId;
        container.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-success" role="status"></div></div>';

        postData(`${baseUrl}/api`, {
            page,
            length: document.getElementById('lengthSelect').value,
            search: document.getElementById('searchInput').value.trim()
        })
        .then(data => {
            if (id !== requestId) return;
            if (!data.success) throw new Error('gagal');

            currentPage = page;
            document.getElementById('summaryText').textContent = `${data.total_kk} KK ditampilkan · ${data.total_warga} warga terdata`;
            container.innerHTML = data.data.length
                ? data.data.map(renderGroup).join('')
                : '<div class="card"><div class="card-body text-center text-muted py-5">Belum ada data warga yang cocok.</div></div>';
            renderPagination(data.total_pages);
        })
        .catch(() => {
            if (id !== requestId) return;
            container.innerHTML = '';
            showError('Gagal memuat data warga.');
        });
    }

    document.getElementById('pagination').addEventListener('click', e => {
        const btn = e.target.closest('.pagination-btn:not(.disabled):not(.active)');
        if (btn) load(parseInt(btn.dataset.page, 10));
    });

    container.addEventListener('click', e => {
        const btn = e.target.closest('.btn-delete');
        if (!btn) return;

        const note = btn.dataset.account
            ? ' Akun warga ini tidak ikut terhapus; nonaktifkan di Kelola Akun bila perlu.'
            : '';
        showConfirm(`Hapus data "${btn.dataset.name}"? Tindakan ini tidak dapat dibatalkan.${note}`, 'Hapus Data Warga', 'Ya, Hapus')
            .then(ok => {
                if (!ok) return;
                const form = document.getElementById('deleteForm');
                form.action = `${baseUrl}/${btn.dataset.id}/hapus`;
                form.submit();
            });
    });

    document.getElementById('nikOnlyToggle').addEventListener('change', function () {
        const toggle = this;
        toggle.disabled = true;

        postData(`${baseUrl}/pengaturan`, { nik_only: toggle.checked ? '1' : '0' })
            .then(data => {
                if (!data.success) throw new Error('gagal');
                showSuccess(data.nik_only
                    ? 'Sekarang registrasi hanya bisa memakai NIK.'
                    : 'Registrasi bisa memakai email atau NIK.');
            })
            .catch(() => {
                toggle.checked = !toggle.checked;
                showError('Gagal menyimpan pengaturan.');
            })
            .finally(() => { toggle.disabled = false; });
    });

    document.getElementById('searchInput').addEventListener('input', () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => load(1), 400);
    });
    document.getElementById('lengthSelect').addEventListener('change', () => load(1));

    load(1);
});
</script>
<?= $this->endSection() ?>
