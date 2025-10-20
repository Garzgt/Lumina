document.addEventListener('content-loaded', e=>{
  if (!e.detail.includes('settings.php')) return;
  initSettings();
});

function initSettings(){
  const form = document.getElementById('settingsForm');
  const upload = document.getElementById('profileUpload');
  const preview = document.getElementById('profilePreview');

  // --- Preview profile pic
  upload?.addEventListener('change', ()=>{
    const f = upload.files[0];
    if(!f) return;
    const reader = new FileReader();
    reader.onload = e => preview.src = e.target.result;
    reader.readAsDataURL(f);
  });

  // --- Save settings form
  form?.addEventListener('submit', async e=>{
    e.preventDefault();
    const pw = form.password.value.trim();
    const pw2 = document.getElementById('confirmPass').value.trim();
    if(pw && pw !== pw2){ Swal.fire('Error','Passwords do not match','error'); return; }

    const fd = new FormData(form);
    if(upload?.files[0]) fd.append('profile_picture', upload.files[0]);
    fd.append('action','update');

    try{
      const r = await fetch('../api/settings/update_settings.php',{method:'POST',body:fd});
      const msg = await r.text();
      Swal.fire('Saved',msg,'success');
    }catch(err){
      Swal.fire('Error','Unable to save settings','error');
      console.error(err);
    }
  });
}