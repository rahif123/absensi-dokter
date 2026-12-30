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

// Isian seperti 8, 0800, atau 8.30 dirapikan menjadi HH:MM sebelum divalidasi.
function rapikanJam(teks) {
  const m = teks.trim().match(/^(\d{1,2})(?:[.:]?(\d{2}))?$/);
  return m ? m[1].padStart(2, '0') + ':' + (m[2] ?? '00') : teks;
}
document.addEventListener('change', e => {
  if (e.target.matches('.jam24')) e.target.value = rapikanJam(e.target.value);
}, true);

function aturForm(form) {
  const bidang = form.elements;
  const perbarui = () => {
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
  notifikasi.style.top = Math.max(18, document.querySelector('header').getBoundingClientRect().bottom + 12) + 'px';
  const tutup = notifikasi.querySelector('button');
  tutup.hidden = false;
  tutup.onclick = () => notifikasi.remove();
  const hilangkan = () => {
    if (notifikasi.matches(':hover, :focus-within')) setTimeout(hilangkan, 1000);
    else notifikasi.remove();
  };
  setTimeout(hilangkan, 5500);
}

const jamTanya = document.createElement('span');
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
  lanjut.classList.toggle('bahaya', ['hapus','nonaktif'].includes(aksi.value));
  tanya.querySelector('#pertanyaan').replaceChildren(pesan, ...(jam ? ['\nJam sekarang ', jamTanya] : []));
  tanya.returnValue = '';
  tanya.onclose = () => {
    if (tanya.returnValue !== 'ya') return;
    disetujui = aksi;
    try { aksi.form.requestSubmit(aksi); } finally { disetujui = null; }
  };
  tanya.showModal();
});

const normal = s => s.toLocaleLowerCase('id').replace(/\s+/g, ' ').trim();

function pasangPencarian(tabel) {
  const kepala = [...tabel.tHead.rows[0].cells].map(el => el.textContent.trim());
  const daftar = [...tabel.tBodies].flatMap(t => [...t.rows]).filter(tr => !tr.matches('.kelompok') && !tr.querySelector('.kosong'));
  if (!daftar.length) return;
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
    // Halaman absen sudah punya ringkasan, jadi jumlah baris hanya tampil saat mencari.
    hitung.textContent = document.querySelector('#jam') && !cari.value ? '' : n + ' dari ' + daftar.length + ' baris';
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
document.querySelectorAll('.gulir table:not([data-rekap])').forEach(t => {
  if (t.tHead && t.tBodies.length) pasangPencarian(t);
});

// Ganti daftar bawaan browser pada filter dokter. Tanpa JavaScript datalist tetap berfungsi.
function pasangPilihan(input) {
  const pilihan = [...input.list.options].map(o => ({nama: o.value, ket: o.getAttribute('label') || ''}));
  input.removeAttribute('list');
  input.spellcheck = false;
  const wadah = document.createElement('div');
  wadah.className = 'pilihan';
  const label = input.closest('label');
  label.before(wadah);
  const daftar = document.createElement('ul');
  daftar.id = 'pilihan-' + input.name;
  daftar.hidden = true;
  daftar.setAttribute('role', 'listbox');
  daftar.setAttribute('aria-label', input.placeholder);
  wadah.append(label, daftar);
  const atribut = {role: 'combobox', 'aria-autocomplete': 'list', 'aria-controls': daftar.id, 'aria-expanded': 'false'};
  Object.entries(atribut).forEach(([k, v]) => input.setAttribute(k, v));

  let sorot = -1;
  const tandai = i => {
    daftar.querySelector('.sorot')?.classList.remove('sorot');
    sorot = i;
    const el = daftar.querySelectorAll('[role=option]')[i];
    if (!el) return input.removeAttribute('aria-activedescendant');
    el.classList.add('sorot');
    el.scrollIntoView({block: 'nearest'});
    input.setAttribute('aria-activedescendant', el.id);
  };
  const tutup = () => {
    daftar.hidden = true;
    input.setAttribute('aria-expanded', 'false');
    tandai(-1);
  };
  const buka = kata => {
    const cocok = pilihan.filter(p => normal(p.nama).includes(normal(kata)));
    if (!kata) cocok.unshift({nama: '', ket: ''});
    daftar.replaceChildren(...cocok.map((p, i) => {
      const li = document.createElement('li');
      li.id = daftar.id + '-' + i;
      li.setAttribute('role', 'option');
      li.setAttribute('aria-selected', String(normal(p.nama) === normal(input.value)));
      li.textContent = p.nama || input.placeholder;
      if (p.ket) {
        const ket = document.createElement('span');
        ket.className = 'st mati';
        ket.textContent = p.ket;
        li.append(' ', ket);
      }
      li.onclick = () => { input.value = p.nama; tutup(); };
      return li;
    }));
    if (!cocok.length) {
      const li = document.createElement('li');
      li.className = 'ket';
      li.setAttribute('role', 'presentation');
      li.textContent = 'Dokter tidak ditemukan.';
      daftar.append(li);
    }
    daftar.hidden = false;
    input.setAttribute('aria-expanded', 'true');
    tandai(-1);
    daftar.querySelector('[aria-selected=true]')?.scrollIntoView({block: 'nearest'});
  };
  // Saat dibuka tampilkan semua dokter, baru disaring ketika pengguna mengetik.
  input.addEventListener('click', () => { if (daftar.hidden) buka(''); });
  input.addEventListener('input', () => buka(input.value));
  input.addEventListener('blur', tutup);
  daftar.addEventListener('mousedown', e => e.preventDefault());
  input.addEventListener('keydown', e => {
    if (e.isComposing) return;
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault();
      if (daftar.hidden) buka('');
      const n = daftar.querySelectorAll('[role=option]').length;
      if (n) tandai(e.key === 'ArrowDown' ? (sorot + 1) % n : (sorot < 1 ? n : sorot) - 1);
    } else if (e.key === 'Enter' && sorot >= 0) {
      e.preventDefault();
      daftar.querySelector('.sorot').click();
    } else if (e.key === 'Escape' && !daftar.hidden) {
      e.preventDefault();
      tutup();
    }
  });
}
document.querySelectorAll('.filter-rekap input[list]').forEach(pasangPilihan);
// Jam berjalan mengikuti jam server, bukan jam komputer petugas.
const jam = document.getElementById('jam');
if (jam) {
  const selisih = Number(jam.dataset.server) * 1000 - Date.now();
  const tampil = () => {
    jam.textContent = new Date(Date.now() + selisih).toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour12: false }).replaceAll('.', ':');
    jamTanya.textContent = jam.textContent;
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

document.querySelectorAll('[data-cetak]').forEach(b => b.addEventListener('click', () => print()));
