// Dashboard charts (Chart.js 4). Data is printed by admin/index.php as JSON.
(() => {
  'use strict';
  const source = document.getElementById('dashboard-data');
  if (!source || typeof Chart === 'undefined') return;
  const data = JSON.parse(source.textContent);

  Chart.defaults.font.family = 'Nunito, -apple-system, "Segoe UI", Roboto, sans-serif';
  Chart.defaults.color = '#858796';

  const bar = document.getElementById('chartVaccines');
  if (bar) {
    new Chart(bar, {
      type: 'bar',
      data: {
        labels: data.vaccines.labels,
        datasets: [{
          label: 'Utilisateurs',
          data: data.vaccines.values,
          backgroundColor: '#4e73df',
          hoverBackgroundColor: '#2e59d9',
          borderRadius: 4,
          maxBarThickness: 32
        }]
      },
      options: {
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display: false } },
          y: { beginAtZero: true, ticks: { precision: 0 } }
        }
      }
    });
  }

  const pie = document.getElementById('chartReminders');
  if (pie) {
    new Chart(pie, {
      type: 'doughnut',
      data: {
        labels: data.reminders.labels,
        datasets: [{
          data: data.reminders.values,
          backgroundColor: data.reminders.colors,
          borderWidth: 2
        }]
      },
      options: {
        maintainAspectRatio: false,
        cutout: '65%',
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } }
      }
    });
  }
})();
