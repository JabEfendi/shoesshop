/**
 * resources/js/app.jsx
 * Titik masuk frontend: pasang CSS global, render <App> ke #app, lalu mulai preloader kunjungan pertama.
 */
import '../css/app.css';
import { createRoot } from 'react-dom/client';
import App from './static/App';
import { initPreloader } from './lib/preloader';

// Mount aplikasi React ke container #app dan jalankan preloader (progress bar awal).
createRoot(document.getElementById('app')).render(<App />);
initPreloader();
