// Entry Vite khusus halaman yang memakai grafik (dashboard admin, S5-2).
// Hanya komponen Chart.js yang dipakai (grafik batang) supaya bundel tetap kecil.
import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

window.Chart = Chart;
