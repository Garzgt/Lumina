// =============================================================
// LUMINA – Departments Page interactions (Add / Edit / Delete)
// =============================================================


// ---- FILTER HANDLER ----
document.addEventListener('change', (e) => {
  if (e.target.id === 'campusFilter') {
    const selected = e.target.value;
    const rows = document.querySelectorAll('#deptBody tr');

    rows.forEach(row => {
      if (selected === 'all') {
        row.style.display = '';
      } else {
        // Hide if campus name doesn't match
        const campusName = row.querySelector('td:nth-child(3)').textContent.trim();
        const campusSelectText = e.target.options[e.target.selectedIndex].text;
        row.style.display = campusName === campusSelectText ? '' : 'none';
      }
    });
  }
});











document.addEventListener('click', async (e) => {

  // ===== ADD DEPARTMENT =====
  if (e.target.closest('#addDepartmentBtn')) {
    // load campus options from DB for select
    const response = await fetch('../api/academics/get_academics.php?load=campuses');
    const campuses = await response.json(); // returns [{id:1, name:"Main Campus"}, …]
    const optionsHtml = campuses.map(c => 
        `<option value="${c.id}">${c.name}</option>`).join('');

    const { value: formValues } = await Swal.fire({
      title: 'Add Department',
      html: `
        <input id="deptName" class="swal2-input" placeholder="Department name">
        <select id="deptCampus" class="swal2-select">${optionsHtml}</select>
      `,
      focusConfirm: false,
      preConfirm: () => {
        const name = document.getElementById('deptName').value;
        const campus = document.getElementById('deptCampus').value;
        if(!name) Swal.showValidationMessage('Please enter department name');
        return { name, campus };
      },
      confirmButtonColor: '#A50000',
      showCancelButton: true,
      confirmButtonText: 'Add'
    });

    if (formValues) {
      fetch('../api/academics/department_crud.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
          action:'add',
          department_name: formValues.name,
          campus_id: formValues.campus
        })
      })
      .then(r=>r.text()).then(msg=>{
        Swal.fire('Added!', msg, 'success');
        reloadDepartments();
      });
    }
  }

  // ===== EDIT DEPARTMENT =====
  if (e.target.closest('.editDeptBtn')) {
    const btn = e.target.closest('.editDeptBtn');
    const id = btn.dataset.id;
    const name = btn.dataset.name;

    // campus list
    const response = await fetch('../api/academics/get_academics.php?load=campuses');
    const campuses = await response.json();
    const optionsHtml = campuses
      .map(c => `<option value="${c.id}" ${c.name===btn.dataset.campus?'selected':''}>${c.name}</option>`)
      .join('');

    const { value: formValues } = await Swal.fire({
      title: 'Edit Department',
      html: `
        <input id="deptName" class="swal2-input" value="${name}">
        <select id="deptCampus" class="swal2-select">${optionsHtml}</select>
      `,
      focusConfirm:false,
      preConfirm:()=>({
        name: document.getElementById('deptName').value,
        campus: document.getElementById('deptCampus').value
      }),
      confirmButtonColor:'#A50000',
      showCancelButton: true,
      confirmButtonText:'Update'
    });

    if(formValues){
      fetch('../api/academics/department_crud.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:new URLSearchParams({
          action:'edit',
          department_id:id,
          department_name:formValues.name,
          campus_id:formValues.campus
        })
      })
      .then(r=>r.text()).then(msg=>{
        Swal.fire('Updated!',msg,'success');
        reloadDepartments();
      });
    }
  }

  // ===== DELETE DEPARTMENT =====
  if (e.target.closest('.deleteDeptBtn')) {
    const id = e.target.closest('.deleteDeptBtn').dataset.id;
    const confirm = await Swal.fire({
      title:'Delete this department?',
      icon:'warning',
      showCancelButton:true,
      confirmButtonText:'Yes, delete',
      confirmButtonColor:'#A50000'
    });

    if(confirm.isConfirmed){
      fetch('../api/academics/department_delete.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:new URLSearchParams({department_id:id})
      })
      .then(r=>r.text()).then(msg=>{
        Swal.fire('Deleted!',msg,'success');
        reloadDepartments();
      });
    }
  }
});

// Helper reload
function reloadDepartments(){
  const main=document.getElementById('main-content');
  main.innerHTML='<div class="text-center py-5"><div class="spinner-border text-maroon"></div></div>';
  fetch('academics/departments.php')
    .then(r=>r.text())
    .then(html=>main.innerHTML=html);
}