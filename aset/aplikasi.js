'use strict';

const modal = document.querySelector('#form-modal');
const tanya = document.querySelector('#konfirmasi');
const bisaModal = typeof modal?.showModal === 'function';
const toast = document.querySelector('.sukses');

function tombol(teks, kelas = '') {
  const b = document.createElement('button');
  b.type = 'button';
  b.className = kelas;
  b.textContent = teks;
  return b;
}

function pesanForm(form, teks) {
  const pesan = form.querySelector('[role="alert"]');
  pesan.textContent = teks;
  pesan.hidden = !teks;
  if (teks) pesan.focus();
}

function aturForm(form) {
  const bidang = form.elements;
  const perbarui = () => {
    if (bidang.untuk) {
      const libur = bidang.untuk.value === 'semua';
      bidang.jenis.closest('label').hidden = libur;
      bidang.jenis.disabled = libur;
      bidang.sampai.min = bidang.dari.value;
    }
    if (bidang.jam_mulai) {
      const mulai = bidang.jam_mulai.value;
      const akhir = bidang.jam_selesai.value;
      form.querySelector('[data-malam]').hidden = !(akhir && akhir < mulai);
      bidang.jam_selesai.setCustomValidity(mulai && mulai === akhir ? 'Jam selesai harus berbeda dari jam mulai.' : '');
      const hari = form.querySelector('input[name="hari[]"]');
      hari.setCustomValidity(form.querySelector('.hari :checked') ? '' : 'Pilih hari praktik.');
    }
    if (bidang.ulang) {
      bidang.ulang.setCustomValidity(bidang.baru.value !== bidang.ulang.value ? 'Password tidak sama.' : '');
    }
  };
  form.addEventListener('input', perbarui);
  form.addEventListener('change', perbarui);
  perbarui();
}

async function simpanForm(event) {
  event.preventDefault();
  const form = event.currentTarget;
  if (form.hasAttribute('aria-busy')) return;
  const data = new FormData(form);
  const aksi = event.submitter;
  if (aksi?.name) data.set(aksi.name, aksi.value);
  pesanForm(form, '');
  const kontrol = [...form.querySelectorAll('button,input,select')].filter(el => !el.disabled);
  kontrol.forEach(el => el.disabled = true);
  form.setAttribute('aria-busy', 'true');
  try {
    const respons = await fetch(form.action, {
      method: 'POST', body: data, headers: {'X-Form-Modal': '1'}
    });
    if (respons.redirected || respons.status === 403) {
      throw new Error('Sesi berakhir. Buka kembali halaman dan login ulang.');
    }
    if (respons.status !== 422 && !respons.ok) throw new Error('Penyimpanan gagal. Periksa kembali data sebelum mengulangi.');
    const hasil = await respons.json();
    if (respons.status === 422) {
      pesanForm(form, hasil.pesan);
    } else {
      // Muat ulang halaman asal untuk mengambil token sesi baru setelah mengganti password.
      const dariMenuAkun = form.querySelector('[name="lama"]') && !location.pathname.endsWith('/akun.php');
      if (dariMenuAkun && hasil.tujuan === 'index.php') location.reload();
      else location.assign(hasil.tujuan);
      return;
    }
  } catch (err) {
    pesanForm(form, err instanceof TypeError || err instanceof SyntaxError
      ? 'Hasil penyimpanan belum diketahui. Periksa koneksi dan daftar sebelum mencoba lagi.'
      : err.message);
  }
  kontrol.forEach(el => el.disabled = false);
  form.removeAttribute('aria-busy');
}

function bukaForm(panel, kembali = '') {
  if (modal.open || tanya.open) return;
  const form = panel.querySelector('form').cloneNode(true);
  modal.classList.toggle('kecil', panel.classList.contains('kecil'));
  modal.replaceChildren(form);
  form.querySelectorAll('[data-tutup]').forEach(el => {
    el.hidden = false;
    el.onclick = () => modal.close();
  });
  form.addEventListener('submit', simpanForm);
  aturForm(form);
  modal.oncancel = e => { if (form.hasAttribute('aria-busy')) e.preventDefault(); };
  modal.onclose = () => {
    modal.replaceChildren();
    if (kembali) location.replace(kembali);
  };
  modal.showModal();
  form.querySelector('input:not([type=hidden]), select')?.focus();
}

if (bisaModal) {
  const panel = document.querySelector('[data-panel]');
  if (panel) {
    panel.remove();
    const buka = tombol(panel.querySelector('summary').textContent.trim(), 'tambah');
    buka.setAttribute('aria-haspopup', 'dialog');
    const langsung = panel.open && !new URLSearchParams(location.search).has('tambah');
    const kembali = langsung ? (location.pathname.endsWith('/akun.php') ? 'index.php' : location.pathname) : '';
    buka.onclick = () => bukaForm(panel, kembali);
    document.querySelector('.judul').append(buka);
    if (panel.open) {
      if (!langsung) history.replaceState(history.state, '', location.pathname);
      bukaForm(panel, kembali);
      if (toast && !langsung) modal.querySelector('.isi-form').prepend(toast);
    }
  }

  // Tautan ubah tetap dapat dibuka langsung, termasuk URL jadwal.php?ubah=...
  document.querySelectorAll('a[data-dialog]').forEach(link => {
    link.setAttribute('aria-haspopup', 'dialog');
    link.addEventListener('click', async event => {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      if (link.hasAttribute('aria-busy')) return;
      link.setAttribute('aria-busy', 'true');
      try {
        const resp = await fetch(link.href);
        if (!resp.ok || resp.redirected) return location.assign(resp.url);
        const doc = new DOMParser().parseFromString(await resp.text(), 'text/html');
        const panel = doc.querySelector('[data-panel][open]');
        if (!panel) return location.assign(link.href);
        bukaForm(panel);
      } catch {
        location.assign(link.href);
      } finally {
        link.removeAttribute('aria-busy');
      }
    });
  });
}

