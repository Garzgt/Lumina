document.addEventListener('submission-loaded', () => {
  const form = document.getElementById('submissionForm');
  const submitBtn = document.getElementById('submitBtn');
  const resultTable = document.getElementById('ocrResultTable');
  const showSampleBtn = document.getElementById('showSampleBtn');

  // Show sample screenshot modal
  if (showSampleBtn) {
    showSampleBtn.addEventListener('click', () => {
      const modal = new bootstrap.Modal(document.getElementById('sampleModal'));
      modal.show();
    });
  }

  const boxes = [
    { id:'grade', accept:'image/*,.pdf' },
    { id:'cor',   accept:'image/*,.pdf' },
    { id:'id',    accept:'image/*,.pdf' },
    { id:'pic',   accept:'image/*'      }
  ];

  const allUploaded = () =>
    boxes.every(b => document.getElementById(`file-${b.id}`).files.length);

  const toggleSubmit = () => {
    if (allUploaded() && !submitBtn.hasAttribute('data-disqualified'))
         submitBtn.disabled = false;
    else submitBtn.disabled = true;
  };

  const showPreview = (file, imgEl, innerEl) => {
    if (!file) return;
if (file.type === 'application/pdf') {
  imgEl.style.display = 'none';
  
  // Show a PDF preview button
  innerEl.innerHTML = `
    <i class="bi bi-file-earmark-pdf display-6 text-maroon"></i>
    <p class="fw-semibold mt-2">${file.name}</p>
    <button type="button" class="btn btn-outline-primary btn-sm mt-2" id="viewCorPdfBtn">
      <i class="bi bi-eye"></i> View PDF
    </button>
  `;
  // Add event listener for the button
  setTimeout(() => {
    const btn = document.getElementById('viewCorPdfBtn');
    if (btn) {
      btn.onclick = () => {
        const fileUrl = URL.createObjectURL(file);
        // Show in modal
        showPdfModal(fileUrl, file.name);
      };
    }
  }, 100);
  return;
}
    const reader = new FileReader();
    reader.onload = e => {
      imgEl.src = e.target.result;
      imgEl.style.display = 'block';
      innerEl.style.display = 'none';
    };
    reader.readAsDataURL(file);
  };

  boxes.forEach(({ id }) => {
    const area   = document.getElementById(`box-${id}`);
    const input  = document.getElementById(`file-${id}`);
    const inner  = document.getElementById(`inner-${id}`);
    const imgBox = document.getElementById(`img-${id}`);

    if (!area || !input) return;

    area.addEventListener('click', () => input.click());
    area.addEventListener('dragover', e => { e.preventDefault(); area.classList.add('dragover'); });
    area.addEventListener('dragleave', e => { e.preventDefault(); area.classList.remove('dragover'); });
    area.addEventListener('drop', e => {
      e.preventDefault(); area.classList.remove('dragover');
      if (e.dataTransfer.files.length) {
        input.files = e.dataTransfer.files;
        showPreview(input.files[0], imgBox, inner);
        toggleSubmit();
        if (id === 'grade') parseOCR(input.files[0]);
      }
    });
    input.addEventListener('change', () => {
  if (input.files[0]) {
    showPreview(input.files[0], imgBox, inner, area); // Pass area as 4th argument
    area.classList.add('uploaded');
    toggleSubmit();
    if (id === 'grade') parseOCR(input.files[0]);
  } else {
    area.classList.remove('uploaded');
  }
});
  });

  let subjects = [];

  async function parseOCR(file) {
    try {
      Swal.fire({ title:'Reading grades...', allowOutsideClick:false, didOpen:()=>Swal.showLoading() });
      const fd = new FormData(); fd.append('grade_screenshot', file);

      const res = await fetch('../api/ocr_parser.php', { method:'POST', body:fd });
      Swal.close();
      const text = await res.text();
      let json; 
      try { 
        json = JSON.parse(text); 
      } catch(e){ 
        throw new Error('Invalid OCR response');
      }
      if (!json.success) throw new Error(json.message || 'OCR failed.');

      const rawText = json.text || '';
      subjects = [];
      const lines = rawText.split('\n').map(line => line.replace('\r', '').trim());
      for (let i = 0; i < lines.length; i++) {
        const codeMatch = lines[i].match(/Subject\s*:\s*([^\r\n]+)/i);
        if (codeMatch) {
          let code = codeMatch[1].toUpperCase().trim();
          for (let j = i + 1; j < i + 4 && j < lines.length; j++) {
            const gradeMatch = lines[j].match(/Grade\s*:\s*([1-5]\.\d{1,2})/i);
            if (gradeMatch) {
              const grade = parseFloat(gradeMatch[1]);
              const unit = /PATH\s*FIT|PATHFIT/i.test(code) ? 2 : 3;
              subjects.push({ code, grade, unit });
              break;
            }
          }
        }
      }

      // Build editable table and GWA
      let tableHtml = `<table class="table table-bordered">
        <thead>
          <tr class="text-center bg-maroon text-white fw-semibold">
            <th>Course Code</th>
            <th>Equivalent Grade</th>
            <th>Units</th>
          </tr>
        </thead>
        <tbody>`;
      subjects.forEach((subj, idx) => {
        tableHtml += `<tr>
          <td>
            <input type="text" class="form-control code-input" data-idx="${idx}" value="${subj.code}">
          </td>
          <td>
            <input type="number" step="0.01" min="1" max="5" class="form-control grade-input" data-idx="${idx}" value="${subj.grade}">
          </td>
          <td>
            <input type="number" min="1" max="6" class="form-control unit-input" data-idx="${idx}" value="${subj.unit}">
          </td>
        </tr>`;
      });
      tableHtml += `</tbody></table>
      <div class="mt-2 fw-bold">Computed GWA: <span id="computedGWA"></span></div>`;
      resultTable.innerHTML = tableHtml;
      resultTable.style.display = 'block';

      // Editable listeners
      document.querySelectorAll('.code-input').forEach(input => {
        input.addEventListener('input', function() {
          const idx = this.getAttribute('data-idx');
          subjects[idx].code = this.value.toUpperCase();
        });
      });
      document.querySelectorAll('.grade-input').forEach(input => {
        input.addEventListener('input', function() {
          const idx = this.getAttribute('data-idx');
          subjects[idx].grade = parseFloat(this.value) || 0;
          calculateGWA();
        });
      });
      document.querySelectorAll('.unit-input').forEach(input => {
        input.addEventListener('input', function() {
          const idx = this.getAttribute('data-idx');
          subjects[idx].unit = parseInt(this.value) || 0;
          calculateGWA();
        });
      });

      function calculateGWA() {
        const gwaSpan = document.getElementById('computedGWA');
        let tu = 0, tw = 0;
        subjects.forEach(subj => {
          tu += subj.unit;
          tw += subj.unit * subj.grade;
        });
        gwaSpan.textContent = (tu > 0) ? (tw / tu).toFixed(4) : '—';
      }
      calculateGWA();

      // Qualification rule
      const disq = subjects.some(r=>r.grade>=2.00);
      if (disq){
        submitBtn.disabled=true;
        submitBtn.setAttribute('data-disqualified',1);
        Swal.fire({
          icon:'error',
          title:'Not Qualified',
          text:'One or more grades are 2.00 or higher.',
          confirmButtonColor:'#A50000'
        });
      }else{
        submitBtn.removeAttribute('data-disqualified');
        toggleSubmit();
      }
    } catch(err){
      Swal.close();
      Swal.fire('Error', err.message, 'error');
    }
  }

  form.addEventListener('submit', async e => {
    e.preventDefault();

    if (!allUploaded()) {
      Swal.fire('Missing Files','Please upload all required documents.','warning');
      return;
    }
    if (submitBtn.hasAttribute('data-disqualified')) {
      Swal.fire('Not Qualified','Grades 2.00 or higher found.','error');
      return;
    }

    const gwaSpan = document.getElementById('computedGWA');
    const fd = new FormData(form);
    fd.append('gwa', gwaSpan ? gwaSpan.textContent.trim() : '');
    fd.append('subjects_json', JSON.stringify(subjects));
    const sectionField = document.getElementById('sectionInput');
    if (sectionField) fd.append('section', sectionField.value);

    Swal.fire({
      title:'Submit Requirements?',
      text:'Ensure all files and grades are correct before uploading.',
      icon:'question',
      showCancelButton:true,
      confirmButtonColor:'#A50000',
      confirmButtonText:'Submit'
    }).then(async r=>{
      if(!r.isConfirmed) return;
      try{
        const res = await fetch('../api/submit_requirements.php',{method:'POST',body:fd});
        const data = await res.json();
        if(data.success){
          Swal.fire('Uploaded!', data.message, 'success').then(()=>location.reload());
        }else{
          Swal.fire('Error', data.message || 'Upload failed.', 'error');
        }
      }catch(err){
        Swal.fire('Error', err.message, 'error');
      }
    });
  });

});