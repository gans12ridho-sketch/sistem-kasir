/* =========================================================
   crud.js — modul CRUD generik untuk data master
   (produk, kategori, pelanggan, supplier).
   ========================================================= */
async function initCrud(container, cfg) {
    container.innerHTML = `
        <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
            <div class="input-group flex-grow-1" style="max-width:420px">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="search" class="form-control" id="crudCari" placeholder="Cari ${esc(cfg.title.toLowerCase())}...">
            </div>
            <button class="btn btn-primary ms-auto" id="crudTambah" type="button">
                <i class="bi bi-plus-lg"></i> Tambah ${esc(cfg.title)}
            </button>
        </div>

        <div class="card section-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:60px">No</th>
                            ${cfg.columns.map(c => `<th>${esc(c.label)}</th>`).join('')}
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="crudBody"></tbody>
                </table>
            </div>
        </div>

        <div class="modal fade" id="crudModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <form id="crudForm" novalidate>
                        <div class="modal-header">
                            <h5 class="modal-title" id="crudModalTitle"></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3" id="crudFields"></div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>`;

    const body      = document.getElementById('crudBody');
    const modalEl   = document.getElementById('crudModal');
    const modal     = new bootstrap.Modal(modalEl);
    const form      = document.getElementById('crudForm');
    const cache     = {};
    let rows        = [];

    /** Sel tabel sesuai format kolom */
    function cell(value, format) {
        if (format === 'rupiah') return rupiah(value);
        if (format === 'stok') {
            const n = Number(value);
            const cls = n <= 5 ? 'bg-danger' : (n <= 20 ? 'bg-warning text-dark' : 'bg-success');
            return `<span class="badge ${cls}">${n}</span>`;
        }
        return value === null || value === undefined || value === '' ? '-' : esc(value);
    }

    function draw() {
        if (!rows.length) {
            body.innerHTML = `<tr><td colspan="${cfg.columns.length + 2}" class="text-center text-muted py-4">
                ${document.getElementById('crudCari').value ? 'Data tidak ditemukan untuk pencarian ini.' : 'Belum ada data. Klik "Tambah" untuk memulai.'}
            </td></tr>`;
            return;
        }
        body.innerHTML = rows.map((r, i) => `
            <tr>
                <td>${i + 1}</td>
                ${cfg.columns.map(c => `<td>${cell(r[c.key], c.format)}</td>`).join('')}
                <td class="text-end text-nowrap">
                    <button class="btn btn-sm btn-outline-primary" data-edit="${r.id}" type="button"><i class="bi bi-pencil"></i> Edit</button>
                    <button class="btn btn-sm btn-outline-danger" data-hapus="${r.id}" type="button"><i class="bi bi-trash"></i> Hapus</button>
                </td>
            </tr>`).join('');
    }

    async function load() {
        const q = document.getElementById('crudCari').value.trim();
        try {
            const res = await api(`master.php?table=${cfg.table}&q=${encodeURIComponent(q)}`);
            rows = res.rows;
            draw();
        } catch (err) {
            toast(err.message, 'error');
        }
    }

    /** Data untuk dropdown (select), di-cache per tabel */
    async function options(table) {
        if (!cache[table]) {
            cache[table] = (await api(`master.php?table=${table}`)).rows;
        }
        return cache[table];
    }

    async function openForm(row) {
        const isEdit = !!row;
        document.getElementById('crudModalTitle').textContent = (isEdit ? 'Edit ' : 'Tambah ') + cfg.title;
        form.dataset.id = isEdit ? row.id : '';
        const wrap = document.getElementById('crudFields');
        wrap.innerHTML = '';

        for (const f of cfg.fields) {
            const v = row ? (row[f.name] ?? '') : '';
            let input;
            if (f.type === 'select') {
                const list = await options(f.options);
                input = `<select class="form-select" name="${f.name}">
                    <option value="">${esc(f.empty || '— Pilih —')}</option>
                    ${list.map(o => `<option value="${o.id}" ${String(v) === String(o.id) ? 'selected' : ''}>${esc(o.nama)}</option>`).join('')}
                </select>`;
            } else if (f.type === 'textarea') {
                input = `<textarea class="form-control" rows="2" name="${f.name}">${esc(v)}</textarea>`;
            } else {
                const numeric = f.type === 'num' || f.type === 'int';
                input = `<input type="${numeric ? 'number' : 'text'}" class="form-control" name="${f.name}" value="${esc(v)}"
                    ${f.required ? 'required' : ''} ${f.max ? `maxlength="${f.max}"` : ''}
                    ${numeric ? `min="0" step="${f.type === 'int' ? '1' : '0.01'}"` : ''}>`;
            }
            wrap.insertAdjacentHTML('beforeend', `
                <div class="${f.type === 'textarea' ? 'col-12' : 'col-md-6'}">
                    <label class="form-label">${esc(f.label)}${f.required ? ' <span class="text-danger">*</span>' : ''}</label>
                    ${input}
                </div>`);
        }
        modal.show();
    }

    form.addEventListener('submit', async e => {
        e.preventDefault();
        const data = {};
        for (const f of cfg.fields) {
            data[f.name] = form.elements[f.name].value;
        }
        try {
            const res = await api(`master.php?table=${cfg.table}`, {
                method: 'POST',
                body: { action: 'save', id: Number(form.dataset.id) || 0, data }
            });
            modal.hide();
            toast(res.message);
            load();
        } catch (err) {
            toast(err.message, 'error');
        }
    });

    body.addEventListener('click', async e => {
        const edit  = e.target.closest('[data-edit]');
        const hapus = e.target.closest('[data-hapus]');
        if (edit) {
            openForm(rows.find(r => r.id === Number(edit.dataset.edit)));
        }
        if (hapus) {
            if (!confirm('Hapus data ini? Tindakan tidak dapat dibatalkan.')) return;
            try {
                const res = await api(`master.php?table=${cfg.table}`, {
                    method: 'POST',
                    body: { action: 'delete', id: Number(hapus.dataset.hapus) }
                });
                toast(res.message);
                load();
            } catch (err) {
                toast(err.message, 'error');
            }
        }
    });

    document.getElementById('crudTambah').addEventListener('click', () => openForm(null));

    let timer;
    document.getElementById('crudCari').addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(load, 300);
    });

    load();
}
