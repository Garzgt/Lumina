document.addEventListener('content-loaded', e=>{
  if (!e.detail.includes('semesters.php')) return;
  initSemesters();
});

function initSemesters(){
  const addBtn = document.getElementById('addSemesterBtn');
  const refresh = document.getElementById('refreshSemesters');
  const form = document.getElementById('semesterForm');

  if (!addBtn || !form) return;

  addBtn.addEventListener('click', ()=>{
    form.reset();
    form.semester_id.value = '';
    new bootstrap.Modal('#semesterModal').show();
  });

  refresh.addEventListener('click', reloadSemesters);

  form.addEventListener('submit', async ev=>{
    ev.preventDefault();
    const fd = new FormData(form);
    fd.append('action','save');
    try{
      const r = await fetch('../api/semesters/semester_crud.php',{method:'POST',body:fd});
      const msg = await r.text();
      Swal.fire('Saved',msg,'success');
      bootstrap.Modal.getInstance(document.getElementById('semesterModal')).hide();
      reloadSemesters();
    }catch(err){
      console.error(err);
      Swal.fire('Error','Could not save semester','error');
    }
  });

  document.addEventListener('click', async e=>{
    const edit = e.target.closest('.editSemesterBtn');
    const del  = e.target.closest('.deleteSemesterBtn');
    const pub  = e.target.closest('.publishSemesterBtn');

    if (edit) editSemester(edit.closest('tr').dataset.id);
    if (del)  deleteSemester(del.closest('tr').dataset.id);
    if (pub)  togglePublish(pub.closest('tr').dataset.id);
  });
}

async function editSemester(id){
  const r = await fetch(`../api/semesters/semester_crud.php?action=get&id=${id}`);
  const data = await r.json();
  const form = document.getElementById('semesterForm');
  for (const [k,v] of Object.entries(data)) if (form[k]) form[k].value = v||'';
  new bootstrap.Modal('#semesterModal').show();
}

async function deleteSemester(id){
  const confirm = await Swal.fire({title:'Delete Semester?',icon:'warning',showCancelButton:true});
  if (!confirm.isConfirmed) return;
  const fd = new FormData(); fd.append('action','delete'); fd.append('semester_id',id);
  const r = await fetch('../api/semesters/semester_crud.php',{method:'POST',body:fd});
  const msg = await r.text();
  Swal.fire('Deleted',msg,'success');
  reloadSemesters();
}

async function togglePublish(id){
  const fd = new FormData(); fd.append('action','publish'); fd.append('semester_id',id);
  const r = await fetch('../api/semesters/semester_crud.php',{method:'POST',body:fd});
  const msg = await r.text();
  Swal.fire('Updated',msg,'success');
  reloadSemesters();
}

function reloadSemesters(){
  const main = document.getElementById('main-content');
  main.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-maroon"></div></div>';
  fetch('semesters.php')
    .then(r=>r.text())
    .then(html=>{main.innerHTML = html; initSemesters();});
}