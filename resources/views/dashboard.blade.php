@extends('layouts.app')
@section('title','Dashboard')
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">Ringkasan Operasional</p><h1>Dashboard Penyewaan</h1><p>Pantau alat yang belum kembali dan riwayat penyewa.</p></div>
    <a class="button" href="{{ route('rentals.create') }}">+ Buat Sewa Baru</a>
</div>
<section class="card">
    <div class="card-header"><div><h2>Belum Kembali</h2><p class="muted">Daftar penyewaan aktif dan jatuh tempo.</p></div></div>
    <div id="pending" class="loading-state">Memuat daftar penyewaan...</div>
</section>
<section class="card">
    <div class="card-header"><div><h2>Riwayat Penyewa</h2><p class="muted">Cari riwayat berdasarkan nomor telepon.</p></div></div>
    <form id="historyForm" class="add-item-row">
        <input id="phone" placeholder="Contoh: 081234567890" required>
        <button class="button" type="submit">Cari Riwayat</button>
    </form>
    <div id="history"></div>
</section>
@endsection
@section('scripts')
<script>
function escapeHtml(value){return String(value??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));}
async function loadPending(){
 const rows=await api('/api/rentals/pending-returns');
 if(!rows.length){document.querySelector('#pending').innerHTML='<div class="empty-state">Tidak ada penyewaan yang belum kembali.</div>';return;}
 document.querySelector('#pending').innerHTML=`<div class="table-wrap"><table><thead><tr><th>Penyewa</th><th>Nomor HP</th><th>Tanggal Kembali</th><th>Status</th><th>Aksi</th></tr></thead><tbody>${rows.map(r=>{
 const late=r.status==='diambil' && r.return_date<new Date().toISOString().slice(0,10);
 return `<tr><td><strong>${escapeHtml(r.renter_name)}</strong></td><td>${escapeHtml(r.phone)}</td><td>${escapeHtml(r.return_date)}</td><td><span class="badge ${late?'late':''}">${late?'TERLAMBAT':escapeHtml(r.status)}</span></td><td><div class="action-row"><button class="button small secondary" onclick="setStatus(${r.id},'diambil')">Ambil</button><button class="button small" onclick="setStatus(${r.id},'kembali')">Kembali</button><button class="button small danger" onclick="setStatus(${r.id},'batal')">Batal</button></div></td></tr>`;
 }).join('')}</tbody></table></div>`;
}
async function setStatus(id,status){await api(`/api/rentals/${id}/status`,{method:'PATCH',headers:{'Content-Type':'application/json'},body:JSON.stringify({status})});loadPending();}
document.querySelector('#historyForm').onsubmit=async e=>{e.preventDefault();const data=await api('/api/rentals/history?phone='+encodeURIComponent(document.querySelector('#phone').value));document.querySelector('#history').innerHTML=`<div class="summary-grid"><div class="summary"><span>Terlambat</span><strong>${data.summary.late_count}</strong></div><div class="summary"><span>Dibatalkan</span><strong>${data.summary.cancelled_count}</strong></div></div><div class="table-wrap"><table><thead><tr><th>Tanggal Sewa</th><th>Status</th><th>Alat</th></tr></thead><tbody>${data.rentals.map(r=>`<tr><td>${escapeHtml(r.pickup_date)} - ${escapeHtml(r.return_date)}</td><td><span class="badge">${escapeHtml(r.status)}</span></td><td>${r.items.map(i=>escapeHtml(i.equipment.name)+' × '+i.quantity).join(', ')}</td></tr>`).join('')}</tbody></table></div>`;}
loadPending();
</script>
@endsection
