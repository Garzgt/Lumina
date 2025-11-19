(function() {
  
  console.log('═══════════════════════════════════════════════════');
  console.log('LUMINA Top 25 - v2.1 (with Course Filter)');
  console.log('═══════════════════════════════════════════════════');
  
  // ═══════════════════════════════════════════════════════════
  // Configuration
  // ═══════════════════════════════════════════════════════════
  
  function apiPath(rel) {
    let base = '/Lumina/api/';
    if (window.location.pathname.includes('/admin/')) base = '../../api/';
    if (window.location.pathname.includes('/Landing Page/')) base = '/Lumina/api/';
    return base + rel;
  }
  
  const DEFAULT_IMAGE = '../../img/default_user.png';
  
  // ═══════════════════════════════════════════════════════════
  // Helper Functions
  // ═══════════════════════════════════════════════════════════
  
  function getListerType(gwa) {
    const gwaNum = parseFloat(gwa);
    if (gwaNum <= 1.25) {
      return { 
        type: "President's Lister", 
        badge: '<span class="top25-lister-badge top25-badge-president"><i class="bi bi-trophy-fill"></i> President\'s Lister</span>' 
      };
    }
    if (gwaNum <= 1.75) {
      return { 
        type: "Dean's Lister", 
        badge: '<span class="top25-lister-badge top25-badge-dean"><i class="bi bi-award-fill"></i> Dean\'s Lister</span>' 
      };
    }
    return { type: "", badge: "" };
  }
  
  function getBlobImageUrl(userId) {
    if (!userId || userId === 'null' || userId === '0') {
      return DEFAULT_IMAGE;
    }
    return apiPath('file_blob.php') + '?type=profile&id=' + userId + '&t=' + Date.now();
  }
  
  function setImageWithFallback(imgElement, userId, rank) {
    const url = getBlobImageUrl(userId);
    console.log(`📸 Loading image for rank ${rank}, user ${userId}`);
    
    imgElement.src = url;
    imgElement.onerror = function() {
      console.warn(`❌ Image failed for user ${userId}, using default`);
      this.src = DEFAULT_IMAGE;
      this.onerror = null;
    };
  }
  
  // ═══════════════════════════════════════════════════════════
  // Load Departments
  // ═══════════════════════════════════════════════════════════
  
  async function loadDepartments() {
    const campusId = document.getElementById('filterCampus').value;
    const deptSel = document.getElementById('filterDepartment');
    const courseSel = document.getElementById('filterCourse');
    
    // Reset departments and courses
    deptSel.innerHTML = '<option value="">All Departments</option>';
    courseSel.innerHTML = '<option value="">All Courses</option>';
    
    if (!campusId) return;
    
    try {
      const res = await fetch(apiPath('get_academics.php'));
      if (!res.ok) throw new Error('HTTP ' + res.status);
      
      const data = await res.json();
      const campus = data.find(c => c.campus_id == campusId);
      
      if (campus && campus.departments) {
        campus.departments.forEach(d => {
          const opt = document.createElement('option');
          opt.value = d.department_id;
          opt.textContent = d.department_name;
          deptSel.appendChild(opt);
        });
        console.log('✅ Loaded', campus.departments.length, 'departments');
      }
    } catch (error) {
      console.error('❌ Error loading departments:', error);
    }
  }
  
  // ═══════════════════════════════════════════════════════════
  // Load Courses
  // ═══════════════════════════════════════════════════════════
  
  async function loadCourses() {
    const campusId = document.getElementById('filterCampus').value;
    const deptId = document.getElementById('filterDepartment').value;
    const courseSel = document.getElementById('filterCourse');
    
    // Reset courses
    courseSel.innerHTML = '<option value="">All Courses</option>';
    
    if (!campusId || !deptId) return;
    
    try {
      const res = await fetch(apiPath('get_academics.php'));
      if (!res.ok) throw new Error('HTTP ' + res.status);
      
      const data = await res.json();
      const campus = data.find(c => c.campus_id == campusId);
      
      if (campus && campus.departments) {
        const department = campus.departments.find(d => d.department_id == deptId);
        
        if (department && department.courses) {
          department.courses.forEach(c => {
            const opt = document.createElement('option');
            opt.value = c.course_id;
            opt.textContent = `${c.course_code} - ${c.course_name}`;
            courseSel.appendChild(opt);
          });
          console.log('✅ Loaded', department.courses.length, 'courses');
        }
      }
    } catch (error) {
      console.error('❌ Error loading courses:', error);
    }
  }
  
  // ═══════════════════════════════════════════════════════════
  // Load Top 25
  // ═══════════════════════════════════════════════════════════
  
  async function loadTop25() {
    console.log('\n═══════════════════════════════════════════════════');
    console.log('Loading Top 25 Achievers...');
    
    const semesterId = document.getElementById('filterSemester').value;
    const campusId = document.getElementById('filterCampus').value || '';
    const deptId = document.getElementById('filterDepartment').value || '';
    const courseId = document.getElementById('filterCourse').value || '';
    const lister = document.getElementById('filterLister').value || '';
    
    try {
      const params = new URLSearchParams({
        semester_id: semesterId,
        campus_id: campusId,
        department_id: deptId,
        course_id: courseId,
        lister: lister
      });
      
      const url = apiPath('get_top25.php') + '?' + params.toString();
      console.log('🔄 Fetching:', url);
      
      const res = await fetch(url);
      if (!res.ok) throw new Error('HTTP ' + res.status);
      
      const data = await res.json();
      console.log('📊 Received', data.length, 'achievers');
      
      // Update Top 3 Podium
      for (let i = 1; i <= 3; i++) {
        const student = data[i - 1];
        const elImg = document.getElementById(`top${i}-img`);
        const elName = document.getElementById(`top${i}-name`);
        const elGwa = document.getElementById(`top${i}-gwa`);
        const elCourse = document.getElementById(`top${i}-course`);
        const elBadge = document.getElementById(`top${i}-badge`);
        
        if (student) {
          console.log(`Rank ${i}:`, student.name, '| User ID:', student.user_id);
          
          setImageWithFallback(elImg, student.user_id, i);
          
          elName.textContent = student.name || '—';
          elGwa.textContent = student.gwa ? 'GWA: ' + student.gwa : '—';
          elCourse.textContent = student.course || '—';
          elBadge.innerHTML = getListerType(student.gwa).badge;
        } else {
          elImg.src = DEFAULT_IMAGE;
          elName.textContent = '—';
          elGwa.textContent = '—';
          elCourse.textContent = '—';
          elBadge.innerHTML = '';
        }
      }
      
      // Update Table (4-25)
      const tbody = document.getElementById('top25-list');
      tbody.innerHTML = '';
      
      if (data.length > 3) {
        const remaining = data.slice(3);
        console.log('📋 Adding', remaining.length, 'students to table');
        
        remaining.forEach((student, idx) => {
          const rank = idx + 4;
          const lister = getListerType(student.gwa);
          
          const tr = document.createElement('tr');
          tr.className = 'top25-table-row';
          tr.innerHTML = `
            <td class="top25-rank-cell">
              <span class="top25-rank-number">${rank}</span>
            </td>
            <td class="top25-photo-cell">
              <img id="table-img-${rank}" 
                   src="${DEFAULT_IMAGE}"
                   alt="${student.name}" 
                   class="top25-table-image">
            </td>
            <td class="top25-name-cell">${student.name}</td>
            <td class="top25-gwa-cell">
              <span class="top25-gwa-value">${student.gwa}</span>
            </td>
            <td class="top25-course-cell">${student.course}</td>
            <td class="top25-lister-cell">${lister.badge}</td>
          `;
          tbody.appendChild(tr);
          
          // Load BLOB image after row is added
          const tableImg = document.getElementById(`table-img-${rank}`);
          if (tableImg) {
            setImageWithFallback(tableImg, student.user_id, rank);
          }
        });
      } else {
        tbody.innerHTML = `
          <tr>
            <td colspan="6" class="top25-empty-state">
              <div class="top25-empty-content">
                <i class="bi bi-inbox"></i>
                <p>No additional achievers found</p>
              </div>
            </td>
          </tr>
        `;
      }
      
      console.log('✅ Top 25 loaded successfully');
      console.log('═══════════════════════════════════════════════════\n');
      
    } catch (error) {
      console.error('❌ Error loading Top 25:', error);
      
      document.getElementById('top25-list').innerHTML = `
        <tr>
          <td colspan="6" class="top25-empty-state">
            <div class="top25-empty-content">
              <i class="bi bi-exclamation-triangle"></i>
              <p>Error loading data. Please try again.</p>
            </div>
          </td>
        </tr>
      `;
    }
  }
  
  // ═══════════════════════════════════════════════════════════
  // Event Listeners
  // ═══════════════════════════════════════════════════════════
  
  document.getElementById('filterCampus').addEventListener('change', () => {
    loadDepartments();
    setTimeout(loadTop25, 300);
  });
  
  document.getElementById('filterDepartment').addEventListener('change', () => {
    loadCourses();
    setTimeout(loadTop25, 300);
  });
  
  document.getElementById('filterCourse').addEventListener('change', loadTop25);
  document.getElementById('filterSemester').addEventListener('change', loadTop25);
  document.getElementById('filterLister').addEventListener('change', loadTop25);
  
  // ═══════════════════════════════════════════════════════════
  // Initialize
  // ═══════════════════════════════════════════════════════════
  
  loadDepartments();
  loadTop25();
  
})();