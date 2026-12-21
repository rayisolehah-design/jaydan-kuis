@extends('layouts.app')
@section('title','Inventaris Alat')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Pengelolaan Stok</p><h1>Inventaris Alat</h1><p>Tambah, ubah, dan pantau stok perlengkapan camping.</p></div></div>
<section class="card">
    <div class="card-header"><div><h2>Form Alat</h2><p class="muted">Lengkapi detail alat sebelum menyimpan.</p></div></div>
    <form id="equipmentForm">
        <input type="hidden" id="id">
        <div class="field-grid three">
            <div class="field"><label for="name">Nama alat</label><input id="name" placeholder="Contoh: Tenda 4 orang" required></div>
            <div class="field"><label for="category">Kategori</label><input id="category" placeholder="Contoh: Tenda" required></div>
            <div class="field"><label for="capacity">Kapasitas orang</label><input id="capacity" type="number" min="1" placeholder="Opsional"></div>
            <div class="field"><label for="unit">Satuan</label><input id="unit" value="buah" required></div>
            <div class="field"><label for="stock">Jumlah stok</label><input id="stock" type="number" min="0" required></div>
            <div class="field"><label for="description">Deskripsi</label><input id="description" placeholder="Keterangan singkat"></div>
        </div>
        <div class="form-actions"><button id="equipmentSubmit" class="button" type="submit">Simpan Alat</button></div>
    </form>
    <div id="equipmentMessage" role="status" hidden></div>
</section>
<section class="card">
    <div class="card-header"><div><h2>Daftar Inventaris</h2><p class="muted">Data alat yang tersedia untuk disewa.</p></div></div>
    <div id="equipmentTable" class="loading-state">Memuat inventaris...</div>
</section>
@endsection
@section('scripts')
<script>
function escapeHtml(value){return String(value??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));}
const equipmentForm=document.querySelector('#equipmentForm');
const equipmentTable=document.querySelector('#equipmentTable');
const equipmentMessage=document.querySelector('#equipmentMessage');
const equipmentSubmit=document.querySelector('#equipmentSubmit');
const equipmentById=new Map();
function getField(id){return equipmentForm.querySelector('#'+id);}
function showMessage(text,isError=false){equipmentMessage.hidden=false;equipmentMessage.className=isError?'error':'alert';equipmentMessage.textContent=text;}
function apiError(error,fallback){return error?.message||Object.values(error?.errors||{}).flat().join(' ')||fallback;}
async function load(){
 try{
  const rows=await api('/api/equipment');
  equipmentById.clear();
  rows.forEach(e=>equipmentById.set(e.id,e));
  equipmentTable.innerHTML=rows.length?`<div class="table-wrap"><table><thead><tr><th>Nama</th><th>Kategori</th><th>Kapasitas</th><th>Stok</th><th>Aksi</th></tr></thead><tbody>${rows.map(e=>`<tr><td><strong>${escapeHtml(e.name)}</strong><br><small class="muted">${escapeHtml(e.description||'-')}</small></td><td>${escapeHtml(e.category)}</td><td>${e.capacity||'-'}</td><td>${e.stock} ${escapeHtml(e.unit)}</td><td><div class="action-row"><button type="button" class="button small secondary" data-action="edit" data-id="${e.id}">Edit</button><button type="button" class="button small danger" data-action="delete" data-id="${e.id}">Hapus</button></div></td></tr>`).join('')}</tbody></table></div>`:'<div class="empty-state">Belum ada alat pada inventaris.</div>';
 }catch(error){equipmentTable.innerHTML='<div class="empty-state">Inventaris gagal dimuat.</div>';showMessage(apiError(error,'Inventaris gagal dimuat.'),true);}
}
function editEquipment(id){
 const equipment=equipmentById.get(Number(id));
 if(!equipment)return;
 ['id','name','category','capacity','unit','stock','description'].forEach(k=>getField(k).value=equipment[k]??'');
 equipmentSubmit.textContent='Perbarui Alat';
 getField('name').focus();
}
async function removeEquipment(id){
 if(!confirm('Hapus alat ini?'))return;
 try{
  await api('/api/equipment/'+id,{method:'DELETE'});
  showMessage('Alat berhasil dihapus.');
  await load();
 }catch(error){showMessage(apiError(error,'Alat gagal dihapus.'),true);}
}
equipmentTable.addEventListener('click',event=>{
 const button=event.target.closest('[data-action]');
 if(!button)return;
 if(button.dataset.action==='edit')editEquipment(button.dataset.id);
 if(button.dataset.action==='delete')removeEquipment(button.dataset.id);
});
equipmentForm.addEventListener('submit',async e=>{
 e.preventDefault();
 const id=getField('id').value;
 const body={
  name:getField('name').value,
  category:getField('category').value,
  capacity:getField('capacity').value||null,
  unit:getField('unit').value,
  stock:+getField('stock').value,
  description:getField('description').value
 };
 try{
  await api('/api/equipment'+(id?'/'+id:''),{method:id?'PATCH':'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  equipmentForm.reset();
  getField('unit').value='buah';
  equipmentSubmit.textContent='Simpan Alat';
  showMessage(id?'Alat berhasil diperbarui.':'Alat berhasil ditambahkan.');
  await load();
 }catch(error){showMessage(apiError(error,'Alat gagal disimpan.'),true);}
});
load();
</script>
@endsection
