// Stats charts with Chart.js.
// The data is in the #chart-data <script type="application/json"> block printed by stats.php.

$(function () {
    var data = JSON.parse(document.getElementById("chart-data").textContent);
    var css = getComputedStyle(document.documentElement);
    var dark = document.documentElement.getAttribute("data-theme") === "dark";

    function v(name) {
        return css.getPropertyValue(name).trim();
    }
    function cap(text) {
        return text.charAt(0).toUpperCase() + text.slice(1);
    }

    var text = v("--text");
    var muted = v("--muted");
    var grid = v("--border");
    var surface = v("--surface");

    Chart.defaults.font.family = v("--font");
    Chart.defaults.font.size = 12.5;
    Chart.defaults.color = muted;
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.boxWidth = 8;
    Chart.defaults.plugins.legend.labels.color = text;
    Chart.defaults.plugins.tooltip.backgroundColor = text;
    Chart.defaults.plugins.tooltip.titleColor = surface;
    Chart.defaults.plugins.tooltip.bodyColor = surface;
    Chart.defaults.plugins.tooltip.padding = 10;
    Chart.defaults.plugins.tooltip.cornerRadius = 8;
    Chart.defaults.maintainAspectRatio = false;

    var statusColors = {
        "pending": v("--pending"),
        "in progress": v("--in-progress"),
        "completed": v("--completed"),
        "cancelled": v("--cancelled")
    };
    // priority goes from low to urgent so one pink ramp makes more sense than 4 random colours
    // (darker = more urgent in light mode, lighter = more urgent in dark mode)
    var priorityColors = dark
        ? { low: "#7a2548", medium: "#a61e4d", high: "#e64980", urgent: "#faa2c1" }
        : { low: "#f9c6d8", medium: "#f06595", high: "#d6336c", urgent: "#862e4c" };

    var valueAxis = {
        beginAtZero: true,
        ticks: { precision: 0 },
        grid: { color: grid },
        border: { display: false }
    };
    var categoryAxis = { grid: { display: false }, border: { color: grid } };

    new Chart(document.getElementById("chart-status"), {
        type: "doughnut",
        data: {
            labels: data.status.map(function (r) { return cap(r.label); }),
            datasets: [{
                data: data.status.map(function (r) { return r.total; }),
                backgroundColor: data.status.map(function (r) { return statusColors[r.label] || muted; }),
                borderColor: surface,
                borderWidth: 2,
                hoverOffset: 6
            }]
        },
        options: {
            cutout: "68%",
            plugins: { legend: { position: "bottom" } }
        }
    });

    new Chart(document.getElementById("chart-priority"), {
        type: "bar",
        data: {
            labels: data.priority.map(function (r) { return cap(r.label); }),
            datasets: [{
                label: "Tasks",
                data: data.priority.map(function (r) { return r.total; }),
                backgroundColor: data.priority.map(function (r) { return priorityColors[r.label] || muted; }),
                borderRadius: 4,
                borderSkipped: "start",
                maxBarThickness: 46
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: { x: categoryAxis, y: valueAxis }
        }
    });

    new Chart(document.getElementById("chart-monthly"), {
        type: "line",
        data: {
            labels: data.monthly.map(function (r) { return r.label; }),
            datasets: [
                {
                    label: "Created",
                    data: data.monthly.map(function (r) { return r.created; }),
                    borderColor: v("--pending"),
                    backgroundColor: v("--pending"),
                    borderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBorderColor: surface,
                    pointBorderWidth: 2,
                    tension: 0.3
                },
                {
                    label: "Completed",
                    data: data.monthly.map(function (r) { return r.completed; }),
                    borderColor: v("--completed"),
                    backgroundColor: v("--completed"),
                    borderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBorderColor: surface,
                    pointBorderWidth: 2,
                    pointStyle: "rectRot",
                    borderDash: [6, 4],
                    tension: 0.3
                }
            ]
        },
        options: {
            interaction: { mode: "index", intersect: false },
            plugins: { legend: { position: "top", align: "end" } },
            scales: { x: categoryAxis, y: valueAxis }
        }
    });

    new Chart(document.getElementById("chart-category"), {
        type: "bar",
        data: {
            labels: data.category.map(function (r) { return r.label; }),
            datasets: [{
                label: "Tasks",
                data: data.category.map(function (r) { return r.total; }),
                backgroundColor: data.category.map(function (r) { return r.color; }),
                borderRadius: 4,
                borderSkipped: "start",
                maxBarThickness: 26
            }]
        },
        options: {
            indexAxis: "y",
            plugins: { legend: { display: false } },
            scales: { y: categoryAxis, x: valueAxis }
        }
    });

    var tagCanvas = document.getElementById("chart-tags");
    if (tagCanvas) {
        new Chart(tagCanvas, {
            type: "bar",
            data: {
                labels: data.tags.map(function (r) { return "#" + r.label; }),
                datasets: [{
                    label: "Tasks",
                    data: data.tags.map(function (r) { return r.total; }),
                    backgroundColor: v("--pending"),
                    borderRadius: 4,
                    borderSkipped: "start",
                    maxBarThickness: 22
                }]
            },
            options: {
                indexAxis: "y",
                plugins: { legend: { display: false } },
                scales: { y: categoryAxis, x: valueAxis }
            }
        });
    }
});
