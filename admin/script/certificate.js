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
  
  templateCampusSelect?.addEventListener('change', () => {
    openTemplateBtn.disabled = !templateCampusSelect.value;
  });
  
  openTemplateBtn?.addEventListener('click', async () => {
    const campusId = templateCampusSelect.value;
    if (!campusId) return;
    
    // Load existing template
    try {
      const res = await fetch(`../api/certificate/get_template.php?campus_id=${campusId}`);
      const data = await res.json();
      
      if (data.success && data.template) {
        populateTemplateForm(data.template);
      }
      
      document.getElementById('templateCampusId').value = campusId;
      templateModal.style.display = 'flex';
    } catch (err) {
      console.error(err);
      Swal.fire('Error', 'Failed to load template', 'error');
    }
  });
  
  closeModalBtn?.addEventListener('click', () => {
    templateModal.style.display = 'none';
  });
  
  cancelTemplateBtn?.addEventListener('click', () => {
    templateModal.style.display = 'none';
  });
  
  templateModal?.addEventListener('click', (e) => {
    if (e.target === templateModal) {
      templateModal.style.display = 'none';
    }
  });
  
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
        Swal.fire({
          icon: 'success',
          title: 'Generation Complete',
          html: `
            <p><strong>${data.generated}</strong> certificates generated</p>
            <p><strong>${data.skipped}</strong> already existed</p>
          `,
          confirmButtonText: 'OK'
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
  
  // Bulk Email - REMOVED (optional feature)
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
      const res = await fetch('../api/certificate/get_activity.php?limit=5');
      const data = await res.json();
      
      if (data.success && data.activities.length > 0) {
        activityLog.innerHTML = data.activities.map(act => {
          const icons = {
            generated: 'stars',
            downloaded: 'download',
            revoked: 'x-circle-fill',
            emailed: 'envelope'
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
    
    form.university_name.value = template.university_name || '';
    form.campus_display_name.value = template.campus_display_name || '';
    form.certificate_title.value = template.certificate_title || '';
    form.recognition_intro.value = template.recognition_intro || '';
    form.campus_head_name.value = template.campus_head_name || '';
    form.campus_head_title.value = template.campus_head_title || '';
    form.issuance_location.value = template.issuance_location || '';
    
    document.getElementById('currentBg').textContent = template.background_image || 'None';
    document.getElementById('currentPsuLogo').textContent = template.psu_main_logo || 'Default';
    document.getElementById('currentCampusLogo').textContent = template.campus_logo || 'None';
  }
  
}