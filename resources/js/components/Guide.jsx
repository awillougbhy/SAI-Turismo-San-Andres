// SAI Turismo — Guía de experiencias de la isla. Agrupa actividades y gastronomía por categoría y muestra fichas asociadas y fechas compatibles.
import React,{useEffect,useState} from 'react';
import {localized,categoryName} from '../translations/i18n';
import {ScheduleInfo,shortDate} from './schedule';

// Iconografía de categorías y auxiliar HTTP para consultar el listado y los detalles.
const icons={alojamientos:'🏨',gastronomia:'🍲',excursiones:'⛵',transporte:'🛺',destinos:'🏝',cultura:'🎶'};
const getJson=async url=>{const r=await fetch(url,{headers:{Accept:'application/json'}});const j=await r.json().catch(()=>({}));if(!r.ok)throw Error(j.message||'HTTP '+r.status);return j;};
const today=()=>new Date().toISOString().slice(0,10);

export default function Guide({lang,t,slug,setSlug,categories,onOpen,money}){
    // Estado de datos de guía y error de consulta.
    const [list,setList]=useState(null),[data,setData]=useState(null),[error,setError]=useState('');
    // Recupera las fechas de viaje guardadas en este navegador; no son una reserva.
    const [trip,setTrip]=useState(()=>{try{return JSON.parse(localStorage.getItem('tourism-trip'))||{from:'',to:''}}catch{return {from:'',to:''}}});
    // Persiste fechas localmente y carga el listado público al montar.
    useEffect(()=>{localStorage.setItem('tourism-trip',JSON.stringify(trip));},[trip]);
    useEffect(()=>{getJson('/turismo/guide').then(setList).catch(e=>setError(e.message));},[]);
    // Solicita datos del slug al cambiar la experiencia o el rango de fechas; el cálculo de compatibilidad se realiza en Laravel.
    useEffect(()=>{
        if(!slug){setData(null);return;}
        const q=new URLSearchParams(trip.from?{from:trip.from,to:trip.to||trip.from}:{}).toString();
        setError('');
        getJson('/turismo/guide/'+slug+(q?'?'+q:'')).then(setData).catch(e=>setError(e.message));
    },[slug,trip.from,trip.to]);
    // Comprueba el orden de fechas para mostrar avisos al visitante.
    const tripValid=trip.from&&(!trip.to||trip.to>=trip.from);

    // Formulario común de fechas disponible tanto en listado como en la vista detallada.
    const tripForm=<div className="portal-panel guide-trip mb-4">
        <strong>🗓 {t('¿Cuándo viajas?','When are you travelling?')}</strong>
        <label className="portal-field mb-0">{t('Llegada','Arrival')}<input type="date" className="form-control" min={today()} value={trip.from} onChange={e=>setTrip({from:e.target.value,to:trip.to&&trip.to<e.target.value?e.target.value:trip.to})}/></label>
        <label className="portal-field mb-0">{t('Salida','Departure')}<input type="date" className="form-control" min={trip.from||today()} value={trip.to} onChange={e=>setTrip({...trip,to:e.target.value})}/></label>
        {trip.from&&<button type="button" className="btn btn-link btn-sm" onClick={()=>setTrip({from:'',to:''})}>{t('Quitar fechas','Clear dates')}</button>}
        <p className="small text-secondary mb-0 w-100">{t('Con tus fechas te decimos qué días de tu viaje puedes hacer cada plan.','With your dates we show which days of your trip each plan is available.')}</p>
    </div>;

    if(error)return <div className="alert alert-danger">{error}</div>;

    // Detalle de una experiencia: muestra consejo, servicios vinculados, horarios y fechas compatibles devueltas por el servidor.
    if(slug){
        if(!data)return <p role="status">{t('Cargando…','Loading…')}</p>;
        const e=data.experience;
        return <div className="guide">
            <button type="button" className="tc-back mb-2" onClick={()=>setSlug('')}>← {t('Toda la guía','Whole guide')}</button>
            <h1>{icons[e.category_slug]} {localized(e,'name',lang)}</h1>
            <p className="lead">{localized(e,'description',lang)}</p>
            {e.tip&&<div className="alert alert-warning">💡 {localized(e,'tip',lang)}</div>}
            {tripForm}
            <h2 className="h4">{t('Dónde encontrarlo','Where to find it')} ({data.services.length})</h2>
            {!data.services.length&&<p>{t('Todavía no hay lugares registrados para esta experiencia.','No places registered for this experience yet.')}</p>}
            <div className="row g-3">{data.services.map(s=>{
                const inTrip=data.from?s.trip_dates:null;
                return <div className="col-md-6" key={s.id}><article className="portal-panel h-100 guide-place">
                    <div className="d-flex justify-content-between gap-2"><h3 className="mb-1">{localized(s,'title',lang)}</h3>{!!s.demo&&<span className="badge text-bg-warning align-self-start">Demo</span>}</div>
                    <p className="text-secondary small mb-2">📍 {s.location} · {money(s.price)}</p>
                    <ScheduleInfo service={s} t={t}/>
                    {!s.available&&<p className="text-danger small">{t('Temporalmente no disponible','Temporarily unavailable')}</p>}
                    {inTrip&&(s.on_request
                        ?<p className="guide-match ok">✅ {t('Puedes pedirlo cualquier día de tu viaje','You can order it any day of your trip')}{s.notice_hours?' ('+t('avisa con','give')+' '+s.notice_hours+' h)':''}.</p>
                        :inTrip.length
                            ?<p className="guide-match ok">✅ {t('En tu viaje:','During your trip:')} {inTrip.slice(0,8).map(d=>shortDate(d,t)).join(' · ')}{inTrip.length>8?' …':''}</p>
                            :<p className="guide-match no">⚠ {t('No se ofrece en las fechas de tu viaje.','Not offered during your trip dates.')}</p>)}
                    <button type="button" className="btn portal-primary btn-sm" onClick={()=>onOpen(s)}>{t('Ver detalle','View details')}</button>
                </article></div>;})}
            </div>
        </div>;
    }

    // Agrupa las experiencias existentes por categoría y oculta grupos vacíos.
    if(!list)return <p role="status">{t('Cargando…','Loading…')}</p>;
    const groups=categories.map(c=>[c,list.filter(e=>e.category_id===c.id)]).filter(([,items])=>items.length);
    return <div className="guide">
        <h1>{t('Guía de la isla','Island guide')}</h1>
        <p className="lead">{t('¿Qué se te antoja hacer o comer? Elige una experiencia y te mostramos dónde la ofrecen y qué días.','What would you like to do or eat? Pick an experience and we show you where and on which days.')}</p>
        {tripForm}
        {groups.map(([c,items])=><section key={c.id} className="mb-4"><h2 className="h5">{icons[c.slug]} {categoryName(c,lang)}</h2>
            <div className="guide-grid">{items.map(e=><button key={e.slug} type="button" className="guide-item" onClick={()=>{setSlug(e.slug);window.scrollTo({top:0,behavior:'smooth'});}}>
                <strong>{localized(e,'name',lang)}</strong>
                {e.tip&&<span>{localized(e,'tip',lang)}</span>}
                <small>{e.places} {e.places==1?t('lugar','place'):t('lugares','places')} →</small>
            </button>)}</div></section>)}
        {!tripValid&&trip.to&&<p className="text-danger">{t('La salida debe ser después de la llegada.','Departure must be after arrival.')}</p>}
    </div>;
}
