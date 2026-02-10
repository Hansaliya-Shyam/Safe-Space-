// Sidebar Toggle Functionality
document.addEventListener('DOMContentLoaded', () => {
    const hamburger = document.getElementById('sidebarToggleNav');
    const closeBtn = document.getElementById('sidebarToggle');
    const sidebar = document.querySelector('.sidebar');
    const dashboard = document.querySelector('.dashboard');
    
    const toggleSidebar = () => {
        if (sidebar) {
            sidebar.classList.toggle('active');
        }
        if (dashboard) {
            dashboard.classList.toggle('sidebar-closed');
        }
        if (hamburger) {
            hamburger.classList.toggle('active');
        }
    };

    // Hamburger button in navbar
    if (hamburger) {
        hamburger.addEventListener('click', toggleSidebar);
    }

    // Close button in sidebar
    if (closeBtn) {
        closeBtn.addEventListener('click', toggleSidebar);
    }

    // Close sidebar when clicking on a link (mobile)
    const sidebarLinks = document.querySelectorAll('.sidebar-menu a');
    sidebarLinks.forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 768) {
                toggleSidebar();
            }
        });
    });
});

const data = window.__DASHBOARD_DATA__ || {};

const buildChart = (id, config) => {
    const ctx = document.getElementById(id);
    if (!ctx) return;
    new Chart(ctx, config);
};

const toLabelsValues = (obj) => ({
    labels: Object.keys(obj),
    values: Object.values(obj),
});

const palette = ['#38bdf8', '#a855f7', '#22c55e', '#f97316', '#e11d48', '#14b8a6'];

const daily = toLabelsValues(data.assessmentsPerDay || {});
const weekly = toLabelsValues(data.assessmentsPerWeek || {});
const monthly = toLabelsValues(data.assessmentsPerMonth || {});
const avgScore = toLabelsValues(data.monthlyAvgScore || {});
const semester = toLabelsValues(data.semesterTrend || {});
const exam = toLabelsValues(data.examTrend || {});
const season = toLabelsValues(data.seasonTrend || {});
const forms = toLabelsValues(data.formDistribution || {});

buildChart('chartDay', {
    type: 'line',
    data: {
        labels: daily.labels,
        datasets: [{
            label: 'Assessments',
            data: daily.values,
            borderColor: '#38bdf8',
            backgroundColor: 'rgba(56, 189, 248, 0.2)',
            tension: 0.3,
            fill: true,
        }],
    },
    options: { responsive: true, plugins: { legend: { display: false } } },
});

buildChart('chartWeek', {
    type: 'bar',
    data: {
        labels: weekly.labels,
        datasets: [{
            label: 'Weekly',
            data: weekly.values,
            backgroundColor: '#a855f7',
            borderRadius: 8,
        }],
    },
    options: { responsive: true, plugins: { legend: { display: false } } },
});

buildChart('chartMonth', {
    type: 'bar',
    data: {
        labels: monthly.labels,
        datasets: [{
            label: 'Monthly',
            data: monthly.values,
            backgroundColor: '#22c55e',
            borderRadius: 8,
        }],
    },
    options: { responsive: true, plugins: { legend: { display: false } } },
});

buildChart('chartAvgScore', {
    type: 'line',
    data: {
        labels: avgScore.labels,
        datasets: [{
            label: 'Average Score',
            data: avgScore.values,
            borderColor: '#f97316',
            backgroundColor: 'rgba(249, 115, 22, 0.2)',
            tension: 0.3,
            fill: true,
        }],
    },
    options: { responsive: true },
});

buildChart('chartSemester', {
    type: 'bar',
    data: {
        labels: semester.labels,
        datasets: [{
            label: 'Average Score',
            data: semester.values,
            backgroundColor: ['#38bdf8', '#a855f7'],
            borderRadius: 8,
        }],
    },
    options: { responsive: true, plugins: { legend: { display: false } } },
});

buildChart('chartExam', {
    type: 'doughnut',
    data: {
        labels: exam.labels,
        datasets: [{
            data: exam.values,
            backgroundColor: ['#ef4444', '#22c55e'],
        }],
    },
    options: { responsive: true },
});

buildChart('chartSeason', {
    type: 'radar',
    data: {
        labels: season.labels,
        datasets: [{
            label: 'Avg Score',
            data: season.values,
            backgroundColor: 'rgba(56, 189, 248, 0.2)',
            borderColor: '#38bdf8',
        }],
    },
    options: { responsive: true },
});

buildChart('chartForm', {
    type: 'polarArea',
    data: {
        labels: forms.labels,
        datasets: [{
            data: forms.values,
            backgroundColor: palette,
        }],
    },
    options: { responsive: true },
});
