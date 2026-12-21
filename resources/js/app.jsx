// SAI Turismo — Punto de entrada React del sistema. Importa Bootstrap y monta la portada o el portal según la URL servida por Laravel.
import React from 'react';
import { createRoot } from 'react-dom/client';
import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap/dist/js/bootstrap.bundle.min.js';
import HomePage from './pages/HomePage';
import TourismPortal from './pages/TourismPortal';

// Selección de pantalla según la ruta actual.
const portal = window.location.pathname === '/portal';
const root = document.getElementById('app');
// Monta React únicamente si la plantilla contiene el elemento app.
if(root) createRoot(root).render(
    <React.StrictMode>{portal ? <TourismPortal/> : <HomePage/>}</React.StrictMode>
);
