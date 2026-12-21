// SAI Turismo — Catálogo por categorías: presenta búsquedas y filtros solo cuando el visitante selecciona una sección o realiza una consulta.
import React from 'react';
import ExternalResults from './ExternalResults';
import {makeT,categoryName} from '../translations/i18n';
import '../../css/catalogue-refresh.css';

// Filtros vacíos reutilizables para regresar a todas las categorías.
const empty={q:'',category:'',location:'',min:'',max:'',capacity:''};
// Descripciones breves en español e inglés de las categorías turísticas.
const summaries={
 alojamientos:['Hoteles, posadas y apartamentos','Hotels, guesthouses and apartments'],
 gastronomia:['Restaurantes y sabores de la isla','Restaurants and island flavours'],
 excursiones:['Planes, tours y experiencias','Tours and experiences'],
 transporte:['Muévete por la isla','Get around the island'],
 destinos:['Playas y lugares para descubrir','Beaches and places to discover'],
 cultura:['Historia y tradición isleña','Island history and traditions']
};
// Recibe desde el componente padre resultados, filtros y callbacks de navegación.
export default function CategoryCatalogue({categories,filters,applied,catalog,language,busy,onChange,onSearch,onPage,renderCards}){
 const t=makeT(language);
 const name=c=>categoryName(c,language);
 // Distingue la portada de categorías de la vista de resultados aplicada.
 const active=Boolean(applied.category||applied.q);
 const selected=categories.find(c=>c.slug===applied.category);
 // Cambia de categoría restableciendo los otros filtros; los cambios del formulario no se aplican hasta el envío.
 const choose=c=>onSearch({...empty,category:c.slug});
 const change=(key,value)=>onChange({...filters,[key]:value});
 const submit=e=>{e.preventDefault();onSearch(filters)};
 const filter=(key,label,type='text',extra={})=><label className="portal-field">{label}<input className="form-control" type={type} value={filters[key]} onChange={e=>change(key,e.target.value)} {...extra}/></label>;
 // Renderiza las categorías inicialmente y, después de buscar, las fichas propias y los resultados externos por separado.
 return <div className="tc-catalogue">
  {!active?<><header className="tc-intro"><h1>{t('¿Qué quieres descubrir en San Andrés?','What would you like to discover in San Andrés?')}</h1><p>{t('Elige una categoría para explorar servicios y experiencias de la isla.','Choose a category to explore island services and experiences.')}</p>
   <form onSubmit={submit} className="tc-search"><input className="form-control" aria-label={t('Buscar por nombre','Search by name')} value={filters.q} onChange={e=>change('q',e.target.value)} placeholder={t('Buscar un hotel, restaurante, tour…','Find a hotel, restaurant, tour…')} maxLength={100}/><button className="btn portal-primary" disabled={busy||!filters.q.trim()}>{t('Buscar','Search')}</button></form>
  </header>
  <div className="tc-category-grid">{categories.map(c=><button key={c.slug} type="button" className="tc-category" disabled={busy} onClick={()=>choose(c)}>{c.image&&<img src={c.image} alt="" loading="lazy"/>}<span className="tc-category-copy"><strong>{name(c)}</strong><span>{summaries[c.slug]?t(...summaries[c.slug]):''}</span><span className="tc-explore">{t('Explorar','Explore')} →</span></span></button>)}</div></>:
  <>
   <div className="tc-result-header"><button type="button" className="tc-back" disabled={busy} onClick={()=>onSearch({...empty})}>← {t('Todas las categorías','All categories')}</button><h1>{selected?name(selected):t('Resultados de búsqueda','Search results')}</h1>{applied.q&&<p>{t('Búsqueda:','Search:')} {applied.q}</p>}</div>
   <nav className="tc-chips" aria-label={t('Categorías','Categories')}>{categories.map(c=><button type="button" key={c.slug} aria-pressed={applied.category===c.slug} disabled={busy} onClick={()=>choose(c)}>{name(c)}</button>)}</nav>
   <form className="tc-filter" onSubmit={submit}><div className="tc-search"><input className="form-control" maxLength={100} aria-label={t('Buscar en los resultados','Search results')} placeholder={selected?t('Buscar en esta categoría…','Search this category…'):t('Buscar por nombre…','Search by name…')} value={filters.q} onChange={e=>change('q',e.target.value)}/><button className="btn portal-primary" disabled={busy||(!filters.category&&!filters.q.trim())}>{t('Buscar','Search')}</button></div>
   <details className="tc-advanced"><summary>{t('Más filtros','More filters')}</summary><div className="portal-filter mt-3">{filter('location',t('Ubicación','Location'),'text',{maxLength:100})}{filter('min',t('Precio mínimo COP','Min price COP'),'number',{min:0})}{filter('max',t('Precio máximo COP','Max price COP'),'number',{min:0})}{filter('capacity',t('Personas','Guests'),'number',{min:1})}</div><button className="btn portal-primary" disabled={busy}>{t('Aplicar filtros','Apply filters')}</button></details></form>
   <section className="tc-own" aria-labelledby="tc-own-heading"><h2 id="tc-own-heading">{t('Servicios de nuestro catálogo','Our catalogue')}</h2>{renderCards(catalog.data)}{catalog.last_page>1&&<div className="tc-pager"><button className="btn btn-outline-secondary" type="button" disabled={busy||catalog.current_page<=1} onClick={()=>onPage(catalog.current_page-1)}>←</button><span>{catalog.current_page} / {catalog.last_page}</span><button className="btn btn-outline-secondary" type="button" disabled={busy||catalog.current_page>=catalog.last_page} onClick={()=>onPage(catalog.current_page+1)}>→</button></div>}</section>
   <ExternalResults key={JSON.stringify(applied)} filters={applied} language={language} categoryName={selected?name(selected):''}/>
  </>}
 </div>
}
