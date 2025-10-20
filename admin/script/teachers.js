// =============================================================
// Initialize Teacher Filters after content load
// =============================================================
document.addEventListener('content-loaded', (e)=>{
  if (!e.detail.includes('users/teachers.php')) return;
  initTeachersFilters();
});

// =============================================================
// Filter initialization and cascading
// =============================================================
function initTeachersFilters() {
  const campusF = document.getElementById('campusFilter');
  const deptF   = document.getElementById('departmentFilter');
  const search  = document.getElementById('searchTeacher');
  const refresh = document.getElementById('refreshTeachers');

  if (!campusF || !deptF || !search) return;

  // Campus -> Departments cascade
  campusF.addEventListener('change', async ()=>{
    const campusID = campusF.value;
    try {
      const r = await fetch(`../api/academics/get_academics.php?load=departments&campus=${campusID}`);
      const data = await r.json();
      deptF.innerHTML = '<option value="all">All Departments</option>';
      data.forEach(d=> deptF.innerHTML += `<option value="${d.id}">${d.name}</option>`);
    } catch { console.error('Dept load failed'); }
    applyFilters();
  });

  // filtering
  [campusF, deptF, search].forEach(el=>{
    el.addEventListener('input', applyFilters);
    el.addEventListener('change', applyFilters);
  });

  refresh.addEventListener('click', reloadTeachers);

  function applyFilters(){
    const rows = document.querySelectorAll('#teachersBody tr');
    const term = search.value.toLowerCase();
    const campus = campusF.options[campusF.selectedIndex]?.text;
    const dept = deptF.options[deptF.selectedIndex]?.text;

    rows.forEach(row=>{
      const txt = row.textContent.toLowerCase();
      const rc = row.dataset.campus;
      const rd = row.dataset.department;
      const matchSearch = txt.includes(term);
      const matchCampus = campus==='All Campuses'||rc===campus;
      const matchDept = dept==='All Departments'||rd===dept;
      row.style.display = (matchSearch&&matchCampus&&matchDept)?'':'none';
    });
  }
}

// =============================================================
// Delegated CRUD actions
// =============================================================

// Edit
document.addEventListener('click', async e=>{
  if (!e.target.closest('.editTeacherBtn')) return;
  const btn = e.target.closest('.editTeacherBtn');
  const id = btn.dataset.id;
  const name = btn.dataset.name;
  const email = btn.dataset.email;

  const { value: values } = await Swal.fire({
    title: 'Edit Teacher',
    html:
      `<input id="sw-name" class="swal2-input" placeholder="Full Name" value="${name}">`+
      `<input id="sw-email" class="swal2-input" placeholder="Email" value="${email}">`,
    focusConfirm:false,
    preConfirm:()=>({
      name: document.getElementById('sw-name').value.trim(),
      email: document.getElementById('sw-email').value.trim()
    }),
    confirmButtonText:'Save',
    showCancelButton:true
  });
  if (!values) return;

  const fd = new FormData();
  fd.append('action','update');
  fd.append('user_id',id);
  fd.append('full_name',values.name);
  fd.append('email',values.email);

  try {
    const r = await fetch('../api/users/teacher_crud.php',{method:'POST',body:fd});
    const msg = await r.text();
    Swal.fire('Updated',msg,'success');
    reloadTeachers();
  } catch(err){
    console.error(err);
    Swal.fire('Error','Update failed','error');
  }
});

// Delete
document.addEventListener('click', async e=>{
  if (!e.target.closest('.deleteTeacherBtn')) return;
  const btn = e.target.closest('.deleteTeacherBtn');
  const id = btn.dataset.id;

  const confirm = await Swal.fire({
    title: 'Delete Teacher?',
    text:'This action cannot be undone.',
    icon:'warning',
    showCancelButton:true,
    confirmButtonColor:'#d33',
    confirmButtonText:'Yes, delete it'
  });
  if (!confirm.isConfirmed) return;

  const fd = new FormData();
  fd.append('action','delete');
  fd.append('user_id',id);

  try{
    const r = await fetch('../api/users/teacher_crud.php',{method:'POST',body:fd});
    const msg = await r.text();
    Swal.fire('Deleted',msg,'success');
    reloadTeachers();
  }catch(err){
    console.error(err);
    Swal.fire('Error','Delete failed','error');
  }
});

// =============================================================
// Reload component
// =============================================================
function reloadTeachers(){
  const main = document.getElementById('main-content');
  main.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-maroon"></div></div>';
  fetch('users/teachers.php')
    .then(r=>r.text())
    .then(html=>{
      main.innerHTML = html;
      initTeachersFilters();
    });
}