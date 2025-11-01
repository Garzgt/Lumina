document.addEventListener('content-loaded', e => {
  if (!e.detail.includes('certificate.php')) return;
  initCertificate();
});

function initCertificate() {
  
  // ══════════════════════════════════════════
  // INITIALIZATION
  // ══════════════════════════════════════════
  
  let currentPage = 1;
  let selectedCerts = new Set();
  
  loadCertificates();
  loadRecentActivity();
  
  // ══════════════════════════════════════════
  // TEMPLATE MANAGEMENT
  // ══════════════════════════════════════════
  
  const templateCampusSelect = document.getElementById('templateCampusSelect');
  const openTemplateBtn = document.getElementById('openTemplateConfig');
  const templateModal = document.getElementById('templateModal');
  const closeModalBtn = document.getElementById('closeTemplateModal');
  const cancelTemplateBtn = document.getElementById('cancelTemplate');
  const templateForm = document.getElementById('templateForm');
  const previewCanvas = document.getElementById('templatePreview'); // MOVED HERE - DECLARE FIRST
  
  templateCampusSelect?.addEventListener('change', () => {
    openTemplateBtn.disabled = !templateCampusSelect.value;
  });
  
  openTemplateBtn?.addEventListener('click', async () => {
  const campusId = templateCampusSelect.value;
  if (!campusId) return;
  
  Swal.fire({
    title: 'Loading Template...',
    allowOutsideClick: false,
    didOpen: () => Swal.showLoading()
  });
  
  try {
    const res = await fetch(`../api/certificate/get_template.php?campus_id=${campusId}`);
    const data = await res.json();
    
    Swal.close();
    
    if (data.success && data.template) {
      populateTemplateForm(data.template);
      
      // Load BLOB images for preview
      if (data.template.background_image_url) {
        previewCanvas.innerHTML = `
          <img src="${data.template.background_image_url}" 
               style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px;"
               alt="Current Background"
               onerror="this.parentElement.innerHTML='<div class=\'cert-preview-placeholder\'><i class=\'bi bi-image\'></i><p>Image load error</p></div>'">
        `;
        previewCanvas.style.position = 'relative';
        
        // Add campus logo badge
        if (data.template.campus_logo_url) {
          const campusBadge = document.createElement('div');
          campusBadge.className = 'preview-campus-logo';
          campusBadge.style.cssText = 'position: absolute; top: 20px; right: 20px; width: 60px; height: 60px; border: 2px solid white; border-radius: 50%; overflow: hidden; background: white; box-shadow: 0 4px 12px rgba(0,0,0,0.2);';
          campusBadge.innerHTML = `<img src="${data.template.campus_logo_url}" style="width: 100%; height: 100%; object-fit: cover;">`;
          previewCanvas.appendChild(campusBadge);
        }
        
        // Add PSU logo badge
        if (data.template.psu_logo_url) {
          const psuBadge = document.createElement('div');
          psuBadge.className = 'preview-psu-logo';
          psuBadge.style.cssText = 'position: absolute; top: 20px; left: 20px; width: 60px; height: 60px; border: 2px solid white; border-radius: 50%; overflow: hidden; background: white; box-shadow: 0 4px 12px rgba(0,0,0,0.2);';
          psuBadge.innerHTML = `<img src="${data.template.psu_logo_url}" style="width: 100%; height: 100%; object-fit: cover;">`;
          previewCanvas.appendChild(psuBadge);
        }
      } else {
        previewCanvas.innerHTML = `
          <div class="cert-preview-placeholder">
            <i class="bi bi-image"></i>
            <p>No background image uploaded</p>
            <small>Upload to preview</small>
          </div>
        `;
      }
    }
    
    document.getElementById('templateCampusId').value = campusId;
    templateModal.style.display = 'flex';
    
  } catch (err) {
    console.error(err);
    Swal.close();
    Swal.fire('Error', 'Failed to load template', 'error');
  }
});
  
  closeModalBtn?.addEventListener('click', () => {
    templateModal.style.display = 'none';
    resetTemplateModal();
  });
  
  cancelTemplateBtn?.addEventListener('click', () => {
    templateModal.style.display = 'none';
    resetTemplateModal();
  });
  
  templateModal?.addEventListener('click', (e) => {
    if (e.target === templateModal) {
      templateModal.style.display = 'none';
      resetTemplateModal();
    }
  });
  
  function resetTemplateModal() {
    // Reset form
    document.getElementById('templateForm')?.reset();
    
    // Reset preview to placeholder
    if (previewCanvas) {
      previewCanvas.innerHTML = `
        <div class="cert-preview-placeholder">
          <i class="bi bi-image"></i>
          <p>Template preview will appear here</p>
        </div>
      `;
    }
    
    // Reset current file indicators
    document.getElementById('currentBg').textContent = 'None';
    document.getElementById('currentPsuLogo').textContent = 'Default';
    document.getElementById('currentCampusLogo').textContent = 'None';
  }
  
  // ══════════════════════════════════════════
  // TEMPLATE PREVIEW FUNCTIONALITY
  // ══════════════════════════════════════════
  
  const backgroundInput = templateForm?.querySelector('input[name="background_image"]');
  const campusLogoInput = templateForm?.querySelector('input[name="campus_logo"]');
  const psuLogoInput = templateForm?.querySelector('input[name="psu_main_logo"]');
  
  // Preview background image
  backgroundInput?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file && file.type.startsWith('image/')) {
      const reader = new FileReader();
      reader.onload = function(event) {
        previewCanvas.innerHTML = `
          <img src="${event.target.result}" 
               style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px;"
               alt="Background Preview">
        `;
        previewCanvas.style.position = 'relative';
      };
      reader.readAsDataURL(file);
    }
  });
  
  // Preview campus logo
  campusLogoInput?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file && file.type.startsWith('image/')) {
      const reader = new FileReader();
      reader.onload = function(event) {
        let badge = previewCanvas.querySelector('.preview-campus-logo');
        if (!badge) {
          badge = document.createElement('div');
          badge.className = 'preview-campus-logo';
          badge.style.cssText = 'position: absolute; top: 20px; right: 20px; width: 60px; height: 60px; border: 2px solid white; border-radius: 50%; overflow: hidden; background: white; box-shadow: 0 4px 12px rgba(0,0,0,0.2);';
          previewCanvas.appendChild(badge);
        }
        badge.innerHTML = `<img src="${event.target.result}" style="width: 100%; height: 100%; object-fit: cover;">`;
      };
      reader.readAsDataURL(file);
    }
  });
  
  // Preview PSU logo
  psuLogoInput?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file && file.type.startsWith('image/')) {
      const reader = new FileReader();
      reader.onload = function(event) {
        let badge = previewCanvas.querySelector('.preview-psu-logo');
        if (!badge) {
          badge = document.createElement('div');
          badge.className = 'preview-psu-logo';
          badge.style.cssText = 'position: absolute; top: 20px; left: 20px; width: 60px; height: 60px; border: 2px solid white; border-radius: 50%; overflow: hidden; background: white; box-shadow: 0 4px 12px rgba(0,0,0,0.2);';
          previewCanvas.appendChild(badge);
        }
        badge.innerHTML = `<img src="${event.target.result}" style="width: 100%; height: 100%; object-fit: cover;">`;
      };
      reader.readAsDataURL(file);
    }
  });
  
  // ══════════════════════════════════════════
  // TEMPLATE FORM SUBMISSION
  // ══════════════════════════════════════════
  
  templateForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const formData = new FormData(templateForm);
    formData.append('action', 'save_template');
    
    try {
      const res = await fetch('../api/certificate/template_crud.php', {
        method: 'POST',
        body: formData
      });
      
      const data = await res.json();
      
      if (data.success) {
        Swal.fire('Success', 'Template saved successfully', 'success');
        templateModal.style.display = 'none';
        resetTemplateModal();
      } else {
        Swal.fire('Error', data.message || 'Failed to save template', 'error');
      }
    } catch (err) {
      console.error(err);
      Swal.fire('Error', 'Failed to save template', 'error');
    }
  });
  
  // ══════════════════════════════════════════
  // CERTIFICATE GENERATION
  // ══════════════════════════════════════════
  
  const generateForm = document.getElementById('generateForm');
  
  generateForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const formData = new FormData(generateForm);
    
    Swal.fire({
      title: 'Generating Certificates',
      html: 'Please wait while certificates are being generated...',
      allowOutsideClick: false,
      didOpen: () => {
        Swal.showLoading();
      }
    });
    
    try {
      const res = await fetch('../api/certificate/generate_certificates.php', {
        method: 'POST',
        body: formData
      });
      
      const data = await res.json();
      
     if (data.success) {
      // SUCCESS - Certificates generated
      let message = `<p><strong>${data.generated}</strong> certificate(s) generated successfully</p>`;
      
      if (data.skipped > 0) {
        message += `<p><strong>${data.skipped}</strong> skipped (already exist)</p>`;
      }
      
      // Show errors if any
      if (data.errors && data.errors.length > 0) {
        message += '<hr><div class="text-start"><p class="text-danger"><strong>⚠️ Errors:</strong></p><ul>';
        data.errors.forEach(err => {
          message += `<li class="text-danger">${err}</li>`;
        });
        message += '</ul></div>';
      }
      
      Swal.fire({
        icon: data.errors && data.errors.length > 0 ? 'warning' : 'success',
        title: 'Generation Complete!',
        html: message,
        confirmButtonText: 'OK',
        width: '600px'
      });
      
      loadCertificates();
      loadRecentActivity();
      updateStats();
    } else {
      Swal.fire('Error', data.message || 'Failed to generate certificates', 'error');
    }
    } catch (err) {
      console.error(err);
      Swal.fire('Error', 'Failed to generate certificates', 'error');
    }
  });
  
  // ══════════════════════════════════════════
  // DYNAMIC DEPARTMENT FILTERING BY CAMPUS
  // ══════════════════════════════════════════
  
  const campusSelect = generateForm?.querySelector('select[name="campus_id"]');
  const departmentSelect = generateForm?.querySelector('select[name="department_id"]');
  
  let allDepartments = [];
  
  // Store all department options on load
  if (departmentSelect) {
    allDepartments = Array.from(departmentSelect.options).map(opt => ({
      value: opt.value,
      text: opt.text,
      campusId: opt.getAttribute('data-campus-id')
    }));
  }
  
  // Filter departments when campus changes
  campusSelect?.addEventListener('change', function() {
    const selectedCampusId = this.value;
    
    if (!departmentSelect) return;
    
    // Clear current options
    departmentSelect.innerHTML = '<option value="">All Departments</option>';
    
    if (!selectedCampusId) {
      // Show all departments if "All Campuses" selected
      allDepartments.forEach(dept => {
        if (dept.value) {
          const option = document.createElement('option');
          option.value = dept.value;
          option.textContent = dept.text;
          option.setAttribute('data-campus-id', dept.campusId);
          departmentSelect.appendChild(option);
        }
      });
    } else {
      // Show only departments for selected campus
      const filteredDepts = allDepartments.filter(dept => 
        dept.campusId === selectedCampusId && dept.value
      );
      
      if (filteredDepts.length > 0) {
        filteredDepts.forEach(dept => {
          const option = document.createElement('option');
          option.value = dept.value;
          option.textContent = dept.text;
          option.setAttribute('data-campus-id', dept.campusId);
          departmentSelect.appendChild(option);
        });
      } else {
        // No departments for this campus
        const option = document.createElement('option');
        option.value = '';
        option.textContent = 'No departments available';
        option.disabled = true;
        departmentSelect.appendChild(option);
      }
    }
  });
  
  // ══════════════════════════════════════════
  // LOAD CERTIFICATES TABLE
  // ══════════════════════════════════════════
  
  async function loadCertificates(page = 1) {
    currentPage = page;
    const tbody = document.getElementById('certificatesBody');
    
    const filters = {
      search: document.getElementById('searchCert')?.value || '',
      semester: document.getElementById('filterSemester')?.value || '',
      campus: document.getElementById('filterCampus')?.value || '',
      status: document.getElementById('filterStatus')?.value || '',
      page: page
    };
    
    tbody.innerHTML = `
      <tr>
        <td colspan="8" class="cert-table-loading">
          <div class="cert-spinner"></div>
          Loading certificates...
        </td>
      </tr>
    `;
    
    try {
      const params = new URLSearchParams(filters);
      const res = await fetch(`../api/certificate/get_certificates.php?${params}`);
      const data = await res.json();
      
      if (data.success) {
        renderCertificatesTable(data.certificates);
        renderPagination(data.total, data.perPage, page);
      } else {
        tbody.innerHTML = `
          <tr>
            <td colspan="8" class="cert-table-loading">
              No certificates found
            </td>
          </tr>
        `;
      }
    } catch (err) {
      console.error(err);
      tbody.innerHTML = `
        <tr>
          <td colspan="8" class="cert-table-loading">
            Error loading certificates
          </td>
        </tr>
      `;
    }
  }
  
  function renderCertificatesTable(certificates) {
    const tbody = document.getElementById('certificatesBody');
    
    if (!certificates || certificates.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="8" class="cert-table-loading">
            No certificates found
          </td>
        </tr>
      `;
      return;
    }
    
    tbody.innerHTML = certificates.map(cert => {
      const statusClass = cert.is_revoked ? 'revoked' : 
                         (cert.downloaded_at ? 'downloaded' : 'pending');
      const statusText = cert.is_revoked ? 'Revoked' :
                        (cert.downloaded_at ? 'Downloaded' : 'Pending');
      const statusIcon = cert.is_revoked ? 'x-circle-fill' :
                        (cert.downloaded_at ? 'check-circle-fill' : 'clock-fill');
      
      return `
        <tr>
          <td>
            <input type="checkbox" 
                   class="cert-checkbox" 
                   data-id="${cert.certificate_id}"
                   ${cert.is_revoked ? 'disabled' : ''}>
          </td>
          <td>
            <strong>${cert.student_name}</strong><br>
            <small style="color:#64748b;">${cert.student_id_number}</small>
          </td>
          <td>${cert.semester_name}</td>
          <td><strong>${cert.gwa}</strong></td>
          <td>
            ${cert.rank_department ? `#${cert.rank_department} Dept` : '-'}<br>
            ${cert.is_top25 ? `<small style="color:#f59e0b;">#${cert.rank_overall} Overall</small>` : ''}
          </td>
          <td>
            <code style="font-size:0.8rem;">${cert.verification_code}</code>
          </td>
          <td>
            <span class="cert-status-badge cert-status-${statusClass}">
              <i class="bi bi-${statusIcon}"></i>
              ${statusText}
            </span>
          </td>
          <td>
            <button class="cert-action-btn cert-action-view" 
                    onclick="viewCertificate(${cert.certificate_id})"
                    title="Preview">
              <i class="bi bi-eye"></i>
            </button>
            <button class="cert-action-btn cert-action-download" 
                    onclick="downloadCertificate(${cert.certificate_id})"
                    title="Download">
              <i class="bi bi-download"></i>
            </button>
            ${!cert.is_revoked ? `
              <button class="cert-action-btn cert-action-revoke" 
                      onclick="revokeCertificate(${cert.certificate_id})"
                      title="Revoke">
                <i class="bi bi-x-circle"></i>
              </button>
            ` : ''}
          </td>
        </tr>
      `;
    }).join('');
    
    attachCheckboxListeners();
  }
  
  function renderPagination(total, perPage, current) {
    const totalPages = Math.ceil(total / perPage);
    const pagination = document.getElementById('certPagination');
    
    if (totalPages <= 1) {
      pagination.innerHTML = '';
      return;
    }
    
    let html = `
      <button class="cert-page-btn" 
              ${current === 1 ? 'disabled' : ''} 
              onclick="certChangePage(${current - 1})">
        <i class="bi bi-chevron-left"></i>
      </button>
    `;
    
    for (let i = 1; i <= totalPages; i++) {
      if (i === 1 || i === totalPages || (i >= current - 1 && i <= current + 1)) {
        html += `
          <button class="cert-page-btn ${i === current ? 'active' : ''}" 
                  onclick="certChangePage(${i})">
            ${i}
          </button>
        `;
      } else if (i === current - 2 || i === current + 2) {
        html += `<span style="padding:0 0.5rem;color:#94a3b8;">...</span>`;
      }
    }
    
    html += `
      <button class="cert-page-btn" 
              ${current === totalPages ? 'disabled' : ''} 
              onclick="certChangePage(${current + 1})">
        <i class="bi bi-chevron-right"></i>
      </button>
    `;
    
    pagination.innerHTML = html;
  }
  
  window.certChangePage = function(page) {
    loadCertificates(page);
  };
  
  // ══════════════════════════════════════════
  // CHECKBOX & BULK ACTIONS
  // ══════════════════════════════════════════
  
  function attachCheckboxListeners() {
    const checkboxes = document.querySelectorAll('.cert-checkbox');
    const selectAll = document.getElementById('selectAll');
    
    selectAll?.addEventListener('change', () => {
      checkboxes.forEach(cb => {
        if (!cb.disabled) {
          cb.checked = selectAll.checked;
          updateSelection(cb);
        }
      });
    });
    
    checkboxes.forEach(cb => {
      cb.addEventListener('change', () => updateSelection(cb));
    });
  }
  
  function updateSelection(checkbox) {
    const id = parseInt(checkbox.dataset.id);
    if (checkbox.checked) {
      selectedCerts.add(id);
    } else {
      selectedCerts.delete(id);
    }
    updateBulkUI();
  }
  
  function updateBulkUI() {
    const bulkActions = document.getElementById('bulkActions');
    const selectedCount = document.getElementById('selectedCount');
    
    if (selectedCerts.size > 0) {
      bulkActions.style.display = 'flex';
      selectedCount.textContent = selectedCerts.size;
    } else {
      bulkActions.style.display = 'none';
    }
  }
  
  document.getElementById('bulkDownload')?.addEventListener('click', async () => {
    const ids = Array.from(selectedCerts);
    
    Swal.fire({
      title: 'Downloading...',
      text: 'Preparing certificates for download',
      allowOutsideClick: false,
      didOpen: () => Swal.showLoading()
    });
    
    try {
      const res = await fetch('../api/certificate/bulk_download.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ids })
      });
      
      if (res.ok) {
        const blob = await res.blob();
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `certificates_${Date.now()}.zip`;
        a.click();
        Swal.close();
      } else {
        Swal.fire('Error', 'Failed to download certificates', 'error');
      }
    } catch (err) {
      console.error(err);
      Swal.fire('Error', 'Failed to download certificates', 'error');
    }
  });
  
  document.getElementById('bulkEmail')?.addEventListener('click', () => {
    Swal.fire('Feature Disabled', 'Email functionality has been disabled', 'info');
  });
  
  document.getElementById('bulkRevoke')?.addEventListener('click', async () => {
    const ids = Array.from(selectedCerts);
    
    const result = await Swal.fire({
      title: 'Revoke Certificates',
      input: 'textarea',
      inputLabel: 'Reason for revocation',
      inputPlaceholder: 'Enter reason...',
      inputAttributes: {
        required: true
      },
      showCancelButton: true,
      confirmButtonText: 'Revoke',
      confirmButtonColor: '#ef4444',
      inputValidator: (value) => {
        if (!value) return 'Please enter a reason';
      }
    });
    
    if (result.isConfirmed) {
      try {
        const res = await fetch('../api/certificate/bulk_revoke.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ ids, reason: result.value })
        });
        
        const data = await res.json();
        
        if (data.success) {
          Swal.fire('Revoked', `${data.revoked} certificate(s) revoked`, 'success');
          loadCertificates(currentPage);
          selectedCerts.clear();
          updateBulkUI();
        } else {
          Swal.fire('Error', data.message || 'Failed to revoke', 'error');
        }
      } catch (err) {
        console.error(err);
        Swal.fire('Error', 'Failed to revoke certificates', 'error');
      }
    }
  });
  
  // ══════════════════════════════════════════
  // INDIVIDUAL ACTIONS
  // ══════════════════════════════════════════
  
  window.viewCertificate = function(id) {
    window.open(`../api/certificate/view_certificate.php?id=${id}`, '_blank');
  };
  
  window.downloadCertificate = function(id) {
    window.location.href = `../api/certificate/download_certificate.php?id=${id}`;
  };
  
  window.revokeCertificate = async function(id) {
    const result = await Swal.fire({
      title: 'Revoke Certificate',
      input: 'textarea',
      inputLabel: 'Reason for revocation',
      inputPlaceholder: 'Enter reason...',
      showCancelButton: true,
      confirmButtonText: 'Revoke',
      confirmButtonColor: '#ef4444',
      inputValidator: (value) => {
        if (!value) return 'Please enter a reason';
      }
    });
    
    if (result.isConfirmed) {
      try {
        const res = await fetch('../api/certificate/revoke_certificate.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id, reason: result.value })
        });
        
        const data = await res.json();
        
        if (data.success) {
          Swal.fire('Revoked', 'Certificate has been revoked', 'success');
          loadCertificates(currentPage);
        } else {
          Swal.fire('Error', data.message || 'Failed to revoke', 'error');
        }
      } catch (err) {
        console.error(err);
        Swal.fire('Error', 'Failed to revoke certificate', 'error');
      }
    }
  };
  
  // ══════════════════════════════════════════
  // VERIFICATION
  // ══════════════════════════════════════════
  
  const verifyForm = document.getElementById('verifyForm');
  
  verifyForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const code = document.getElementById('verifyCode').value.trim();
    const resultDiv = document.getElementById('verifyResult');
    
    if (!code) return;
    
    try {
      const res = await fetch(`../api/certificate/verify_certificate.php?code=${encodeURIComponent(code)}`);
      const data = await res.json();
      
      if (data.valid) {
        resultDiv.className = 'cert-verify-result valid';
        resultDiv.innerHTML = `
          <h4><i class="bi bi-check-circle-fill"></i> Valid Certificate</h4>
          <p><strong>Student:</strong> ${data.student_name}</p>
          <p><strong>Semester:</strong> ${data.semester}</p>
          <p><strong>GWA:</strong> ${data.gwa}</p>
          <p><strong>Rank:</strong> #${data.rank_department} in ${data.department}</p>
          ${data.is_top25 ? `<p><strong>Overall:</strong> #${data.rank_overall} (Top 25)</p>` : ''}
          <p><strong>Issued:</strong> ${new Date(data.generated_at).toLocaleDateString()}</p>
        `;
      } else {
        resultDiv.className = 'cert-verify-result invalid';
        resultDiv.innerHTML = `
          <h4><i class="bi bi-x-circle-fill"></i> Invalid Certificate</h4>
          <p>${data.message || 'Certificate not found or has been revoked'}</p>
        `;
      }
    } catch (err) {
      console.error(err);
      resultDiv.className = 'cert-verify-result invalid';
      resultDiv.innerHTML = `
        <h4><i class="bi bi-exclamation-triangle-fill"></i> Verification Failed</h4>
        <p>Unable to verify certificate. Please try again.</p>
      `;
    }
  });
  
  // ══════════════════════════════════════════
  // RECENT ACTIVITY
  // ══════════════════════════════════════════
  
  async function loadRecentActivity() {
    const activityLog = document.getElementById('activityLog');
    
    try {
      const res = await fetch('../api/certificate/get_activity.php?limit=20');
      const data = await res.json();
      
      if (data.success && data.activities.length > 0) {
        activityLog.innerHTML = data.activities.map(act => {
          const icons = {
            generated: 'stars',
            downloaded: 'download',
            revoked: 'x-circle-fill',
            emailed: 'envelope',
            template: 'palette'
          };
          
          return `
            <div class="cert-activity-item">
              <i class="bi bi-${icons[act.type] || 'circle-fill'}"></i>
              <span>${act.description}</span>
            </div>
          `;
        }).join('');
      } else {
        activityLog.innerHTML = `
          <div class="cert-activity-item">
            <i class="bi bi-info-circle"></i>
            <span>No recent activity</span>
          </div>
        `;
      }
    } catch (err) {
      console.error(err);
    }
  }
  
  // ══════════════════════════════════════════
  // UPDATE STATISTICS
  // ══════════════════════════════════════════
  
  async function updateStats() {
    try {
      const res = await fetch('../api/certificate/get_stats.php');
      const data = await res.json();
      
      if (data.success) {
        document.querySelector('.cert-stat-total .cert-stat-number').textContent = data.total.toLocaleString();
        document.querySelector('.cert-stat-downloaded .cert-stat-number').textContent = data.downloaded.toLocaleString();
        document.querySelector('.cert-stat-pending .cert-stat-number').textContent = data.pending.toLocaleString();
        document.querySelector('.cert-stat-revoked .cert-stat-number').textContent = data.revoked.toLocaleString();
      }
    } catch (err) {
      console.error(err);
    }
  }
  
  // ══════════════════════════════════════════
  // FILTERS
  // ══════════════════════════════════════════
  
  let searchTimeout;
  
  document.getElementById('searchCert')?.addEventListener('input', () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => loadCertificates(1), 500);
  });
  
  document.getElementById('filterSemester')?.addEventListener('change', () => loadCertificates(1));
  document.getElementById('filterCampus')?.addEventListener('change', () => loadCertificates(1));
  document.getElementById('filterStatus')?.addEventListener('change', () => loadCertificates(1));
  
  // ══════════════════════════════════════════
  // HELPER FUNCTIONS
  // ══════════════════════════════════════════
  
function populateTemplateForm(template) {
  const form = document.getElementById('templateForm');
  
  form.university_name.value = template.university_name || 'Pampanga State University';
  form.campus_display_name.value = template.campus_display_name || '';
  form.certificate_title.value = template.certificate_title || 'CERTIFICATE OF RECOGNITION';
  form.recognition_intro.value = template.recognition_intro || 'This certificate is presented to';
  form.campus_head_name.value = template.campus_head_name || '';
  form.campus_head_title.value = template.campus_head_title || 'Campus Director';
  form.issuance_location.value = template.issuance_location || '';
  
  // Update current file indicators
  document.getElementById('currentBg').textContent = template.has_background ? 
    'Uploaded (view in preview)' : 'None';
  document.getElementById('currentPsuLogo').textContent = template.has_psu_logo ? 
    'Uploaded (view in preview)' : 'Default';
  document.getElementById('currentCampusLogo').textContent = template.has_campus_logo ? 
    'Uploaded (view in preview)' : 'None';
}
  
}