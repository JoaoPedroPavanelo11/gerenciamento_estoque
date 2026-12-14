import { ArcElement, Chart, PieController, Tooltip } from 'chart.js';

Chart.register(PieController, ArcElement, Tooltip);

const canvas = document.getElementById('grafico-situacao');

if (canvas) {
    const fatias = JSON.parse(canvas.dataset.fatias);
    const total = fatias.reduce((soma, fatia) => soma + fatia.quantidade, 0);

    new Chart(canvas, {
        type: 'pie',
        data: {
            labels: fatias.map((fatia) => fatia.nome),
            datasets: [{
                data: fatias.map((fatia) => fatia.quantidade),
                backgroundColor: fatias.map((fatia) => fatia.cor),
                borderWidth: 0,
                spacing: 2,
                hoverOffset: 12,
            }],
        },
        options: {
            layout: { padding: 12 },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: (contexto) => {
                            const quantidade = contexto.parsed;
                            const porcentagem = Math.round((quantidade / total) * 100);

                            return ` ${quantidade} ${quantidade === 1 ? 'produto' : 'produtos'} (${porcentagem}%)`;
                        },
                    },
                },
            },
            onHover: (evento, fatiasSobOMouse) => {
                canvas.style.cursor = fatiasSobOMouse.length ? 'pointer' : 'default';
            },
            onClick: (evento, fatiasClicadas) => {
                if (fatiasClicadas.length) {
                    window.location.href = fatias[fatiasClicadas[0].index].url;
                }
            },
        },
    });
}
