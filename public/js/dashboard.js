// Tableau de bord : courbe du CA avec Chart.js (fichier local, hors ligne).
// Les données sont générées côté serveur et déjà échappées en JSON.
document.addEventListener('DOMContentLoaded', function () {
    var source = document.getElementById('dashboard-chart-data');
    var canvas = document.getElementById('ca-chart');
    if (!source || !canvas || typeof Chart === 'undefined') {
        return;
    }

    var data;
    try {
        data = JSON.parse(source.textContent);
    } catch (error) {
        return;
    }

    new Chart(canvas, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [{
                label: "Chiffre d'affaires (Ar)",
                data: data.values,
                borderColor: '#0d3b66',
                backgroundColor: 'rgba(13, 59, 102, 0.12)',
                pointBackgroundColor: '#f4d35e',
                pointRadius: 3,
                borderWidth: 2,
                tension: 0.25,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            scales: {
                y: { beginAtZero: true, title: { display: true, text: 'Ar' } },
                x: { title: { display: true, text: data.group === 'month' ? 'Mois' : 'Jour' } }
            },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: function (ctx) { return ctx.parsed.y + ' Ar'; } } }
            }
        }
    });
});
