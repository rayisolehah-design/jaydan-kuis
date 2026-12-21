@extends('layouts.app')
@section('title','Sewa Baru')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Pembuatan Penyewaan</p><h1>Form Sewa Baru</h1><p>Isi data penyewa, pilih paket alat, lalu simpan penyewaan.</p></div></div>
<form id="rentalForm">
    <section class="card">
        <div class="card-header"><div><h2>Data Penyewa</h2><p class="muted">Informasi kontak dan rentang waktu sewa.</p></div></div>
        <div class="field-grid">
            <div class="field"><label for="renter_name">Nama penyewa</label><input id="renter_name" name="renter_name" required></div>
            <div class="field"><label for="phone">Nomor HP</label><input id="phone" name="phone" inputmode="tel" required></div>
            <div class="field"><label for="pickup_date">Tanggal ambil</label><input id="pickup_date" name="pickup_date" type="date" required></div>
            <div class="field"><label for="return_date">Tanggal kembali</label><input id="return_date" name="return_date" type="date" required></div>
            <div class="field full"><label for="address">Alamat</label><textarea id="address" name="address" rows="3"></textarea></div>
            <div class="field full"><label for="notes">Catatan</label><textarea id="notes" name="notes" rows="3"></textarea></div>
        </div>
    </section>
    <section class="card">
        <div class="card-header"><div><h2>Saran Paket AI</h2><p class="muted">Ceritakan kebutuhan untuk mendapatkan draft paket.</p></div></div>
        <div class="field">
            <label for="story">Cerita kebutuhan</label>
            <textarea id="story" rows="4" placeholder="Contoh: 4 orang camping 3 hari, butuh tenda, masak, dan penerangan"></textarea>
        </div>
        <button type="button" class="button secondary" id="aiButton">Minta Saran AI</button>
        <div id="aiAlert" role="status"></div>
    </section>
    <section class="card">
        <div class="card-header"><div><h2>Draft Paket Alat</h2><p class="muted">Draft AI dapat ditambah, dikurangi, atau dihapus sebelum disimpan.</p></div></div>
        <div id="draft" class="draft-list"><div class="empty-state">Paket belum dipilih.</div></div>
    </section>
    <div class="form-actions"><a class="button secondary" href="{{ route('dashboard') }}">Batal</a><button class="button" type="submit">Simpan Penyewaan</button></div>
</form>
@endsection
@section('scripts')
<script>
let equipment=[],draft=[];
function escapeHtml(value){return String(value??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));}
async function loadEquipment(){equipment=await api('/api/equipment');renderDraft();}
function renderDraft(){
 const list=draft.map((x,i)=>{const e=equipment.find(v=>v.id===x.equipment_id);return `<div class="draft-item"><strong>${escapeHtml(e?.name||'Alat '+x.equipment_id)}</strong><input type="number" min="1" aria-label="Jumlah ${escapeHtml(e?.name||'alat')}" value="${x.quantity}" data-index="${i}" data-action="quantity"><button type="button" class="button small danger" data-index="${i}" data-action="remove">Hapus</button></div>`}).join('');
 const options=equipment.map(e=>`<option value="${e.id}">${escapeHtml(e.name)} (stok ${e.stock})</option>`).join('');
 document.querySelector('#draft').innerHTML=(list||'<div class="empty-state">Belum ada alat pada draft.</div>')+`<div class="add-item-row"><select id="addItem">${options}</select><button type="button" class="button secondary" data-action="add">+ Tambah Alat</button></div>`;
}
document.querySelector('#draft').addEventListener('click',event=>{
 const target=event.target.closest('[data-action]');
 if(!target)return;
 if(target.dataset.action==='remove'){draft.splice(+target.dataset.index,1);renderDraft();}
 if(target.dataset.action==='add'){draft.push({equipment_id:+document.querySelector('#addItem').value,quantity:1});renderDraft();}
});
document.querySelector('#draft').addEventListener('change',event=>{
 const target=event.target.closest('[data-action="quantity"]');
 if(target)draft[+target.dataset.index].quantity=+target.value;
});
document.querySelector('#aiButton').onclick=async()=>{
 const f=document.querySelector('#rentalForm'),alertBox=document.querySelector('#aiAlert');
 alertBox.className='alert';alertBox.textContent='Meminta saran AI...';
 try{
  const r=await api('/api/rentals/ai-recommendation',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({story:f.querySelector('#story').value,pickup_date:f.querySelector('#pickup_date').value,return_date:f.querySelector('#return_date').value})});
  if(r.in_scope===false){alertBox.textContent=r.message;return;}
  draft=r.items||[];renderDraft();alertBox.textContent=r.summary||'Saran AI siap diedit.';
 }catch(e){
  if(e.in_scope===false){alertBox.textContent=e.message;return;}
  alertBox.textContent=e.message||'Saran AI gagal. Pilih alat secara manual.';
 }
};
document.querySelector('#rentalForm').onsubmit=async e=>{
 e.preventDefault();const f=e.target,fd=new FormData(f);
 if(!draft.length){alert('Tambahkan minimal satu alat pada draft paket.');return;}
 const body={renter_name:fd.get('renter_name'),phone:fd.get('phone'),address:fd.get('address'),pickup_date:fd.get('pickup_date'),return_date:fd.get('return_date'),notes:fd.get('notes'),items:draft.map(x=>({equipment_id:x.equipment_id,quantity:x.quantity}))};
 try{await api('/api/rentals',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});alert('Penyewaan berhasil disimpan.');location.href='/dashboard';}
 catch(err){alert(err.message||JSON.stringify(err.errors||err));}
};
loadEquipment();
</script>
@endsection
