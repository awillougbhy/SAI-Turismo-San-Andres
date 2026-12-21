// SAI Turismo — Portada pública del proyecto: presenta las categorías de la isla, el buscador y los accesos al catálogo y recomendaciones.

import React, { useState } from 'react';
import '../../css/home.css';

// Datos de presentación de las seis categorías. Las imágenes son recursos locales del proyecto.
const categories = [
    {
        id: 1,
        title: 'Alojamientos',
        description: 'Hoteles, posadas y apartamentos turísticos.',
        image: '/images/alojamientos/hotel.webp',
    },
    {
        id: 2,
        title: 'Gastronomía',
        description: 'Restaurantes, platos típicos y sabores caribeños.',
        image: '/images/restaurantes/rondon.jpg',
    },
    {
        id: 3,
        title: 'Excursiones',
        description: 'Tours, paseos en lancha y aventuras en el mar.',
        image: '/images/excursiones/johnny-cay.webp',
    },
    {
        id: 4,
        title: 'Transporte',
        description: 'Alternativas para recorrer nuestra isla.',
        image: '/images/transporte/mulita.jpg',
    },
    {
        id: 5,
        title: 'Lugares turísticos',
        description: 'Playas, cayos y lugares inolvidables.',
        image: '/images/destinos/rocky-cay.jpg',
    },
    {
        id: 6,
        title: 'Cultura raizal',
        description: 'Historia, identidad y tradiciones de San Andrés.',
        image: '/images/cultura/casa-islena.jpg',
    },
];

