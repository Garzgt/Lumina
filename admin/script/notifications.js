document.addEventListener('content-loaded', e=>{
  if (!e.detail.includes('notifications.php')) return;
  initNotifications();
});

function initNotifications(){
  const form = document.getElementById('notifForm');
  const addBtn = document.getElementById('newNotifBtn');

  // --- Create new notification
  addBtn?.addEventListener('click',()=>{
    form.reset();
    form.notification_id.value='';
    document.getElementById('notifModalTitle').textContent='New';
    new bootstrap.Modal('#notifModal').show();
  });

  // --- Save (add or update)
  form?.addEventListener('submit',async ev=>{
    ev.preventDefault();
    const fd=new FormData(form);
    const act = form.notification_id.value ? 'update' : 'send';
    fd.append('action',act);
    try{
      const r=await fetch('../api/notifications/notification_crud.php',{method:'POST',body:fd});
      const msg=await r.text();
      Swal.fire('Success'," ",'success');
      bootstrap.Modal.getInstance(document.getElementById('notifModal')).hide();
      reloadNotifications();
    }catch{ Swal.fire('Error','Save failed','error'); }
  });

  // --- Edit / View existing
  document.addEventListener('click',async e=>{
    const edit=e.target.closest('.editNotifBtn');
    if(!edit) return;
    const id=edit.closest('tr').dataset.id;
    const r=await fetch(`../api/notifications/notification_crud.php?action=get&id=${id}`);
    const data=await r.json();
    form.notification_id.value=data.notification_id;
    form.recipient_id.value=data.recipient_id || '';
    form.type.value=data.type;
    form.message.value=data.message;
    document.getElementById('notifModalTitle').textContent='Edit';
    new bootstrap.Modal('#notifModal').show();
  });

  // --- Delete
  document.addEventListener('click',async e=>{
    const del=e.target.closest('.deleteNotifBtn');
    if(!del) return;
    const id=del.closest('tr').dataset.id;
    const cf=await Swal.fire({title:'Delete this notification?',icon:'warning',showCancelButton:true});
    if(!cf.isConfirmed) return;
    const fd=new FormData();
    fd.append('action','delete');
    fd.append('notification_id',id);
    const r=await fetch('../api/notifications/notification_crud.php',{method:'POST',body:fd});
    const msg=await r.text();
    Swal.fire('Deleted',"Notification Deleted Successfull!",'success');
    reloadNotifications();
  });
}

function reloadNotifications(){
  const main=document.getElementById('main-content');
  main.innerHTML='<div class="text-center py-5"><div class="spinner-border text-maroon"></div></div>';
  fetch('notifications.php')
    .then(r=>r.text())
    .then(html=>{ main.innerHTML=html; initNotifications(); });
}