'use strict';

(function () {
  // 1. Inisialisasi 3 grafik Chart.js di Dashboard Admin (FR-20).
  const chartDataEl = document.getElementById('adminChartsData');
  if (chartDataEl && typeof window.Chart !== 'undefined') {
    try {
      const payload = JSON.parse(chartDataEl.textContent || '{}');
      const inkNila = '#1C2536';
      const inkSecondary = '#5C6470';
      const sogan = '#9A492B';
      const soganSoft = '#B85D3B';
      const gridColor = '#E4E0D8';
      const palette = ['#1C2536', '#9A492B', '#3A5A78', '#B85D3B', '#5C6470', '#7D6B5D'];

      window.Chart.defaults.font.family = "'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif";
      window.Chart.defaults.color = inkSecondary;

      const usersCanvas = document.getElementById('chartUsersMonth');
      const usersData = payload.usersByMonth || { labels: [], values: [] };
      if (usersCanvas && usersData.labels && usersData.labels.length) {
        new window.Chart(usersCanvas, {
          type: 'bar',
          data: {
            labels: usersData.labels,
            datasets: [
              {
                label: 'Akun terdaftar',
                data: usersData.values,
                backgroundColor: inkNila,
                hoverBackgroundColor: sogan,
                borderRadius: 4,
                maxBarThickness: 42,
              },
            ],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { display: false },
            },
            scales: {
              x: {
                grid: { display: false },
                ticks: { color: inkNila },
              },
              y: {
                beginAtZero: true,
                ticks: { precision: 0, stepSize: 1, color: inkSecondary },
                grid: { color: gridColor },
              },
            },
          },
        });
      }

      const categoryCanvas = document.getElementById('chartArticlesCategory');
      const categoryData = payload.articlesByCategory || { labels: [], values: [] };
      if (categoryCanvas && categoryData.labels && categoryData.labels.length) {
        new window.Chart(categoryCanvas, {
          type: 'doughnut',
          data: {
            labels: categoryData.labels,
            datasets: [
              {
                label: 'Jumlah artikel',
                data: categoryData.values,
                backgroundColor: categoryData.labels.map((_, idx) => palette[idx % palette.length]),
                borderColor: '#FFFFFF',
                borderWidth: 2,
              },
            ],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '58%',
            plugins: {
              legend: {
                position: 'bottom',
                labels: {
                  boxWidth: 12,
                  padding: 14,
                  color: inkNila,
                },
              },
            },
          },
        });
      }

      const regionCanvas = document.getElementById('chartArticlesRegion');
      const regionData = payload.articlesByRegion || { labels: [], values: [] };
      if (regionCanvas && regionData.labels && regionData.labels.length) {
        new window.Chart(regionCanvas, {
          type: 'bar',
          data: {
            labels: regionData.labels,
            datasets: [
              {
                label: 'Jumlah resep',
                data: regionData.values,
                backgroundColor: sogan,
                hoverBackgroundColor: soganSoft,
                borderRadius: 4,
                maxBarThickness: 28,
              },
            ],
          },
          options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { display: false },
            },
            scales: {
              x: {
                beginAtZero: true,
                ticks: { precision: 0, stepSize: 1, color: inkSecondary },
                grid: { color: gridColor },
              },
              y: {
                grid: { display: false },
                ticks: { color: inkNila },
              },
            },
          },
        });
      }
    } catch (err) {
      // Biarkan halaman tetap berjalan normal bila data grafik tidak dapat diurai.
    }
  }

  // 2. Inisialisasi tabel interaktif DataTables berbahasa Indonesia (FR-25).
  if (typeof window.DataTable !== 'undefined') {
    document.querySelectorAll('table.js-admin-datatable').forEach((tableEl) => {
      const orderCol = parseInt(tableEl.getAttribute('data-order-col') || '0', 10);
      const orderDir = tableEl.getAttribute('data-order-dir') === 'asc' ? 'asc' : 'desc';

      new window.DataTable(tableEl, {
        pageLength: 10,
        lengthMenu: [5, 10, 25, 50],
        order: [[orderCol, orderDir]],
        language: {
          search: 'Cari:',
          searchPlaceholder: 'Ketik kata kunci...',
          lengthMenu: 'Tampilkan _MENU_ data',
          info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
          infoEmpty: 'Menampilkan 0 data',
          infoFiltered: '(disaring dari _MAX_ total data)',
          zeroRecords: 'Tidak ada data yang cocok dengan pencarian.',
          emptyTable: 'Belum ada data di tabel ini.',
          paginate: {
            first: 'Awal',
            previous: 'Sebelumnya',
            next: 'Berikutnya',
            last: 'Akhir',
          },
        },
      });
    });
  }
})();
