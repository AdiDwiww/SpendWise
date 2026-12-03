import Chart from 'chart.js/auto';

function formatRupiah(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value || 0);
}

export function initSpendwiseCharts() {
    document.querySelectorAll('[data-sw-bar-chart]').forEach((canvas) => {
        if (canvas.dataset.chartInit === '1') {
            return;
        }
        canvas.dataset.chartInit = '1';

        const labels = JSON.parse(canvas.dataset.labels || '[]');
        const values = JSON.parse(canvas.dataset.values || '[]');
        const maxVal = Math.max(...values, 0);

        const backgroundColors = values.map((v) =>
            v === maxVal && maxVal > 0 ? '#111214' : '#26282C'
        );

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    {
                        label: 'Pengeluaran',
                        data: values,
                        backgroundColor: backgroundColors,
                        hoverBackgroundColor: '#D4F542',
                        borderRadius: { topLeft: 10, topRight: 10, bottomLeft: 4, bottomRight: 4 },
                        borderSkipped: false,
                        maxBarThickness: 36,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#111214',
                        titleColor: '#D4F542',
                        bodyColor: '#FFFFFF',
                        padding: 12,
                        cornerRadius: 12,
                        displayColors: false,
                        callbacks: {
                            label: (ctx) => formatRupiah(ctx.parsed.y),
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: {
                            color: '#6B7280',
                            font: { size: 11, weight: '600' },
                        },
                    },
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: {
                            color: 'rgba(17, 18, 20, 0.06)',
                            drawTicks: false,
                        },
                        ticks: {
                            color: '#9CA3AF',
                            font: { size: 11 },
                            callback: (val) => {
                                if (val >= 1000000) return `Rp ${(val / 1000000).toFixed(1)}Jt`;
                                if (val >= 1000) return `Rp ${(val / 1000).toFixed(0)}Rb`;
                                return `Rp ${val}`;
                            },
                        },
                    },
                },
            },
        });
    });

    document.querySelectorAll('[data-sw-doughnut-chart]').forEach((canvas) => {
        if (canvas.dataset.chartInit === '1') {
            return;
        }
        canvas.dataset.chartInit = '1';

        const labels = JSON.parse(canvas.dataset.labels || '[]');
        const values = JSON.parse(canvas.dataset.values || '[]');
        const colors = JSON.parse(canvas.dataset.colors || '[]');

        new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels,
                datasets: [
                    {
                        data: values,
                        backgroundColor: colors.length ? colors : ['#111214', '#D4F542', '#F59E0B', '#FB923C', '#6B7280'],
                        borderWidth: 2,
                        borderColor: '#FFFFFF',
                        hoverOffset: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 10,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 14,
                            color: '#111214',
                            font: { size: 12, weight: '600' },
                        },
                    },
                    tooltip: {
                        backgroundColor: '#111214',
                        titleColor: '#D4F542',
                        bodyColor: '#FFFFFF',
                        padding: 12,
                        cornerRadius: 12,
                        callbacks: {
                            label: (ctx) => `${ctx.label}: ${formatRupiah(ctx.parsed)}`,
                        },
                    },
                },
            },
        });
    });
}
