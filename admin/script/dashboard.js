// Draw charts whenever dashboard.php is loaded via AJAX
document.addEventListener('content-loaded', e => {
  if (!e.detail || !e.detail.includes('dashboard.php')) return;

  const deptEl   = document.getElementById('deptChart');
  const statusEl = document.getElementById('statusChart');
  if (!deptEl || !statusEl) return;

  const data = window.dashboardData || {};
  console.log('dashboardData →', data);

  // ----- Departmental Achievers -----
  new Chart(deptEl, {
    type: 'bar',
    data: {
      labels: data.deptLabels || [],
      datasets: [{
        label: 'Total Achievers',
        data: data.deptValues || [],
        backgroundColor: '#A50000'
      }]
    },
    options: {
      maintainAspectRatio: false,
      responsive: true,
      plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true } }
    }
  });

  // ----- Submission Status -----
  new Chart(statusEl, {
    type: 'doughnut',
    data: {
      labels: ['Approved','Pending','Rejected'],
      datasets: [{
        data: data.statusCounts || [0,0,0],
        backgroundColor: ['#009B77','#E3B505','#A50000']
      }]
    },
    options: {
      maintainAspectRatio: false,
      responsive: true,
      plugins: { legend: { position: 'bottom' } }
    }
  });
});