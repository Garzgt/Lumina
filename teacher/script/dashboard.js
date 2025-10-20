// Chart.js for Students per Subject
document.addEventListener('DOMContentLoaded', function() {
  if (window.subjectChartData && document.getElementById('subjectChart')) {
    const ctx = document.getElementById('subjectChart').getContext('2d');
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: window.subjectChartData.labels,
        datasets: [{
          label: 'Students',
          data: window.subjectChartData.data,
          backgroundColor: 'rgba(165,0,0,0.8)'
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { display: false },
          title: { display: false }
        },
        scales: {
          x: { ticks: { color: '#A50000', font: { weight: 'bold' } } },
          y: { beginAtZero: true, ticks: { color: '#888' } }
        }
      }
    });
  }
});