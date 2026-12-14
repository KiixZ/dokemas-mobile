/* Admin panel DOKEMAS — konsumsi API /api/admin yang sudah ada. */
(() => {
  const API = '/api';
  const KEY = 'dokemas_admin';
  const $ = s => document.querySelector(s);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const rp = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
  const tgl = s => s ? new Date(s).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-';

  let session = load();
  function load() { try { return JSON.parse(localStorage.getItem(KEY) || 'null'); } catch { return null; } }
  function save(v) { session = v; v ? localStorage.setItem(KEY, JSON.stringify(v)) : localStorage.removeItem(KEY); }

  function toast(msg, ok = true) {
    const el = document.createElement('div');
    el.className = `toast align-items-center text-bg-${ok ? 'success' : 'danger'} border-0`;
    el.innerHTML = `<div class="d-flex"><div class="toast-body">${esc(msg)}</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
    $('#toasts').append(el);
    const t = new bootstrap.Toast(el, { delay: 3500 });
    el.addEventListener('hidden.bs.toast', () => el.remove());
    t.show();
  }

  async function api(path, { method = 'GET', body, form } = {}) {
    const headers = { Accept: 'application/json' };
    const token = session?.token;
    if (token) headers.Authorization = 'Bearer ' + token;
    let payload;
    if (form) payload = form;
    else if (body !== undefined) { headers['Content-Type'] = 'application/json'; payload = JSON.stringify(body); }
    const res = await fetch(API + path, { method, headers, body: payload });
    const data = await res.json().catch(() => null);
    if (res.status === 401) { showLogin(); throw new Error('Sesi berakhir. Silakan login kembali.'); }
    if (!res.ok) {
      const errs = data?.errors ? Object.values(data.errors).flat().join(' ') : '';
      throw new Error(errs || data?.message || `Permintaan gagal (HTTP ${res.status}).`);
    }
    return data;
  }

  /* ---------- modal ---------- */
  const modalEl = $('#modal');
  const modal = new bootstrap.Modal(modalEl);
  let modalSubmit = null;
  $('#modal-form').addEventListener('submit', async e => {
    e.preventDefault();
    if (!modalSubmit) return;
    const btn = $('#modal-submit');
    btn.disabled = true;
    try { await modalSubmit(new FormData(e.target), e.target); modal.hide(); await route(); }
    catch (err) { toast(err.message, false); }
    finally { btn.disabled = false; }
  });
  function openModal(title, body, onSubmit, submitText = 'Simpan') {
    $('#modal-title').textContent = title;
    $('#modal-body').innerHTML = body;
    $('#modal-submit').textContent = submitText;
    modalSubmit = onSubmit;
    modal.show();
  }
  const opt = (val, label, sel) => `<option value="${esc(val)}" ${sel ? 'selected' : ''}>${esc(label)}</option>`;
  const pager = p => !p || p.last_page <= 1 ? '' : `
    <div class="d-flex justify-content-between align-items-center mt-2 small">
      <span class="text-muted">Halaman ${p.current_page} dari ${p.last_page} · ${p.total} data</span>
      <div class="btn-group btn-group-sm">
        <button class="btn btn-outline-secondary" data-go="${p.current_page - 1}" ${p.current_page <= 1 ? 'disabled' : ''}>Sebelumnya</button>
        <button class="btn btn-outline-secondary" data-go="${p.current_page + 1}" ${p.current_page >= p.last_page ? 'disabled' : ''}>Berikutnya</button>
      </div>
    </div>`;
  const wirePager = (el, fn) => el.querySelectorAll('[data-go]').forEach(b => b.onclick = () => fn(Number(b.dataset.go)));

  /* ---------- pages ---------- */
  const pages = {
    dashboard: { title: 'Dashboard', render: renderDashboard },
    destinations: { title: 'Destinasi', render: renderDestinations },
    categories: { title: 'Kategori', render: renderCategories },
    facilities: { title: 'Fasilitas', render: renderFacilities },
    reviews: { title: 'Ulasan', render: renderReviews },
    users: { title: 'Pengguna', render: renderUsers },
  };

  async function renderDashboard(el) {
    const d = await api('/admin/dashboard');
    const card = (label, value, icon) => `
      <div class="col-6 col-lg">
        <div class="small-box text-bg-light border">
          <div class="inner"><h3>${value}</h3><p>${label}</p></div>
          <i class="small-box-icon ${icon}"></i>
        </div>
      </div>`;
    el.innerHTML = `
      <div class="row g-3 mb-3">
        ${card('Destinasi', d.total_destinations, 'bi bi-map')}
        ${card('Pengguna', d.total_users, 'bi bi-people')}
        ${card('Ulasan', d.total_reviews, 'bi bi-chat-square-text')}
        ${card('Kategori', d.total_categories, 'bi bi-tags')}
        ${card('Fasilitas', d.total_facilities, 'bi bi-cone-striped')}
      </div>
      <div class="row g-3">
        <div class="col-lg-7">
          <div class="card h-100"><div class="card-header fw-semibold">Ulasan terbaru</div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
              <thead><tr><th>Pengguna</th><th>Destinasi</th><th>Rating</th><th>Komentar</th></tr></thead>
              <tbody>${(d.latest_reviews || []).map(r => `<tr>
                <td>${esc(r.user?.name || '-')}</td>
                <td>${esc(r.destination?.name || '-')}</td>
                <td>${'★'.repeat(r.rating)}<span class="text-muted">${'★'.repeat(5 - r.rating)}</span></td>
                <td class="text-truncate" style="max-width:220px">${esc(r.comment || '')}</td></tr>`).join('')
                || '<tr><td colspan="4" class="text-center py-3 text-muted">Belum ada ulasan</td></tr>'}</tbody>
            </table></div>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="card h-100"><div class="card-header fw-semibold">Destinasi rating tertinggi</div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
              <thead><tr><th>Nama</th><th>Rating</th><th>Ulasan</th></tr></thead>
              <tbody>${(d.top_destinations || []).map(x => `<tr>
                <td>${esc(x.name)}</td><td>${x.rating_avg}</td><td>${x.rating_count}</td></tr>`).join('')
                || '<tr><td colspan="3" class="text-center py-3 text-muted">Belum ada data</td></tr>'}</tbody>
            </table></div>
          </div>
        </div>
      </div>`;
  }

  /* ---------- destinasi ---------- */
  async function renderDestinations(el, page = 1, search = '') {
    const d = await api(`/destinations?per_page=10&page=${page}&search=${encodeURIComponent(search)}`);
    el.innerHTML = `
      <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
        <form class="d-flex gap-2" id="f-search">
          <input class="form-control form-control-sm" name="q" placeholder="Cari destinasi…" value="${esc(search)}" style="min-width:220px">
          <button class="btn btn-sm btn-outline-secondary">Cari</button>
        </form>
        <button class="btn btn-sm btn-primary" id="btn-add"><i class="bi bi-plus-lg"></i> Tambah</button>
      </div>
      <div class="card"><div class="table-responsive"><table class="table table-striped align-middle mb-0">
        <thead><tr><th>Foto</th><th>Nama</th><th>Kategori</th><th>Harga</th><th>Rating</th><th>Populer</th><th></th></tr></thead>
        <tbody>${d.data.map(x => `<tr>
          <td>${x.thumbnail_url ? `<img src="${esc(x.thumbnail_url)}" alt="" style="width:56px;height:40px;object-fit:cover;border-radius:4px">` : '<span class="text-muted">—</span>'}</td>
          <td><div class="fw-semibold">${esc(x.name)}</div><small class="text-muted">${esc(x.address || '')}</small></td>
          <td>${esc(x.category?.name || '-')}</td>
          <td>${rp(x.price)}</td>
          <td>${x.rating_avg} <small class="text-muted">(${x.rating_count})</small></td>
          <td>${x.is_popular ? '<span class="badge text-bg-warning">Populer</span>' : ''}</td>
          <td class="text-end text-nowrap">
            <button class="btn btn-sm btn-outline-secondary" data-gallery="${x.id}" title="Galeri"><i class="bi bi-images"></i></button>
            <button class="btn btn-sm btn-outline-primary" data-edit="${x.id}" title="Edit"><i class="bi bi-pencil"></i></button>
            <button class="btn btn-sm btn-outline-danger" data-del="${x.id}" title="Hapus"><i class="bi bi-trash"></i></button>
          </td></tr>`).join('') || '<tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada data</td></tr>'}
        </tbody></table></div>
        <div class="card-body pt-2">${pager(d)}</div>
      </div>`;

    el.querySelector('#f-search').onsubmit = e => { e.preventDefault(); renderDestinations(el, 1, new FormData(e.target).get('q') || ''); };
    el.querySelector('#btn-add').onclick = () => destinationForm(null);
    wirePager(el, p => renderDestinations(el, p, search));
    el.querySelectorAll('[data-edit]').forEach(b => b.onclick = () => destinationForm(Number(b.dataset.edit)));
    el.querySelectorAll('[data-gallery]').forEach(b => b.onclick = () => galleryModal(Number(b.dataset.gallery)));
    el.querySelectorAll('[data-del]').forEach(b => b.onclick = async () => {
      if (!confirm('Hapus destinasi ini beserta foto dan ulasannya?')) return;
      try { await api(`/admin/destinations/${b.dataset.del}`, { method: 'DELETE' }); toast('Destinasi dihapus.'); route(); }
      catch (err) { toast(err.message, false); }
    });
  }

  async function destinationForm(d) {
    const [cats, facs, detail] = await Promise.all([
      api('/categories'), api('/facilities'),
      d ? api(`/destinations/${d}`).catch(() => null) : Promise.resolve(null),
    ]);
    const src = detail || {};
    const chosen = new Set((src.facilities || []).map(f => f.id));
    const field = (label, name, val = '', type = 'text', extra = '') => `
      <div class="col-md-6"><label class="form-label">${label}</label>
        <input class="form-control" type="${type}" name="${name}" value="${esc(val ?? '')}" ${extra}></div>`;
    openModal(d ? 'Edit Destinasi' : 'Tambah Destinasi', `
      <div class="row g-3">
        <div class="col-12"><label class="form-label">Nama <span class="text-danger">*</span></label>
          <input class="form-control" name="name" required value="${esc(src.name || '')}"></div>
        <div class="col-md-6"><label class="form-label">Kategori <span class="text-danger">*</span></label>
          <select class="form-select" name="category_id" required>
            <option value="">Pilih…</option>${cats.map(c => opt(c.id, c.name, src.category_id === c.id)).join('')}
          </select></div>
        <div class="col-md-6"><label class="form-label">Telepon</label>
          <input class="form-control" name="phone" value="${esc(src.phone || '')}"></div>
        <div class="col-12"><label class="form-label">Alamat</label>
          <input class="form-control" name="address" value="${esc(src.address || '')}"></div>
        <div class="col-12"><label class="form-label">Deskripsi</label>
          <textarea class="form-control" name="description" rows="4">${esc(src.description || '')}</textarea></div>
        ${field('Latitude', 'latitude', src.latitude, 'number', 'step="any"')}
        ${field('Longitude', 'longitude', src.longitude, 'number', 'step="any"')}
        ${field('Harga (Rp)', 'price', src.price ?? 0, 'number', 'min="0" step="500"')}
        ${field('Jam buka', 'opening_hours', src.opening_hours)}
        <div class="col-md-6"><label class="form-label">Thumbnail</label>
          <input class="form-control" type="file" name="thumbnail" accept="image/*">
          ${src.thumbnail_url ? `<img src="${esc(src.thumbnail_url)}" class="mt-2 rounded" style="height:64px">` : ''}</div>
        <div class="col-md-6"><label class="form-label">Galeri destinasi</label>
          <input class="form-control" type="file" name="images" accept="image/*" multiple>
          <div class="form-text">Bisa pilih beberapa foto sekaligus (JPG/PNG/WebP, maks 5 MB/foto).</div>
          ${(src.images || []).length ? `<div class="d-flex flex-wrap gap-2 mt-2" id="dest-gallery">${src.images.map(img => `
            <div class="position-relative" data-img="${img.id}">
              <img src="${esc(img.image_url)}" class="rounded" style="height:56px">
              <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 p-0 px-1" data-del-img="${img.id}" title="Hapus foto">&times;</button>
            </div>`).join('')}</div>` : ''}</div>
        <div class="col-12">
          <div class="form-check"><input class="form-check-input" type="checkbox" name="is_popular" id="f-pop" ${src.is_popular ? 'checked' : ''}>
            <label class="form-check-label" for="f-pop">Tampilkan sebagai destinasi populer</label></div>
        </div>
        <div class="col-12"><label class="form-label d-block">Fasilitas</label>
          <div class="d-flex flex-wrap gap-3">${facs.map(f => `
            <div class="form-check"><input class="form-check-input" type="checkbox" name="facility_ids" value="${f.id}" id="fac-${f.id}" ${chosen.has(f.id) ? 'checked' : ''}>
              <label class="form-check-label" for="fac-${f.id}">${esc(f.name)}</label></div>`).join('') || '<span class="text-muted small">Belum ada fasilitas</span>'}
          </div></div>
      </div>`, async (fd) => {
      const out = new FormData();
      for (const k of ['name', 'category_id', 'phone', 'address', 'description', 'latitude', 'longitude', 'price', 'opening_hours']) {
        out.append(k, fd.get(k) ?? '');
      }
      out.append('is_popular', fd.get('is_popular') ? '1' : '0');
      fd.getAll('facility_ids').forEach(id => out.append('facility_ids[]', id));
      const thumb = fd.get('thumbnail');
      if (thumb && thumb.size) out.append('thumbnail', thumb);
      fd.getAll('images').forEach(f => { if (f && f.size) out.append('images[]', f); });
      if (d) out.append('_method', 'PUT');
      await api(d ? `/admin/destinations/${d}` : '/admin/destinations', { method: 'POST', form: out });
      toast(d ? 'Destinasi diperbarui.' : 'Destinasi ditambahkan.');
    });
    $('#dest-gallery')?.addEventListener('click', async e => {
      const btn = e.target.closest('[data-del-img]');
      if (!btn || !confirm('Hapus foto galeri ini?')) return;
      try {
        await api(`/admin/destination-images/${btn.dataset.delImg}`, { method: 'DELETE' });
        btn.closest('[data-img]').remove();
        toast('Foto dihapus.');
      } catch (err) { toast(err.message, false); }
    });
  }

  async function galleryModal(id) {
    const d = await api(`/destinations/${id}`);
    const body = `
      <div id="gallery-list" class="row g-2 mb-3">
        ${(d.images || []).map(img => `
          <div class="col-6 col-md-4" data-img="${img.id}">
            <div class="position-relative">
              <img src="${esc(img.image_url)}" class="w-100 rounded" style="height:110px;object-fit:cover">
              <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1" data-del-img="${img.id}"><i class="bi bi-x-lg"></i></button>
            </div>
          </div>`).join('') || '<div class="col-12 text-muted small">Belum ada foto galeri.</div>'}
      </div>
      <label class="form-label">Tambah foto galeri</label>
      <input type="file" class="form-control" id="gallery-files" accept="image/*" multiple>`;
    openModal(`Galeri — ${d.name}`, body, async (fd) => {
      const files = $('#gallery-files').files;
      if (!files.length) throw new Error('Pilih minimal satu foto.');
      const out = new FormData();
      [...files].forEach(f => out.append('images[]', f));
      await api(`/admin/destinations/${id}/images`, { method: 'POST', form: out });
      toast('Foto diunggah.');
    }, 'Unggah');
    $('#gallery-list').onclick = async e => {
      const btn = e.target.closest('[data-del-img]');
      if (!btn) return;
      if (!confirm('Hapus foto ini?')) return;
      try {
        await api(`/admin/destination-images/${btn.dataset.delImg}`, { method: 'DELETE' });
        btn.closest('[data-img]').remove();
        toast('Foto dihapus.');
      } catch (err) { toast(err.message, false); }
    };
  }

  /* ---------- kategori ---------- */
  async function renderCategories(el) {
    const rows = await api('/categories');
    el.innerHTML = `
      <div class="d-flex justify-content-end mb-3"><button class="btn btn-sm btn-primary" id="btn-add"><i class="bi bi-plus-lg"></i> Tambah</button></div>
      <div class="card"><div class="table-responsive"><table class="table table-striped align-middle mb-0">
        <thead><tr><th>Ikon</th><th>Nama</th><th>Slug</th><th>Deskripsi</th><th>Destinasi</th><th></th></tr></thead>
        <tbody>${rows.map(c => `<tr>
          <td><i class="bi ${esc(c.icon || 'bi-tag')}"></i></td>
          <td class="fw-semibold">${esc(c.name)}</td><td class="text-muted">${esc(c.slug)}</td>
          <td class="text-truncate" style="max-width:260px">${esc(c.description || '')}</td>
          <td>${c.destinations_count ?? 0}</td>
          <td class="text-end text-nowrap">
            <button class="btn btn-sm btn-outline-primary" data-edit="${c.id}"><i class="bi bi-pencil"></i></button>
            <button class="btn btn-sm btn-outline-danger" data-del="${c.id}"><i class="bi bi-trash"></i></button>
          </td></tr>`).join('') || '<tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada data</td></tr>'}</tbody>
      </table></div></div>`;

    const form = c => `<div class="mb-3"><label class="form-label">Nama <span class="text-danger">*</span></label>
        <input class="form-control" name="name" required value="${esc(c?.name || '')}"></div>
      <div class="mb-3"><label class="form-label">Ikon (kelas Bootstrap Icon)</label>
        <input class="form-control" name="icon" placeholder="bi bi-tree" value="${esc(c?.icon || '')}"></div>
      <div class="mb-3"><label class="form-label">Deskripsi</label>
        <textarea class="form-control" name="description" rows="3">${esc(c?.description || '')}</textarea></div>`;
    const save = c => async fd => {
      const payload = { name: fd.get('name'), icon: fd.get('icon') || null, description: fd.get('description') || null };
      await api(c ? `/admin/categories/${c.id}` : '/admin/categories', { method: c ? 'PUT' : 'POST', body: payload });
      toast(c ? 'Kategori diperbarui.' : 'Kategori ditambahkan.');
    };
    el.querySelector('#btn-add').onclick = () => openModal('Tambah Kategori', form(null), save(null));
    el.querySelectorAll('[data-edit]').forEach(b => b.onclick = () =>
      openModal('Edit Kategori', form(rows.find(c => c.id == b.dataset.edit)), save(rows.find(c => c.id == b.dataset.edit))));
    el.querySelectorAll('[data-del]').forEach(b => b.onclick = async () => {
      if (!confirm('Hapus kategori ini? Destinasi di dalamnya ikut terhapus.')) return;
      try { await api(`/admin/categories/${b.dataset.del}`, { method: 'DELETE' }); toast('Kategori dihapus.'); route(); }
      catch (err) { toast(err.message, false); }
    });
  }

  /* ---------- fasilitas ---------- */
  async function renderFacilities(el) {
    const rows = await api('/facilities');
    el.innerHTML = `
      <div class="d-flex justify-content-end mb-3"><button class="btn btn-sm btn-primary" id="btn-add"><i class="bi bi-plus-lg"></i> Tambah</button></div>
      <div class="card"><div class="table-responsive"><table class="table table-striped align-middle mb-0">
        <thead><tr><th>Ikon</th><th>Nama</th><th>Destinasi</th><th></th></tr></thead>
        <tbody>${rows.map(f => `<tr>
          <td><i class="bi ${esc(f.icon || 'bi-cone-striped')}"></i></td>
          <td class="fw-semibold">${esc(f.name)}</td><td>${f.destinations_count ?? 0}</td>
          <td class="text-end text-nowrap">
            <button class="btn btn-sm btn-outline-primary" data-edit="${f.id}"><i class="bi bi-pencil"></i></button>
            <button class="btn btn-sm btn-outline-danger" data-del="${f.id}"><i class="bi bi-trash"></i></button>
          </td></tr>`).join('') || '<tr><td colspan="4" class="text-center py-4 text-muted">Tidak ada data</td></tr>'}</tbody>
      </table></div></div>`;

    const form = f => `<div class="mb-3"><label class="form-label">Nama <span class="text-danger">*</span></label>
        <input class="form-control" name="name" required value="${esc(f?.name || '')}"></div>
      <div class="mb-3"><label class="form-label">Ikon (kelas Bootstrap Icon)</label>
        <input class="form-control" name="icon" placeholder="bi bi-p-square" value="${esc(f?.icon || '')}"></div>`;
    const save = f => async fd => {
      const payload = { name: fd.get('name'), icon: fd.get('icon') || null };
      await api(f ? `/admin/facilities/${f.id}` : '/admin/facilities', { method: f ? 'PUT' : 'POST', body: payload });
      toast(f ? 'Fasilitas diperbarui.' : 'Fasilitas ditambahkan.');
    };
    el.querySelector('#btn-add').onclick = () => openModal('Tambah Fasilitas', form(null), save(null));
    el.querySelectorAll('[data-edit]').forEach(b => b.onclick = () =>
      openModal('Edit Fasilitas', form(rows.find(f => f.id == b.dataset.edit)), save(rows.find(f => f.id == b.dataset.edit))));
    el.querySelectorAll('[data-del]').forEach(b => b.onclick = async () => {
      if (!confirm('Hapus fasilitas ini?')) return;
      try { await api(`/admin/facilities/${b.dataset.del}`, { method: 'DELETE' }); toast('Fasilitas dihapus.'); route(); }
      catch (err) { toast(err.message, false); }
    });
  }

  /* ---------- ulasan ---------- */
  async function renderReviews(el, page = 1) {
    const d = await api(`/admin/reviews?page=${page}`);
    const statuses = ['pending', 'public', 'hidden', 'reported'];
    const cls = { public: 'success', pending: 'warning', hidden: 'secondary', reported: 'danger' };
    el.innerHTML = `
      <div class="card"><div class="table-responsive"><table class="table table-striped align-middle mb-0">
        <thead><tr><th>Pengguna</th><th>Destinasi</th><th>Rating</th><th>Komentar</th><th>Status</th><th></th></tr></thead>
        <tbody>${d.data.map(r => `<tr>
          <td>${esc(r.user?.name || '-')}</td>
          <td>${esc(r.destination?.name || '-')}</td>
          <td>★ ${r.rating}</td>
          <td class="text-truncate" style="max-width:280px">${esc(r.comment || '')}</td>
          <td><span class="badge text-bg-${cls[r.status] || 'secondary'}">${esc(r.status)}</span></td>
          <td class="text-end text-nowrap">
            <select class="form-select form-select-sm d-inline-block w-auto" data-status="${r.id}">
              ${statuses.map(s => opt(s, s, r.status === s)).join('')}
            </select>
            <button class="btn btn-sm btn-outline-danger" data-del="${r.id}"><i class="bi bi-trash"></i></button>
          </td></tr>`).join('') || '<tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada data</td></tr>'}</tbody>
      </table></div>
      <div class="card-body pt-2">${pager(d)}</div></div>`;
    el.querySelectorAll('[data-status]').forEach(s => s.onchange = async () => {
      try {
        await api(`/admin/reviews/${s.dataset.status}/status`, { method: 'PATCH', body: { status: s.value } });
        toast(`Status ulasan diubah menjadi ${s.value}.`);
        route();
      } catch (err) { toast(err.message, false); }
    });
    el.querySelectorAll('[data-del]').forEach(b => b.onclick = async () => {
      if (!confirm('Hapus ulasan ini?')) return;
      try { await api(`/admin/reviews/${b.dataset.del}`, { method: 'DELETE' }); toast('Ulasan dihapus.'); route(); }
      catch (err) { toast(err.message, false); }
    });
    wirePager(el, p => renderReviews(el, p));
  }

  /* ---------- pengguna ---------- */
  async function renderUsers(el, page = 1, search = '', role = '') {
    const qs = new URLSearchParams({ page, per_page: 10 });
    if (search) qs.set('search', search);
    if (role) qs.set('role', role);
    const d = await api('/admin/users?' + qs);
    el.innerHTML = `
      <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
        <form class="d-flex gap-2 flex-wrap" id="f-search">
          <input class="form-control form-control-sm" name="q" placeholder="Cari nama / email…" value="${esc(search)}" style="min-width:200px">
          <select class="form-select form-select-sm w-auto" name="role">
            ${opt('', 'Semua peran', role === '')}${opt('user', 'User', role === 'user')}${opt('admin', 'Admin', role === 'admin')}
          </select>
          <button class="btn btn-sm btn-outline-secondary">Cari</button>
        </form>
        <button class="btn btn-sm btn-primary" id="btn-add"><i class="bi bi-plus-lg"></i> Tambah</button>
      </div>
      <div class="card"><div class="table-responsive"><table class="table table-striped align-middle mb-0">
        <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Ulasan</th><th>Wishlist</th><th>Itinerary</th><th>Terdaftar</th><th></th></tr></thead>
        <tbody>${d.data.map(u => `<tr>
          <td class="fw-semibold">${esc(u.name)}</td>
          <td>${esc(u.email)}</td>
          <td><span class="badge text-bg-${u.role === 'admin' ? 'primary' : 'secondary'}">${esc(u.role)}</span></td>
          <td>${u.reviews_count ?? 0}</td><td>${u.wishlists_count ?? 0}</td><td>${u.itineraries_count ?? 0}</td>
          <td>${tgl(u.created_at)}</td>
          <td class="text-end text-nowrap">
            <button class="btn btn-sm btn-outline-primary" data-edit="${u.id}"><i class="bi bi-pencil"></i></button>
            <button class="btn btn-sm btn-outline-danger" data-del="${u.id}"><i class="bi bi-trash"></i></button>
          </td></tr>`).join('') || '<tr><td colspan="8" class="text-center py-4 text-muted">Tidak ada data</td></tr>'}</tbody>
      </table></div>
      <div class="card-body pt-2">${pager(d)}</div></div>`;
    el.querySelector('#f-search').onsubmit = e => {
      e.preventDefault();
      const f = new FormData(e.target);
      renderUsers(el, 1, f.get('q') || '', f.get('role') || '');
    };
    el.querySelector('#btn-add').onclick = () => userForm(null);
    el.querySelectorAll('[data-edit]').forEach(b => b.onclick = () => userForm(d.data.find(u => u.id == b.dataset.edit)));
    el.querySelectorAll('[data-del]').forEach(b => b.onclick = async () => {
      if (!confirm('Hapus pengguna ini?')) return;
      try { await api(`/admin/users/${b.dataset.del}`, { method: 'DELETE' }); toast('Pengguna dihapus.'); route(); }
      catch (err) { toast(err.message, false); }
    });
    wirePager(el, p => renderUsers(el, p, search, role));
  }

  function userForm(u) {
    openModal(u ? 'Edit Pengguna' : 'Tambah Pengguna', `
      <div class="mb-3"><label class="form-label">Nama <span class="text-danger">*</span></label>
        <input class="form-control" name="name" required value="${esc(u?.name || '')}"></div>
      <div class="mb-3"><label class="form-label">Email <span class="text-danger">*</span></label>
        <input class="form-control" type="email" name="email" required value="${esc(u?.email || '')}"></div>
      <div class="mb-3"><label class="form-label">Peran</label>
        <select class="form-select" name="role">${opt('user', 'User', (u?.role || 'user') === 'user')}${opt('admin', 'Admin', u?.role === 'admin')}</select></div>
      <div class="mb-3"><label class="form-label">Password ${u ? '<span class="text-muted">(kosongkan jika tidak diubah)</span>' : '<span class="text-danger">*</span>'}</label>
        <input class="form-control" type="password" name="password" minlength="6" ${u ? '' : 'required'}></div>`, async fd => {
      const payload = { name: fd.get('name'), email: fd.get('email'), role: fd.get('role') };
      const pw = fd.get('password');
      if (pw) payload.password = pw;
      await api(u ? `/admin/users/${u.id}` : '/admin/users', { method: u ? 'PUT' : 'POST', body: payload });
      toast(u ? 'Pengguna diperbarui.' : 'Pengguna ditambahkan.');
    });
  }

  /* ---------- routing & auth ---------- */
  let current = 0;
  async function route() {
    if (!session) return showLogin();
    const name = location.hash.replace(/^#\/?/, '') || 'dashboard';
    const page = pages[name] ? name : 'dashboard';
    $('#page-title').textContent = pages[page].title;
    document.querySelectorAll('[data-page]').forEach(a => a.classList.toggle('active', a.dataset.page === page));
    const el = $('#page');
    const seq = ++current;
    el.innerHTML = '<div class="text-muted py-5 text-center"><div class="spinner-border spinner-border-sm me-2"></div>Memuat…</div>';
    try {
      await pages[page].render(el);
    } catch (err) {
      if (seq !== current) return;
      if (session) el.innerHTML = `<div class="alert alert-danger">${esc(err.message)}</div>`;
    }
  }

  function showLogin(err) {
    save(null);
    $('#app-view').classList.add('d-none');
    $('#login-view').classList.remove('d-none');
    document.body.className = 'login-page bg-body-secondary';
    const box = $('#login-error');
    if (err) { box.textContent = err; box.classList.remove('d-none'); }
    else box.classList.add('d-none');
  }

  function showApp() {
    $('#login-view').classList.add('d-none');
    $('#app-view').classList.remove('d-none');
    document.body.className = 'layout-fixed sidebar-expand-lg bg-body-tertiary';
    $('#user-name').textContent = session.user?.name || 'Admin';
    route();
  }

  $('#login-form').onsubmit = async e => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const btn = $('#login-btn');
    btn.disabled = true;
    $('#login-error').classList.add('d-none');
    try {
      const res = await api('/login', { method: 'POST', body: { email: fd.get('email'), password: fd.get('password') } });
      if (res.user?.role !== 'admin') {
        await fetch(API + '/logout', { method: 'POST', headers: { Accept: 'application/json', Authorization: 'Bearer ' + res.token } });
        throw new Error('Akun ini bukan admin.');
      }
      save({ token: res.token, user: res.user });
      e.target.reset();
      showApp();
    } catch (err) {
      showLogin(err.message);
    } finally { btn.disabled = false; }
  };

  $('#logout-btn').onclick = async e => {
    e.preventDefault();
    try { await api('/logout', { method: 'POST' }); } catch {}
    showLogin();
  };

  window.addEventListener('hashchange', route);

  // Sesi tersimpan → verifikasi token masih berlaku sebelum tampil.
  if (session) {
    api('/me').then(me => {
      if (me?.role !== 'admin') return showLogin('Akun ini bukan admin.');
      session.user = me;
      save(session);
      showApp();
    }).catch(() => showLogin());
  } else {
    showLogin();
  }
})();
