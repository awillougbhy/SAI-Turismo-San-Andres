// SAI Turismo — Funciones comunes para elegir idioma, traducir textos de interfaz y localizar campos almacenados en la base de datos.
import icr, { categoryNames as icrCategories } from './icr';

// Idiomas disponibles. 'icr' = Kriol sanandresano (ISO 639-3).
export const LANGUAGES = [
    { code: 'es', label: 'Español' },
    { code: 'en', label: 'English' },
    { code: 'icr', label: 'Kriol (San Andrés)' },
];

// 'cr' era el código anterior (y en ISO corresponde al cree); se migra a 'icr'.
export function normalizeLang(lang) {
    if (lang === 'cr') return 'icr';
    return LANGUAGES.some(l => l.code === lang) ? lang : 'es';
}

// Devuelve t(es, en): el texto en el idioma activo. Kriol sin traducir → español.
export function makeT(lang) {
    const code = normalizeLang(lang);
    return (es, en) => {
        if (code === 'en') return en ?? es;
        if (code === 'icr') return icr[es] ?? es;
        return es;
    };
}

// Campo de un registro en el idioma activo: localized(s, 'title', lang) usa title_en / title_icr con respaldo a title.
export function localized(row, field, lang) {
    if (!row) return '';
    const code = normalizeLang(lang);
    if (code === 'es') return row[field];
    return row[field + '_' + code] || row[field];
}

// Nombre de categoría: columna de BD si existe, si no el diccionario Kriol.
export function categoryName(c, lang) {
    const code = normalizeLang(lang);
    const base = c.name ?? c.category;
    if (code === 'en') return c.name_en || c.category_en || base;
    if (code === 'icr') return c.name_icr || c.category_icr || icrCategories[c.slug] || base;
    return base;
}
