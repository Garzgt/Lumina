document.addEventListener('content-loaded', e => {
  if (!e.detail.includes('certificate.php')) return;
  initStudentCertificate();
});

function initStudentCertificate() {
  
  console.log('📜 Student Certificate Module Initialized');

  loadStudentCertificates();

  // ═════════════════════════════════════════
  // MODAL CONTROLS
  // ═════════════════════════════════════════
  
  const previewModal = document.getElementById('previewModal');
  const closePreview = document.getElementById('closePreview');
  const closePreviewBtn = document.getElementById('closePreviewBtn');
  
  closePreview?.addEventListener('click', () => {
    previewModal.style.display = 'none';
    document.getElementById('previewFrame').src = '';
  });
  
  closePreviewBtn?.addEventListener('click', () => {
    previewModal.style.display = 'none';
    document.getElementById('previewFrame').src = '';
  });
  
  // Close on overlay click
  previewModal?.addEventListener('click', (e) => {
    if (e.target === previewModal) {
      previewModal.style.display = 'none';
      document.getElementById('previewFrame').src = '';
    }
  });

  // ═════════════════════════════════════════
  // LOAD CERTIFICATES
  // ═════════════════════════════════════════
  
  async function loadStudentCertificates() {
    const grid = document.getElementById('certificatesGrid');
    const emptyState = document.getElementById('emptyState');
    
    try {
      const res = await fetch('../api/certificate/get_student_certificates.php');
      const data = await res.json();
      
      if (data.success && data.certificates.length > 0) {
        renderCertificates(data.certificates);
        emptyState.style.display = 'none';
        
        // Update count
        document.getElementById('certCount').textContent = data.certificates.length;
      } else {
        grid.innerHTML = '';
        emptyState.style.display = 'block';
        document.getElementById('certCount').textContent = '0';
      }
    } catch (err) {
      console.error('Error loading certificates:', err);
      grid.innerHTML = `
        <div class="student-cert-loading">
          <i class="bi bi-exclamation-triangle" style="font-size: 3rem; color: #ef4444; margin-bottom: 1rem;"></i>
          <p>Failed to load certificates. Please try again later.</p>
        </div>
      `;
    }
  }

  // ═════════════════════════════════════════
  // RENDER CERTIFICATES
  // ═════════════════════════════════════════
  
  function renderCertificates(certificates) {
    const grid = document.getElementById('certificatesGrid');
    
    grid.innerHTML = certificates.map(cert => {
      const isDownloaded = cert.downloaded_at !== null;
      const generatedDate = new Date(cert.generated_at).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
      });
      
      return `
        <div class="student-cert-card" data-cert-id="${cert.certificate_id}">
          <div class="cert-card-header">
            <div class="cert-card-semester">
              <i class="bi bi-calendar-event"></i>
              ${cert.semester_name}
            </div>
            <div class="cert-card-title">
              <i class="bi bi-award-fill"></i>
              Academic Achiever
              ${cert.is_top25 ? `
                <span class="cert-top25-badge">
                  <i class="bi bi-star-fill"></i>
                  Top 25
                </span>
              ` : ''}
            </div>
          </div>
          
          <div class="cert-card-body">
            
            <!-- Stats Grid -->
            <div class="cert-stats-grid">
              <div class="cert-stat-item">
                <div class="cert-stat-label">
                  <i class="bi bi-graph-up"></i> GWA
                </div>
                <div class="cert-stat-value">${cert.gwa}</div>
              </div>
              
              <div class="cert-stat-item">
                <div class="cert-stat-label">
                  <i class="bi bi-trophy"></i> Dept. Rank
                </div>
                <div class="cert-stat-value rank">#${cert.rank_department}</div>
              </div>
              
              ${cert.is_top25 ? `
                <div class="cert-stat-item">
                  <div class="cert-stat-label">
                    <i class="bi bi-star"></i> Overall Rank
                  </div>
                  <div class="cert-stat-value rank">#${cert.rank_overall}</div>
                </div>
              ` : ''}
              
              <div class="cert-stat-item">
                <div class="cert-stat-label">
                  <i class="bi bi-building"></i> Department
                </div>
                <div class="cert-stat-value" style="font-size: 0.875rem; line-height: 1.2;">
                  ${cert.department_name}
                </div>
              </div>
            </div>
            
            <!-- Verification Section -->
            <div class="cert-verification-section">
              <div class="cert-verification-label">
                <i class="bi bi-shield-check"></i>
                Verification Code
              </div>
              <div class="cert-verification-code">${cert.verification_code}</div>
            </div>
            
            <!-- Meta Info -->
            <div class="cert-meta-info">
              <span class="cert-date">
                <i class="bi bi-clock"></i>
                ${generatedDate}
              </span>
              <span class="cert-status-badge cert-status-${isDownloaded ? 'downloaded' : 'pending'}">
                <i class="bi bi-${isDownloaded ? 'check-circle-fill' : 'hourglass-split'}"></i>
                ${isDownloaded ? 'Downloaded' : 'Ready'}
              </span>
            </div>
            
            <!-- Actions -->
            <div class="cert-card-actions">
              <button class="cert-btn cert-btn-preview" onclick="previewCertificate(${cert.certificate_id})">
                <i class="bi bi-eye"></i>
                Preview
              </button>
              <button class="cert-btn cert-btn-download" onclick="downloadCertificate(${cert.certificate_id})">
                <i class="bi bi-download"></i>
                Download
              </button>
            </div>
            
          </div>
        </div>
      `;
    }).join('');
  }

  // ═════════════════════════════════════════
  // PREVIEW CERTIFICATE
  // ═════════════════════════════════════════
  
  window.previewCertificate = function(certId) {
    const modal = document.getElementById('previewModal');
    const iframe = document.getElementById('previewFrame');
    
    iframe.src = `../api/certificate/view_certificate.php?id=${certId}`;
    modal.style.display = 'flex';
    
    // Set download button data
    document.getElementById('downloadFromPreview').onclick = () => {
      downloadCertificate(certId);
    };
  };

  // ═════════════════════════════════════════
  // DOWNLOAD CERTIFICATE
  // ═════════════════════════════════════════
  
  window.downloadCertificate = async function(certId) {
    try {
      // Show loading toast
      Swal.fire({
        title: 'Preparing Download',
        text: 'Please wait...',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
      });
      
      // Trigger download
      window.location.href = `../api/certificate/download_certificate.php?id=${certId}`;
      
      // Close loading after a short delay
      setTimeout(() => {
        Swal.close();
        
        // Show success message
        Swal.fire({
          icon: 'success',
          title: 'Download Started',
          text: 'Your certificate is being downloaded!',
          timer: 2000,
          showConfirmButton: false
        });
        
        // Reload certificates to update status
        setTimeout(() => loadStudentCertificates(), 2000);
      }, 1000);
      
    } catch (err) {
      console.error('Download error:', err);
      Swal.fire('Error', 'Failed to download certificate', 'error');
    }
  };

}