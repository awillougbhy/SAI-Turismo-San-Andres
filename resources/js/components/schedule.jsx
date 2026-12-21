// SAI Turismo — Utilidades de fechas y horarios compartidas por guía, fichas e itinerario. Utiliza días de la semana ISO y diferencia servicio programado de servicio bajo pedido.
import React from 'react';
import {localized} from '../translations/i18n';

// Días ISO: 1=lunes … 7=domingo
const DAY_LABELS=[['Lun','Mon'],['Mar','Tue'],['Mié','Wed'],['Jue','Thu'],['Vie','Fri'],['Sáb','Sat'],['Dom','Sun']];
export const dayLabel=(iso,t)=>t(...DAY_LABELS[iso-1]);

// Acepta tanto listas de días como cadenas CSV recibidas del backend.
export function parseDays(v){
    if(Array.isArray(v))return v.map(Number);
    if(!v)return [];
    return String(v).split(',').map(Number).filter(n=>n>=1&&n<=7);
}
// Convierte el día JavaScript (domingo=0) al estándar ISO (domingo=7). La hora intermedia evita cambios por interpretación de medianoche.
const isoDay=dateStr=>{const d=new Date(dateStr+'T12:00:00');return d.getDay()||7;};

// Determina si la ficha se ofrece ese día; sin días definidos o bajo pedido se considera cualquier día.
export function offeredOn(s,dateStr){
    if(!dateStr||s.on_request)return true;
    const days=parseDays(s.available_days);
    return !days.length||days.includes(isoDay(dateStr));
}

// "Sáb 9/1"
// Muestra una fecha compacta utilizando el idioma activo.
export function shortDate(dateStr,t){
    const d=new Date(dateStr+'T12:00:00');
    return dayLabel(d.getDay()||7,t)+' '+d.getDate()+'/'+(d.getMonth()+1);
}

// Devuelve un texto legible con todos los días, días seleccionados o modalidad bajo pedido.
export function scheduleSummary(s,t){
    if(s.on_request)return t('Bajo pedido, cualquier día','On request, any day');
    const days=parseDays(s.available_days);
    if(!days.length)return t('Todos los días','Every day');
    return days.map(d=>dayLabel(d,t)).join(', ');
}

// Visualización de días, horario, contacto y antelación declarados por el prestador.
export function ScheduleInfo({service:s,t}){
    const days=parseDays(s.available_days);
    return <div className="sched">
        {s.on_request?<p className="sched-request">🛎 <strong>{t('Bajo pedido','On request')}</strong> — {t('se prepara cualquier día','available any day')}{s.notice_hours?<>, {t('avisando con','with')} <strong>{s.notice_hours} h</strong> {t('de anticipación','notice')}</>:null}.</p>
        :<div className="sched-days" aria-label={t('Días en que se ofrece','Days offered')}>{[1,2,3,4,5,6,7].map(d=><span key={d} className={!days.length||days.includes(d)?'on':''}>{dayLabel(d,t)}</span>)}</div>}
        {s.opening_hours&&<p className="mb-1">🕒 {s.opening_hours}</p>}
        {s.contact&&<p className="mb-1">📞 {s.contact}</p>}
    </div>;
}

// Campos del formulario del prestador
// Campos del formulario para guardar disponibilidad, horario, modalidad de pedido y experiencias relacionadas.
export function ScheduleFields({form,setForm,experiences,categoryId,t,lang}){
    const set=(k,v)=>setForm({...form,[k]:v});
    const days=parseDays(form.available_days);
    const toggle=(list,x)=>list.includes(x)?list.filter(y=>y!==x):[...list,x];
    // Mantiene las experiencias seleccionadas y ofrece opciones de la categoría elegida.
    const options=experiences.filter(e=>String(e.category_id)===String(categoryId)||form.experiences.includes(e.id));
    return <fieldset className="portal-panel sched-fields mb-3">
        <legend className="h6">{t('Días y horario','Days and hours')}</legend>
        <label className="d-block mb-2"><input type="checkbox" className="form-check-input me-2" checked={!!form.on_request} onChange={e=>set('on_request',e.target.checked)}/>{t('Bajo pedido (se ofrece cualquier día avisando antes)','On request (any day with advance notice)')}</label>
        {form.on_request?<label className="portal-field">{t('Horas de anticipación','Hours of notice')}<input type="number" min="0" max="720" className="form-control" value={form.notice_hours??''} onChange={e=>set('notice_hours',e.target.value)}/></label>
        :<><div className="sched-days sched-pick mb-1">{[1,2,3,4,5,6,7].map(d=><label key={d} className={days.includes(d)?'on':''}><input type="checkbox" className="visually-hidden" checked={days.includes(d)} onChange={()=>set('available_days',toggle(days,d))}/>{dayLabel(d,t)}</label>)}</div>
        <p className="small text-secondary">{t('Si no marcas ningún día se entiende que es todos los días.','No days selected means every day.')}</p></>}
        <div className="portal-filter">
            <label className="portal-field">{t('Horario','Opening hours')}<input className="form-control" maxLength={60} placeholder="12:00 – 16:00" value={form.opening_hours??''} onChange={e=>set('opening_hours',e.target.value)}/></label>
            <label className="portal-field">{t('Contacto para pedidos','Contact for orders')}<input className="form-control" maxLength={120} placeholder={t('Teléfono / WhatsApp','Phone / WhatsApp')} value={form.contact??''} onChange={e=>set('contact',e.target.value)}/></label>
        </div>
        {options.length>0&&<><p className="fw-semibold small mb-1">{t('¿Qué experiencias de la guía ofreces?','Which guide experiences do you offer?')}</p>
        <div className="d-flex flex-wrap gap-3">{options.map(e=><label key={e.id}><input type="checkbox" className="form-check-input me-2" checked={form.experiences.includes(e.id)} onChange={()=>set('experiences',toggle(form.experiences,e.id))}/>{localized(e,'name',lang)}</label>)}</div></>}
    </fieldset>;
}