const notifikasi = document.querySelector('.sukses');
if (notifikasi) {
  notifikasi.classList.add('toast');
  const tutup = notifikasi.querySelector('button');
  tutup.hidden = false;
  tutup.onclick = () => notifikasi.remove();
  const hilangkan = () => {
    if (notifikasi.matches(':hover, :focus-within')) setTimeout(hilangkan, 1000);
    else notifikasi.remove();
  };
  setTimeout(hilangkan, 5500);
}

let disetujui = null;
document.addEventListener('submit', e => {
  const aksi = e.submitter;
  const pesan = aksi?.dataset.tanya;
  if (!pesan || aksi === disetujui) return;
  if (!bisaModal) {
    if (!confirm(pesan)) e.preventDefault();
    return;
  }
  e.preventDefault();
  const lanjut = tanya.querySelector('[value="ya"]');
  lanjut.textContent = aksi.textContent.trim();
  lanjut.classList.toggle('keluar', ['hapus','nonaktif','keluar'].includes(aksi.value) || lanjut.textContent === 'Nonaktifkan');
  tanya.querySelector('#pertanyaan').textContent = pesan;
  tanya.returnValue = '';
  tanya.onclose = () => {
    if (tanya.returnValue !== 'ya') return;
    disetujui = aksi;
    try { aksi.form.requestSubmit(aksi); } finally { disetujui = null; }
  };
  tanya.showModal();
});

function pasangPencarian(tabel) {
  const kepala = [...tabel.tHead.rows[0].cells].map(el => el.textContent.trim());
  const daftar = [...tabel.tBodies[0].rows].filter(tr => !tr.querySelector('.kosong'));
  if (!daftar.length) return;
  const normal = s => s.toLocaleLowerCase('id').replace(/\s+/g, ' ').trim();
  const isi = daftar.map(tr => [...tr.cells].map((td, i) => {
    if (tabel.classList.contains('kelola') && i > 0 && kepala[i] !== 'Aksi') td.dataset.label = kepala[i];
    return td.querySelector('form') ? '' : td.textContent;
  }).join(' ')).map(normal);
  const bilah = document.createElement('div');
  bilah.className = 'pencarian tanpa-cetak';
  const cari = document.createElement('input');
  cari.type = 'search';
  cari.placeholder = tabel.dataset.cari || 'Cari di tabel ini';
  cari.setAttribute('aria-label', cari.placeholder);
  const hitung = document.createElement('span');
  hitung.setAttribute('role', 'status');
  const hapus = tombol('Reset', 'polos');
  hapus.hidden = true;
  bilah.append(cari);
  const status = document.createElement('select');
  if (tabel.querySelector('.st.hidup, .st.mati')) {
    status.setAttribute('aria-label', 'Status aktif');
    status.add(new Option('Semua status', ''));
    status.add(new Option('Aktif', 'hidup'));
    status.add(new Option('Nonaktif', 'mati'));
    bilah.append(status);
  }
  bilah.append(hapus, hitung);
  const wadah = tabel.closest('.gulir');
  wadah.before(bilah);
  const kosong = document.createElement('p');
  kosong.className = 'kosong tanpa-cetak';
  kosong.hidden = true;
  kosong.textContent = 'Tidak ada hasil. Coba kata lain atau reset pencarian.';
  wadah.append(kosong);
  const saring = () => {
    const kata = normal(cari.value).split(' ');
    let n = 0;
    daftar.forEach((tr,i) => {
      const cocok = kata.every(k => isi[i].includes(k)) &&
        (!status.value || tr.querySelector('.st.' + status.value));
      tr.classList.toggle('tersaring', !cocok);
      if (cocok) n++;
    });
    kosong.hidden = n !== 0;
    hapus.hidden = !cari.value && !status.value;
    hitung.textContent = n + ' dari ' + daftar.length + ' baris' +
      (cari.value && location.pathname.includes('rekap-') ? ' · Total, cetak, dan ekspor tetap untuk seluruh periode' : '');
  };
  hapus.onclick = () => { cari.value = ''; status.value = ''; saring(); cari.focus(); };
  status.addEventListener('change', saring);
  cari.addEventListener('input', saring);
  if (document.querySelector('#jam')) {
    cari.value = history.state?.cariAbsen || '';
    if (cari.value) history.replaceState(null, '');
  }
  saring();
}
document.querySelectorAll('.gulir table').forEach(t => {
  if (t.tHead && t.tBodies.length) pasangPencarian(t);
});

// Jam berjalan mengikuti jam server, bukan jam komputer petugas.
const jam = document.getElementById('jam');
if (jam) {
  const selisih = Number(jam.dataset.server) * 1000 - Date.now();
  const tampil = () => {
    jam.textContent = new Date(Date.now() + selisih).toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour12: false }).replaceAll('.', ':');
  };
  tampil();
  setInterval(tampil, 1000);
  setInterval(() => {
    if (document.querySelector('dialog[open], .pencarian input:focus')) return;
    const cariAbsen = document.querySelector('.pencarian input')?.value;
    if (cariAbsen) history.replaceState({cariAbsen}, '');
    location.reload();
  }, 60000);
}

// Rekap langsung berganti saat tanggal dipilih.
document.querySelectorAll('input[data-otomatis]').forEach(i => i.addEventListener('change', () => i.value && i.form.submit()));
document.querySelectorAll('[data-cetak]').forEach(b => b.addEventListener('click', () => print()));
