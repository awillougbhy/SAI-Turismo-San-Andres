// SAI Turismo — Módulo de administración de la guía: edición de contenidos multilingües, imágenes y relación con los servicios turísticos.
import React,{useEffect,useState} from 'react';
import {localized,categoryName} from '../translations/i18n';

// Estado inicial del formulario; conserva los ID de servicios relacionados.
const blank={category_id:'',slug:'',name:'',name_en:'',name_icr:'',description:'',description_en:'',description_icr:'',tip:'',tip_en:'',tip_icr:'',services:[]};
// Genera un slug válido a partir del nombre eliminando tildes y símbolos.
const slugify=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'').slice(0,60);

// Panel de administración de la guía: crear, editar, eliminar experiencias y enlazar fichas.
export default function ExperienceAdmin({api,run,busy,t,lang,categories,services,onChanged,setNotice}){
    // Estado del listado, edición y archivo de imagen.
    const [list,setList]=useState([]),[form,setForm]=useState(blank),[editing,setEditing]=useState(null),[photo,setPhoto]=useState(null),[slugTouched,setSlugTouched]=useState(false);
    // Solicita experiencias al endpoint protegido de administración.
    const load=async()=>setList(await api('guide-admin'));
    useEffect(()=>{run(load);},[]);
    // Actualiza campos y propone un slug solo mientras el administrador no lo haya editado manualmente.
    const set=(k,v)=>setForm(f=>({...f,[k]:v,...(k==='name'&&!slugTouched&&!editing?{slug:slugify(v)}:{})}));
    const reset=()=>{setForm(blank);setEditing(null);setPhoto(null);setSlugTouched(false);};
    const input=(label,k,req=false,extra={})=><label className="portal-field">{label}<input className="form-control" required={req} value={form[k]??''} onChange={e=>set(k,e.target.value)} {...extra}/></label>;
    const text=(label,k,req=false,max=2000)=><label className="portal-field">{label}<textarea className="form-control" rows={2} required={req} maxLength={max} value={form[k]??''} onChange={e=>set(k,e.target.value)}/></label>;
    // Alterna servicios asociados y mantiene visibles los servicios ya seleccionados.
    const toggle=id=>set('services',form.services.includes(id)?form.services.filter(x=>x!==id):[...form.services,id]);
    const candidates=services.filter(s=>String(s.category_id)===String(form.category_id)||form.services.includes(s.id));

    // Rellena el formulario desde una experiencia existente y desplaza la pantalla a la edición.
    function edit(e){setEditing(e.id);setSlugTouched(true);setPhoto(null);setForm(Object.fromEntries(Object.keys(blank).map(k=>[k,e[k]??blank[k]])));document.getElementById('xa-form')?.scrollIntoView({behavior:'smooth'});}
    // Envía el formulario como multipart; usa el campo _method para actualizar y recarga datos tras el éxito.
    function save(ev){ev.preventDefault();run(async()=>{
        const fd=new FormData();
        Object.entries(form).forEach(([k,v])=>Array.isArray(v)?v.forEach(x=>fd.append(k+'[]',x)):fd.append(k,v??''));
        if(photo)fd.append('photo',photo);
        if(editing)fd.append('_method','PUT');
        const j=await api('guide-admin'+(editing?'/'+editing:''),'POST',fd);
        reset();await load();await onChanged();setNotice(j.message);
    });}
    // Pide confirmación antes de eliminar y sincroniza el listado con el portal.
    function remove(e){
        if(!window.confirm(t('¿Eliminar la experiencia','Delete the experience')+' "'+e.name+'"? '+t('Las fichas no se borran, solo dejan de aparecer en ella.','Listings are kept; they just stop appearing under it.')))return;
        run(async()=>{const j=await api('guide-admin/'+e.id,'DELETE');if(editing===e.id)reset();await load();await onChanged();setNotice(j.message);});
    }

    // Interfaz de administración: tabla de experiencias, traducciones, formulario y selección de fichas relacionadas.
    return <section className="portal-panel mt-4" aria-labelledby="xa-title">
        <h2 id="xa-title">{t('Guía de experiencias','Experience guide')}</h2>
        <p className="text-secondary">{t('Define qué se puede hacer o comer en la isla y qué fichas lo ofrecen. Los horarios salen de cada ficha.','Define what to do or eat on the island and which listings offer it. Opening days come from each listing.')}</p>
        <div className="table-responsive mb-4"><table className="table align-middle">
            <thead><tr><th>{t('Experiencia','Experience')}</th><th>{t('Categoría','Category')}</th><th>{t('Fichas','Listings')}</th><th>{t('Traducciones','Translations')}</th><th>{t('Acciones','Actions')}</th></tr></thead>
            <tbody>{list.map(e=>{const c=categories.find(c=>c.id===e.category_id);return <tr key={e.id}>
                <td><strong>{localized(e,'name',lang)}</strong><br/><small className="text-secondary">{e.slug}</small></td>
                <td>{c?categoryName(c,lang):'—'}</td>
                <td>{e.services.length}</td>
                <td><span className={'badge me-1 '+(e.name_en?'text-bg-success':'text-bg-light')}>EN</span><span className={'badge '+(e.name_icr?'text-bg-success':'text-bg-light')}>Kriol</span></td>
                <td><button type="button" className="btn btn-outline-primary btn-sm me-1" disabled={busy} onClick={()=>edit(e)}>{t('Editar','Edit')}</button><button type="button" className="btn btn-outline-danger btn-sm" disabled={busy} onClick={()=>remove(e)}>{t('Eliminar','Delete')}</button></td>
            </tr>})}{!list.length&&<tr><td colSpan={5} className="text-secondary">{t('Aún no hay experiencias.','No experiences yet.')}</td></tr>}</tbody>
        </table></div>

        <form id="xa-form" onSubmit={save}>
            <h3 className="h5">{editing?t('Editar experiencia','Edit experience'):t('Nueva experiencia','New experience')}</h3>
            <div className="portal-filter">
                <label className="portal-field">{t('Categoría','Category')}<select required className="form-select" value={form.category_id} onChange={e=>set('category_id',e.target.value)}><option value="">—</option>{categories.map(c=><option key={c.id} value={c.id}>{categoryName(c,lang)}</option>)}</select></label>
                {input(t('Nombre (español)','Name (Spanish)'),'name',true,{maxLength:120,placeholder:'Rondón'})}
                <label className="portal-field">{t('Identificador (URL)','Identifier (URL)')}<input className="form-control" required maxLength={60} pattern="[a-z0-9]+(-[a-z0-9]+)*" value={form.slug} onChange={e=>{setSlugTouched(true);setForm({...form,slug:e.target.value});}}/></label>
            </div>
            {text(t('Descripción (español)','Description (Spanish)'),'description',true)}
            {text(t('Consejo para el viajero (español)','Traveller tip (Spanish)'),'tip',false,500)}
            <p className="small text-secondary mb-2">{t('Ej.: "Tradicionalmente se prepara los fines de semana; algunos lugares lo hacen por encargo."','E.g. "Traditionally cooked at weekends; some places make it to order."')}</p>
            <details className="mb-3"><summary>{t('Traducciones (inglés y Kriol)','Translations (English and Kriol)')}</summary>
                <div className="portal-filter mt-3">{input(t('Nombre en inglés','English name'),'name_en',false,{maxLength:120})}{input(t('Nombre en Kriol','Kriol name'),'name_icr',false,{maxLength:120})}</div>
                {text(t('Descripción en inglés','English description'),'description_en')}{text(t('Descripción en Kriol','Kriol description'),'description_icr')}
                {text(t('Consejo en inglés','English tip'),'tip_en',false,500)}{text(t('Consejo en Kriol','Kriol tip'),'tip_icr',false,500)}
            </details>
            <label className="portal-field">{t('Imagen (opcional; por defecto la de la categoría)','Image (optional; defaults to category image)')}<input type="file" className="form-control" accept="image/jpeg,image/png,image/webp" onChange={e=>setPhoto(e.target.files[0]||null)}/></label>
            <fieldset className="mb-3"><legend className="h6">{t('Fichas que la ofrecen','Listings that offer it')}</legend>
                {!form.category_id?<p className="small text-secondary">{t('Elige primero una categoría.','Choose a category first.')}</p>
                :candidates.length?<div className="xa-services">{candidates.map(s=><label key={s.id}><input type="checkbox" className="form-check-input me-2" checked={form.services.includes(s.id)} onChange={()=>toggle(s.id)}/>{localized(s,'title',lang)} <small className="text-secondary">· {s.provider}</small>{s.status!=='approved'&&<span className="badge text-bg-warning ms-1">{t('no publicada','not published')}</span>}</label>)}</div>
                :<p className="small text-secondary">{t('No hay fichas en esta categoría.','No listings in this category.')}</p>}
            </fieldset>
            <button className="btn portal-primary me-2" disabled={busy}>{editing?t('Guardar cambios','Save changes'):t('Crear experiencia','Create experience')}</button>
            {editing&&<button type="button" className="btn btn-outline-secondary" disabled={busy} onClick={reset}>{t('Cancelar','Cancel')}</button>}
        </form>
    </section>;
}
