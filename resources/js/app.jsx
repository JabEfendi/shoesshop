import '../css/app.css';
import { createRoot } from 'react-dom/client';
import App from './static/App';
import { initPreloader } from './lib/preloader';

createRoot(document.getElementById('app')).render(<App />);
initPreloader();
