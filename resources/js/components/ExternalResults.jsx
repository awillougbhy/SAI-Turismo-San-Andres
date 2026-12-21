// SAI Turismo — Componente de resultados importados desde RNT y OSM. Distingue fuentes públicas de las fichas registradas en la plataforma y conserva atribución.
import React,{useEffect,useState} from 'react';
import {makeT} from '../translations/i18n';
// Iconos y etiquetas de categorías para presentar la información externa.
const icons={alojamientos:'⌂',gastronomia:'🍴',excursiones:'⛵',transporte:'🚐',destinos:'☀',cultura:'♫'};
const labels={alojamientos:['Alojamiento','Accommodation'],gastronomia:['Gastronomía','Food and drink'],excursiones:['Excursiones','Excursions'],transporte:['Transporte','Transport'],destinos:['Lugar turístico','Attraction'],cultura:['Cultura','Culture'],otros:['Otro prestador','Other provider']};
// Permite únicamente enlaces con esquema HTTPS; si no son válidos, no crea un vínculo.
const safeUrl=url=>{try {const u=new URL(url);return u.protocol==='https:'?u.href:null}catch{return null}};
export default function ExternalResults({filters={},language='es',categoryName=''}){
 const en=language==='en',t=makeT(language);
 // Estados de fuente, página, resultados y mensajes de carga/error.
 const [source,setSource]=useState(''),[page,setPage]=useState(1),[result,setResult]=useState(null),[error,setError]=useState(''),[busy,setBusy]=useState(true);
 // Solo consulta fuentes externas cuando hay una búsqueda activa o categoría seleccionada.
 const active=Boolean(filters.category||filters.q?.trim());
 const query=new URLSearchParams(Object.entries({q:filters.q||'',category:filters.category||'',location:filters.location||'',source,page}).filter(([,v])=>v!=='')).toString();
 // Carga resultados de forma asíncrona y cancela la solicitud anterior al cambiar filtros o desmontar.
 useEffect(()=>{
  if(!active)return;
  const controller=new AbortController();
  setBusy(true);setResult(null);setError('');
  fetch('/turismo/external?'+query,{signal:controller.signal,headers:{Accept:'application/json'}})
   .then(async r=>{if(!r.ok)throw Error('HTTP '+r.status);return r.json()})
   .then(data=>{if(!controller.signal.aborted)setResult(data)}).catch(e=>{if(!controller.signal.aborted)setError(e.message)}).finally(()=>{if(!controller.signal.aborted)setBusy(false)});
  return ()=>controller.abort();
 },[query,active]);
 // No renderiza el módulo en la pantalla inicial de categorías.
 if(!active)return null;
 // Identifica filtros que no pueden verificarse en registros externos: precio y capacidad.
 const filtered=['min','max','capacity'].some(k=>filters[k]!==''&&filters[k]!=null);
 // Actualiza página y vuelve al encabezado del listado.
 function paginate(p){setPage(p);document.getElementById('tc-external')?.scrollIntoView({behavior:'smooth',block:'start'})}
 // Muestra coincidencias paginadas, fuente, ubicación, enlaces y advertencia sobre precio/disponibilidad no confirmados.
 return <section className="tc-external" id="tc-external" aria-labelledby="tc-external-heading">
  <div className="tc-external-head"><div><h2 id="tc-external-heading">{categoryName? t('Más opciones: ','More options: ')+categoryName:t('Más opciones en San Andrés','More options in San Andrés')}</h2><p>{t('Establecimientos y lugares de fuentes públicas.','Businesses and places from public sources.')}</p></div><label className="tc-source-label">{t('Fuente','Source')}<select className="form-select" value={source} onChange={e=>{setSource(e.target.value);setPage(1)}}><option value="">{t('Todas','All')}</option><option value="rnt">RNT / MinCIT</option><option value="osm">OpenStreetMap</option></select></label></div>
  {filtered&&<p className="tc-note">{t('Los resultados externos no tienen precio ni capacidad confirmados; estos filtros solo se aplican al catálogo propio.','External listings have no confirmed prices or capacity; these filters apply only to our catalogue.')}</p>}
  {busy&&<p role="status">{t('Buscando opciones…','Finding options…')}</p>}
  {error&&<p role="alert" className="text-danger">{t('No se pudo cargar la información externa.','Could not load external listings.')} {error}</p>}
  {!busy&&!error&&result&&<>
   <p className="tc-count">{result.places.total.toLocaleString(en?'en-US':'es-CO')} {t('coincidencias','matches')}</p>
   {!result.places.data.length&&<p>{result.sources.length?t('No hay coincidencias con estos filtros.','No matches for these filters.'):t('No hay datos externos sincronizados.','No external data synchronised.')}</p>}
   <div className="tc-external-grid">{result.places.data.map(p=>{const url=safeUrl(p.source_url);return <article className="tc-place" key={p.id}>
    <div className="tc-place-top"><span className="tc-place-icon" aria-hidden="true">{icons[p.category_slug]||'•'}</span><span className="tc-source">{p.source==='rnt'?'RNT / MinCIT':'OpenStreetMap'}</span></div>
    <h3>{p.name}</h3><p className="tc-place-meta">{labels[p.category_slug]?t(...labels[p.category_slug]):p.category_slug} · {p.location}</p>
    <p className="tc-place-price">{t('Precio y disponibilidad por consultar','Price and availability to be confirmed')}</p>
    <div className="tc-place-actions">{url&&<a href={url} target="_blank" rel="noopener noreferrer">{t('Consultar fuente','View source')} ↗</a>}{p.lat!=null&&p.lon!=null&&<a href={'https://www.openstreetmap.org/?mlat='+encodeURIComponent(p.lat)+'&mlon='+encodeURIComponent(p.lon)+'#map=17/'+encodeURIComponent(p.lat)+'/'+encodeURIComponent(p.lon)} target="_blank" rel="noopener noreferrer">{t('Mapa','Map')} ↗</a>}</div>
    <details><summary>{t('Información del registro','Listing information')}</summary>{p.source==='rnt'&&<p>RNT {p.external_id} · {t('Activo en el registro consultado','Active in the retrieved register')}</p>}<p>{p.source_category}</p>{!url&&<p>{t('No hay enlace HTTPS disponible.','No HTTPS link available.')}</p>}</details>
   </article>})}</div>
   {result.places.last_page>1&&<div className="tc-pager"><button className="btn btn-outline-secondary" disabled={page<=1} onClick={()=>paginate(page-1)}>←</button><span>{result.places.current_page} / {result.places.last_page}</span><button className="btn btn-outline-secondary" disabled={page>=result.places.last_page} onClick={()=>paginate(page+1)}>→</button></div>}
  </>}
  <p className="tc-attribution">{t('Registros externos no verificados por esta plataforma; pueden existir duplicados. Fuentes: RNT – MinCIT / Datos Abiertos Colombia y © colaboradores de OpenStreetMap.','External listings are not verified by this platform; duplicates may exist. Sources: RNT – MinCIT / Colombia Open Data and © OpenStreetMap contributors.')} <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">ODbL</a>.</p>
 </section>
}
