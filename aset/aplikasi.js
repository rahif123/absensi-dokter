// Minta konfirmasi untuk tombol yang punya data-tanya.
document.addEventListener('submit', e => {
  const tanya = e.submitter && e.submitter.dataset.tanya;
  if (tanya && !confirm(tanya)) e.preventDefault();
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
  setTimeout(() => location.reload(), 60000);
}

// Rekap langsung berganti saat tanggal dipilih.
document.querySelectorAll('input[data-otomatis]').forEach(i => i.addEventListener('change', () => i.value && i.form.submit()));
document.querySelectorAll('[data-cetak]').forEach(b => b.addEventListener('click', () => print()));

// Hari libur berlaku untuk semua dokter, jadi jenis izin tidak perlu dipilih.
const untuk = document.getElementById('untuk');
if (untuk) {
  const atur = () => { document.getElementById('jenis').hidden = untuk.value === 'semua'; };
  untuk.addEventListener('change', atur);
  atur();
}