// Componente de la portada; mantiene el estado de búsqueda y construye la interfaz responsive.
function HomePage() {

    // Separa lo que el usuario escribe del término ya aplicado.
    const [search, setSearch] = useState('');
    const [activeSearch, setActiveSearch] = useState('');

    // Filtra tarjetas de categoría por título y descripción sin distinguir mayúsculas.
    const filteredCategories = categories.filter((category) =>
        `${category.title} ${category.description}`
            .toLowerCase()
            .includes(activeSearch.toLowerCase())
    );

    // Envía una búsqueda no vacía al portal mediante un parámetro URL; si está vacía, desplaza a la sección de categorías.
    function handleSearch(event) {
        event.preventDefault();
        if (search.trim()) { window.location.assign('/portal?q=' + encodeURIComponent(search.trim())); return; }
        setActiveSearch(search.trim());

        document.getElementById('categorias')
            ?.scrollIntoView({ behavior: 'smooth' });
    }

    // Estructura visual: navegación, imagen panorámica, buscador, categorías, recomendaciones y pie de página.
    return (
        <div className="tourism-app">

            {/* MENÚ PRINCIPAL */}

            <nav className="navbar navbar-expand-lg navbar-dark tourism-navbar">
                <div className="container">

                    <a className="navbar-brand tourism-brand" href="/">
                        <span className="brand-icon">🌴</span>

                        <div>
                            <strong>Turismo San Andrés</strong>
                            <small>Descubre · Explora · Disfruta</small>
                        </div>
                    </a>

                    <button
                        className="navbar-toggler"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#mainNavbar"
                        aria-controls="mainNavbar"
                        aria-expanded="false"
                        aria-label="Abrir menú"
                    >
                        <span className="navbar-toggler-icon"></span>
                    </button>

                    <div
                        className="collapse navbar-collapse"
                        id="mainNavbar"
                    >
                        <ul className="navbar-nav ms-auto align-items-lg-center">
<li className="nav-item"><a className="nav-link fw-bold" href="/portal">Catálogo / Ingresar</a></li>

                            <li className="nav-item">
                                <a className="nav-link" href="/">
                                    Inicio
                                </a>
                            </li>

                            <li className="nav-item">
                                <a className="nav-link" href="#categorias">
                                    Explorar
                                </a>
                            </li>

                            <li className="nav-item">
                                <a className="nav-link" href="#recomendaciones">
                                    Recomendaciones
                                </a>
                            </li>

                            <li className="nav-item">
                                <a className="nav-link" href="#contacto">
                                    Contacto
                                </a>
                            </li>

                            <li className="nav-item ms-lg-3">
                                <select
                                    className="form-select language-selector"
                                    aria-label="Seleccionar idioma"
                                    defaultValue="es"
                                    disabled
                                >
                                    <option value="es">Español</option>
                                    <option value="en">English</option>
                                    <option value="icr">Kriol (San Andrés)</option>
                                </select>
                                <small className="text-white-50">
                                    Idiomas próximamente
                                </small>
                            </li>

                        </ul>
                    </div>

                </div>
            </nav>

            {/* IMAGEN PANORÁMICA */}

            <section className="tourism-banner">
                <img
                    src="/images/banner/san-andres.jpg"
                    alt="Vista panorámica de San Andrés Islas"
                    className="banner-image"
                />
            </section>

            {/* PRESENTACIÓN Y BUSCADOR */}

            <section className="search-section">

                <div className="container">

                    <h1>Descubre la magia de San Andrés</h1>

                    <p>
                        Encuentra experiencias únicas y organiza
                        tu próxima aventura en el Caribe colombiano.
                    </p>

                    <form
                        className="tourism-search"
                        onSubmit={handleSearch}
                    >
                        <span aria-hidden="true">🔍</span>

                        <input
                            type="search"
                            placeholder="¿Qué deseas descubrir?"
                            aria-label="Buscar categorías turísticas"
                            value={search}
                            onChange={(event) =>
                                setSearch(event.target.value)
                            }
                        />

                        <button type="submit">
                            Buscar
                        </button>

                    </form>

                </div>

            </section>

            {/* CATEGORÍAS TURÍSTICAS */}

            <section
                className="categories-section"
                id="categorias"
            >

                <div className="container">

                    <div className="section-heading">
                        <h2>Explora nuestras categorías</h2>

                        <p>
                            Descubre todo lo que nuestra isla
                            tiene para ofrecerte.
                        </p>
                    </div>

                    {activeSearch && (
                        <div className="mb-4">
                            Resultados para: {activeSearch}

                            <button
                                className="btn btn-outline-secondary btn-sm ms-3"
                                onClick={() => {
                                    setSearch('');
                                    setActiveSearch('');
                                }}
                            >
                                Ver todas
                            </button>
                        </div>
                    )}

                    <div className="row g-4">

                        {filteredCategories.map((category) => (

                            <div
                                className="col-12 col-sm-6 col-lg-4"
                                key={category.id}
                            >

                                <article className="tourism-card">

                                    <div className="card-image-container">
                                        <img
                                            src={category.image}
                                            alt={category.title}
                                            loading="lazy"
                                        />
                                    </div>

                                    <div className="tourism-card-content">

                                        <h3>{category.title}</h3>

                                        <p>{category.description}</p>

                                        <a className="explore-button text-decoration-none" href={'/portal?category=' + ['alojamientos','gastronomia','excursiones','transporte','destinos','cultura'][category.id - 1]}>Explorar →</a>

                                    </div>

                                </article>

                            </div>

                        ))}

                        {filteredCategories.length === 0 && (
                            <div className="col-12 text-center py-4">
                                No encontramos categorías
                                relacionadas con tu búsqueda.
                            </div>
                        )}

                    </div>

                </div>

            </section>

            {/* RECOMENDACIONES INTELIGENTES */}

            <section
                className="recommendation-section"
                id="recomendaciones"
            >

                <div className="container">

                    <div className="recommendation-box">

                        <div className="recommendation-icon">
                            ✨
                        </div>

                        <div className="recommendation-content">

                            <span className="feature-label">
                                INTELIGENCIA ARTIFICIAL
                            </span>

                            <h2>Tu viaje a tu medida</h2>

                            <p>
                                Descubre experiencias según tus intereses,
                                preferencias y presupuesto.
                            </p>

                            <a className="recommendation-button text-decoration-none d-inline-block" href="/portal?tab=recommend">Obtener recomendaciones</a>

                        </div>

                    </div>

                </div>

            </section>

            {/* PIE DE PÁGINA */}

            <footer className="tourism-footer" id="contacto">

                <div className="container">

                    <div className="row g-4">

                        <div className="col-md-5">

                            <h4>🌴 Turismo San Andrés</h4>

                            <p>
                                Plataforma inteligente multilingüe
                                para descubrir, explorar y disfrutar
                                nuestro paraíso caribeño.
                            </p>

                        </div>

                        <div className="col-md-4">

                            <h5>Explora</h5>

                            <a href="#categorias">Servicios turísticos</a>
                            <a href="#recomendaciones">Recomendaciones</a>

                        </div>

                        <div className="col-md-3">

                            <h5>Idiomas previstos</h5>

                            <p>Español</p>
                            <p>English</p>
                            <p>Creole</p>

                        </div>

                    </div>

                    <hr />

                    <div className="text-center">
                        <small>
                            © 2026 Turismo San Andrés.
                            Proyecto de investigación.
                        </small>
                    </div>

                </div>

            </footer>

        </div>
    );
}

export default HomePage;
