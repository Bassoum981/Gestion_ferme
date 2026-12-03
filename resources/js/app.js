/**
 * Point d'entrée JS. Alpine est fourni par Livewire 3 : on s'enregistre sur `alpine:init`
 * (déclenché au démarrage de Livewire, après le chargement de ce module).
 */

const THEMES = ['light', 'dark', 'system'];

/**
 * Couleurs des graphiques lues depuis les tokens Tailwind (jamais de couleur en dur) :
 * un élément invisible porte la classe, on lit sa couleur calculée. Les variantes `dark:`
 * suivent donc le thème courant.
 */
const CHART_TOKENS = {
    forest: 'text-forest-700 dark:text-forest-300',
    gold: 'text-gold-500 dark:text-gold-400',
    gray: 'text-gray-400 dark:text-gray-500',
    accent: 'text-accent-500 dark:text-accent-400',
    label: 'text-gray-500 dark:text-gray-400',
    grid: 'text-gray-200 dark:text-gray-800',
};

const tokenColor = (token) => {
    const probe = document.createElement('span');
    probe.className = CHART_TOKENS[token] ?? CHART_TOKENS.gray;
    probe.style.display = 'none';
    document.body.appendChild(probe);
    const color = getComputedStyle(probe).color;
    probe.remove();

    return color;
};

/**
 * ApexCharts (≈ 900 Ko) n'est chargé que sur les pages qui affichent un graphique :
 * les écrans de saisie terrain, consultés au téléphone, restent légers.
 */
let apexChartsModule = null;
const loadApexCharts = async () => {
    apexChartsModule ??= import('apexcharts').then((module) => module.default);

    return apexChartsModule;
};

/** Formats d'axe (les fonctions ne passent pas en JSON depuis Blade). */
const CHART_FORMATS = {
    percent: (value) => (value === null || value === undefined ? '—' : `${Number(value).toLocaleString('fr-FR')} %`),
    fcfa: (value) => `${Math.round(Number(value)).toLocaleString('fr-FR')} FCFA`,
    kg: (value) => `${Number(value).toLocaleString('fr-FR')} kg`,
};

/** Thème courant (mis en cache par le script inline du <head>). */
const currentTheme = () => localStorage.getItem('theme') ?? 'system';

document.addEventListener('alpine:init', () => {
    /**
     * Sélecteur clair / sombre / système.
     * Applique le thème immédiatement côté client, puis le persiste en base via
     * l'action Livewire `setTheme` du composant parent (si présent).
     */
    window.Alpine.data('themeSwitcher', () => ({
        theme: currentTheme(),

        set(value) {
            if (!THEMES.includes(value) || value === this.theme) {
                return;
            }

            this.theme = value;
            localStorage.setItem('theme', value);
            window.applyTheme(value);
            this.$wire?.setTheme(value);
        },
    }));

    /**
     * Graphique ApexCharts. `config` : { type, series, categories, colors (tokens), format }.
     * Recréé au changement de thème ; détruit quand Livewire retire l'élément.
     */
    window.Alpine.data('apexChart', (config) => ({
        chart: null,
        observer: null,
        destroyed: false,

        init() {
            this.render();
            this.observer = new MutationObserver(() => this.render());
            this.observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        },

        destroy() {
            this.destroyed = true;
            this.observer?.disconnect();
            this.chart?.destroy();
        },

        async render() {
            const ApexCharts = await loadApexCharts();
            // Élément retiré pendant le chargement (navigation wire:navigate) : ne rien dessiner.
            if (this.destroyed) {
                return;
            }
            this.chart?.destroy();
            const format = CHART_FORMATS[config.format] ?? ((value) => value);
            const label = tokenColor('label');

            this.chart = new ApexCharts(this.$refs.canvas, {
                chart: { type: config.type ?? 'line', height: config.height ?? 260, toolbar: { show: false }, zoom: { enabled: false }, fontFamily: 'inherit', background: 'transparent' },
                series: config.series,
                colors: (config.colors ?? ['forest', 'gold', 'gray']).map(tokenColor),
                xaxis: { categories: config.categories, labels: { style: { colors: label } }, axisBorder: { show: false }, axisTicks: { show: false } },
                yaxis: { labels: { formatter: format, style: { colors: label } }, min: config.min },
                grid: { borderColor: tokenColor('grid'), strokeDashArray: 3 },
                stroke: { width: config.type === 'bar' ? 0 : 2, curve: 'smooth' },
                plotOptions: { bar: { columnWidth: '55%', borderRadius: 3 } },
                dataLabels: { enabled: false },
                legend: { labels: { colors: label }, position: 'top', horizontalAlign: 'left' },
                markers: { size: config.type === 'bar' ? 0 : 3 },
                tooltip: { theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light', y: { formatter: format } },
                noData: { text: 'Aucune donnée', style: { color: label } },
            });
            this.chart.render();
        },
    }));
});

// En mode « système », suivre en direct un changement de réglage de l'appareil.
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    if (currentTheme() === 'system') {
        window.applyTheme('system');
    }
});

// wire:navigate remplace le <body> sans recharger la page : on réapplique par sécurité.
document.addEventListener('livewire:navigated', () => window.applyTheme(currentTheme()));
