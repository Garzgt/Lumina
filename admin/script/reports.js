// ===============================================================
// LUMINA – Reports Dashboard (Final Complete Version)
// ===============================================================

// Run both when loaded normally and when injected by AJAX
document.addEventListener('DOMContentLoaded', initReports);
document.addEventListener('content-loaded', e=>{
  if (e.detail?.includes('reports.php')) initReports();
});

function initReports(){
  const campSel = document.getElementById('reportCampus');
  const deptSel = document.getElementById('reportDepartment');
  const courseSel = document.getElementById('reportCourse');
  const semSel = document.getElementById('reportSemester');
  const typeSel = document.getElementById('reportType');
  const genBtn  = document.getElementById('generateReportBtn');
  const pdfBtn  = document.getElementById('exportPdfBtn');
  const csvBtn  = document.getElementById('exportCsvBtn');

  // prevent double‑binding
  if (!campSel || window.reportsInit) return;
  window.reportsInit = true;

  // ============= Campus → Departments =============
  campSel.addEventListener('change', async ()=>{
    const campusId = campSel.value;
    deptSel.innerHTML = '<option value="all">All Departments</option>';
    courseSel.innerHTML = '<option value="all">All Courses</option>';
    if (campusId === 'all') return;
    try{
      const r = await fetch(`../api/reports/get_filters.php?campus=${campusId}&level=departments`);
      const data = await r.json();
      data.forEach(d=>{
        deptSel.insertAdjacentHTML('beforeend',
          `<option value="${d.department_id}">${d.department_name}</option>`);
      });
    }catch(err){ console.error('Load depts failed:',err); }
  });

  // ============= Department → Courses =============
  deptSel.addEventListener('change', async ()=>{
    const deptId = deptSel.value;
    courseSel.innerHTML = '<option value="all">All Courses</option>';
    if (deptId === 'all') return;
    try{
      const r = await fetch(`../api/reports/get_filters.php?department=${deptId}&level=courses`);
      const data = await r.json();
      data.forEach(c=>{
        courseSel.insertAdjacentHTML('beforeend',
          `<option value="${c.course_id}">${c.course_name}</option>`);
      });
    }catch(err){ console.error('Load courses failed:',err); }
  });

  // ===============================================================
  genBtn.addEventListener('click', ()=>generateReport());
  pdfBtn.addEventListener('click', ()=>exportReport('pdf'));
  csvBtn.addEventListener('click', ()=>exportReport('csv'));

  // ===============================================================
  async function generateReport(){
    const fd = new FormData();
    fd.append('campus_id', campSel.value);
    fd.append('department_id', deptSel.value);
    fd.append('course_id', courseSel.value);
    fd.append('semester_id', semSel.value);
    fd.append('type', typeSel.value);

    const tbody = document.getElementById('reportBody');
    const thead = tbody.closest('table').querySelector('thead tr');

    tbody.innerHTML =
      `<tr><td colspan="6" class="text-center py-4">
        <div class="spinner-border text-maroon"></div>
       </td></tr>`;

    try{
      const res = await fetch('../api/reports/generate_report.php',{method:'POST',body:fd});
      const data = await res.json();

      // -----------------------------------------------------------
      // Dynamic header text
      let headHTML = '';
      let colCount = 6;
      switch(typeSel.value){
        case 'achievers':
          headHTML = `<th>#</th><th>Name</th><th>Course / Dept</th>
                      <th>Semester</th><th>GWA</th><th>Rank</th>`;
          colCount = 6;
          break;
        case 'submissions':
          headHTML = `<th>#</th><th>Name</th><th>Course / Dept</th>
                      <th>Semester</th><th>Status</th><th>Remarks</th>`;
          colCount = 6;
          break;
        case 'students':
          headHTML = `<th>#</th><th>Name</th><th>Course / Dept</th><th>Email</th>`;
          colCount = 4;
          break;
        case 'teachers':
          headHTML = `<th>#</th><th>Name</th><th>Department</th><th>Email</th>`;
          colCount = 4;
          break;
      }
      thead.innerHTML = headHTML;

      // -----------------------------------------------------------
      if (!data.length) {
        tbody.innerHTML = `<tr><td colspan="${colCount}"
          class="text-center text-muted py-3">No records found.</td></tr>`;
        return;
      }

      // -----------------------------------------------------------
      let html = '';
      data.forEach((row,i)=>{
        const name = row.name || '';
        const dept = row.department || '-';
        const course = row.course || '-';
        const semester = row.semester || '-';
        const gwa = row.gwa || row.status || '-';
        const remarks = row.rank || row.remarks || '-';
        const email = row.email || '-';

        if (typeSel.value === 'achievers'){
          html += `<tr>
            <td>${i+1}</td><td>${name}</td>
            <td>${course} / ${dept}</td><td>${semester}</td>
            <td>${gwa}</td><td>${remarks}</td>
          </tr>`;
        }
        else if (typeSel.value === 'submissions'){
          html += `<tr>
            <td>${i+1}</td><td>${name}</td>
            <td>${course} / ${dept}</td><td>${semester}</td>
            <td>${row.status}</td><td>${row.remarks}</td>
          </tr>`;
        }
        else if (typeSel.value === 'students'){
          html += `<tr>
            <td>${i+1}</td><td>${name}</td>
            <td>${course} / ${dept}</td><td>${email}</td>
          </tr>`;
        }
        else if (typeSel.value === 'teachers'){
          html += `<tr>
            <td>${i+1}</td><td>${name}</td>
            <td>${dept}</td><td>${email}</td>
          </tr>`;
        }
      });
      tbody.innerHTML = html;
    }catch(err){
      console.error('Generate report error:',err);
      tbody.innerHTML = `<tr><td colspan="6"
        class="text-center text-danger py-3">Unable to load data.</td></tr>`;
    }
  }

  // ===============================================================
  function exportReport(fmt){
    const params = new URLSearchParams({
      campus_id: campSel.value,
      department_id: deptSel.value,
      course_id: courseSel.value,
      semester_id: semSel.value,
      type: typeSel.value
    });
    window.open(`../api/reports/export_${fmt}.php?${params.toString()}`,'_blank');
  }
}