// LUMINA – Admin Generate Rankings (AJAX aware)
(function() {
  const form = document.getElementById('generateForm');
  const btn = document.getElementById('btnGenerate');

  if (!form) return;

  form.addEventListener('submit', async e => {
    e.preventDefault();
    const semesterId = document.getElementById('semesterSelect').value;
    if (!semesterId) {
      Swal.fire('Warning', 'Please select a semester.', 'warning');
      return;
    }
    btn.disabled = true;
    btn.innerHTML = `<span class="spinner-border spinner-border-sm"></span> Generating...`;

    try {
      const res = await fetch('../api/generate_rankings.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ semester_id: semesterId })
      });
      const data = await res.json();
      if (data.success) {
        console.log('Rankings generated successfully:', data);
        Swal.fire({
          icon: 'success',
          title: 'Success',
          text: data.message,
          timer: 2000,
          showConfirmButton: false
        });
      } else {
        Swal.fire('Error', data.message, 'error');
      }
    } catch (err) {
      Swal.fire('Error', err.message, 'error');
    }
    btn.disabled = false;
    btn.innerHTML = `<i class="bi bi-arrow-repeat"></i> Generate Rankings`;
  });
})();