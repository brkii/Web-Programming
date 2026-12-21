import {db,session,find,save,remove,updateRequest,visibleRequests,visibleTickets,money,refresh,clearData,decodeVin,personName} from './services/store.js';
import {esc,badge,button,field,select,textarea,modal,closeModal,toast,table} from './components/ui.js';
import {routes,currentRoute,navigate,loadView} from './router.js';
import {renderPage,filterResults,vehicleName,serviceName} from './pages.js';
import {requestStatuses,orderTransitions,ticketTransitions} from './domain.js';
import {login,register,restore,logout} from './services/auth.js';
const customerNav=[['customer-dashboard','Overview','◈'],['my-vehicles','My vehicles','◇'],['request-service','Request service','＋'],['my-requests','My requests','≡'],['service-history','Service history','◷'],['customer-support','Support center','◌'],['profile','Profile','◎']];
const adminNav=[['admin-dashboard','Overview','◈'],['manage-customers','Users','◎'],['manage-vehicles','Vehicles','◇'],['manage-requests','Service requests','≡'],['manage-work-orders','Work orders','▤'],['manage-services','Services','⊞'],['manage-parts','Parts inventory','▦'],['manage-support','Support tickets','◌']];
const mechanicNav=[['mechanic-dashboard','My workbench','◈'],['manage-work-orders','Work orders','▤'],['manage-support','Support tickets','◌'],['profile','Profile','◎']];
const brand='<a class="brand" href="#home" aria-label="PitStop OS home"><svg class="brand-symbol" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 64" fill="none">  <path fill="currentColor" d="M9 33 29 27C43 11 61 9 76 18L92 28 113 33 120 40 109 37 88 32 73 22C60 14 46 17 32 31L9 36Z"/>  <path d="m10 40-2 7h10a12 12 0 0 1 24 0h43a12 12 0 0 1 24 0h10l2-6" stroke="currentColor" stroke-width="3.5" stroke-linejoin="round"/>  <path d="M45 32h32" stroke="currentColor" stroke-width="2.5"/>  <path d="m8 34 15-2-3 6H8Z" fill="#ed293e"/>  <path d="m109 36 10 3-2 3-9-3Z" fill="currentColor"/>  <circle cx="30" cy="47" r="7" stroke="currentColor" stroke-width="3.5"/>  <circle cx="97" cy="47" r="7" stroke="currentColor" stroke-width="3.5"/>  <path d="M47 52h32" stroke="#ed293e" stroke-width="3"/></svg><span class="brand-wordmark"><span class="brand-name">pitstop<span class="brand-period">.</span></span><span class="brand-os">OS</span></span></a>';
let rendering=0;
function setTheme(theme){
 document.documentElement.dataset.theme=theme;
 document.documentElement.style.colorScheme=theme;
 try{localStorage.setItem('pitstop-theme',theme);}catch{}
 document.querySelectorAll('[data-action="theme"]').forEach(b=>{b.textContent=theme==='light'?'Dark mode':'Light mode';b.setAttribute('aria-label','Switch to '+(theme==='light'?'dark':'light')+' mode');});
}
let initialTheme='dark';
try{const saved=localStorage.getItem('pitstop-theme');if(['light','dark'].includes(saved))initialTheme=saved;}catch{}
setTheme(initialTheme);
const themeControl=()=>`<button class="theme-toggle" type="button" data-action="theme" aria-label="Switch to ${document.documentElement.dataset.theme==='light'?'dark':'light'} mode">${document.documentElement.dataset.theme==='light'?'Dark mode':'Light mode'}</button>`;
async function render(){
 const n=++rendering;const {name,params}=currentRoute();const app=document.querySelector('#app');
 if(!routes[name]){app.innerHTML=`<main id="main" class="not-found"><h1>That road ends here.</h1><a href="#home">Back to PitStop OS</a></main>`;return;}
 try{
  const publicPage=['home','login','register'].includes(name); if(!publicPage&&!session.user){navigate('login');return;} if(!publicPage)await refresh(); if(n!==rendering||(!publicPage&&!session.user))return; const view=await loadView(name);if(n!==rendering||view===null)return;
  const isPublic=['home','login','register'].includes(name);
  if(isPublic)app.innerHTML=`<header class="public-nav">${brand}<nav aria-label="Public navigation">${themeControl()}<a href="#login">Log in</a><a class="btn btn-primary" href="#register">Get started ↗</a></nav></header><main id="main">${view}</main><footer>${brand}<span>Your vehicle. Our priority.</span><span>Vehicle care, connected</span></footer>`;
  else {
   const nav=session.role==='admin'?adminNav:session.role==='mechanic'?mechanicNav:customerNav;
   const allowed=nav.some(([r])=>r===name)||['vehicle-details','support-ticket-details','profile'].includes(name);
   if(!allowed){navigate(session.role==='admin'?'admin-dashboard':session.role==='mechanic'?'mechanic-dashboard':'customer-dashboard');return;}
   app.innerHTML=`<aside class="sidebar">${brand}<div class="workspace-label">${session.role==='customer'?'PERSONAL GARAGE':'WORKSHOP MANAGEMENT'}</div><nav aria-label="Main navigation">${nav.map(([r,l,i])=>`<a href="#${r}" class="nav-item ${r===name?'active':''}" ${r===name?'aria-current="page"':''}><span>${i}</span>${l}${r===name?'<b>•</b>':''}</a>`).join('')}</nav><div class="sidebar-bottom"><a class="profile-link" href="#profile"><span class="avatar">${esc(find('users',session.userId).full_name.split(' ').map(s=>s[0]).join(''))}</span><span>${esc(find('users',session.userId).full_name)}<small>${session.role}</small></span></a><a href="#home" class="exit-link">← Back to home</a></div></aside><div class="workspace"><header class="topbar"><button class="btn btn-icon mobile-menu" data-action="menu" aria-label="Toggle navigation" aria-expanded="false">☰</button><span>Workspace <span class="breadcrumb">/ ${esc(routes[name])}</span></span>${themeControl()}<button class="btn btn-secondary" data-action="logout">Log out</button></header><main id="main">${view}</main><div class="workspace-footer">PITSTOP OS <span>Connected workspace</span></div></div>`;
   if(!name.endsWith('dashboard'))document.querySelector('#page-title').textContent=routes[name];
   renderPage(name,params);
   if(session.role==='mechanic')document.querySelectorAll('[data-action="new-ticket"]').forEach(el=>el.remove());
   if(name==='manage-requests'&&session.role==='admin')document.querySelector('#view-content').insertAdjacentHTML('afterbegin',button('New request','add','data-table="requests"'));
   if(name==='manage-work-orders'&&session.role!=='customer')document.querySelector('#view-content').insertAdjacentHTML('afterbegin',button('Add order item','add','data-table="items"'));

  }
  document.title=`${routes[name]} · PitStop OS`;window.scrollTo(0,0);
 }catch(error){if(n!==rendering||error.status===401)return;app.innerHTML=`<main class="not-found"><h1>We couldn’t load this screen.</h1><p>${esc(error.message)}</p><p>Check the server connection and try again.</p><a href="#home">Try home</a></main>`;}
}
function editor(tableName,id){
 const row=id?find(tableName,id):{};if(!row)return;
 let content='';const required='required maxlength="100"';
 if(tableName==='vehicles')content=`<div class="full vin-preview"><p>Decode vehicle details with NHTSA</p>${field('vin','VIN (optional)',row.vin,'text','maxlength="17" pattern="[A-HJ-NPR-Z0-9]{17}"')}<div class="card-actions">${button('Decode VIN','decode')}</div><small>Review decoded details before saving. Manual entry is always available.</small></div>${session.role==='admin'?select('user_id','Owner',db.users.filter(u=>u.role==='customer').map(u=>[u.id,u.full_name]),row.user_id,'required'):''}${field('make','Manufacturer',row.make,'text',required)}${field('model','Model',row.model,'text',required)}${field('year','Production year',row.year||2022,'number','required min="1886" max="2027" step="1"')}${field('license_plate','License plate',row.license_plate,'text',required)}${field('mileage','Mileage (km)',row.mileage??0,'number','required min="0" max="9999999" step="1"')}${select('fuel_type','Fuel type',['Petrol','Diesel','Hybrid','Electric'],row.fuel_type)}${select('transmission','Transmission',['Automatic','Manual'],row.transmission)}`;
 if(tableName==='users')content=(id?'':field('password','Initial password','','password','required minlength="8" maxlength="72"'))+field('full_name','Full name',row.full_name,'text',required)+field('email','Email',row.email,'email','required')+field('city','City',row.city,'text',required)+select('role','Role',['customer','mechanic','admin'],row.role||'customer');
 if(tableName==='parts')content=field('name','Part name',row.name,'text',required)+field('sku','SKU',row.sku,'text',required)+field('category','Category',row.category,'text',required)+field('unit_price','Unit price (BAM)',row.unit_price??0,'number','required min="0" step="0.01"')+field('quantity','Quantity',row.quantity??0,'number','required min="0" step="1"')+field('minimum_stock','Minimum stock',row.minimum_stock??5,'number','required min="0" step="1"');
 if(tableName==='services')content=field('name','Service name',row.name,'text',required)+textarea('description','Description',row.description,'required maxlength="500"')+field('standard_price','Standard price (BAM)',row.standard_price??0,'number','required min="0" step="0.01"')+field('estimated_duration','Duration (minutes)',row.estimated_duration??30,'number','required min="1" max="10080" step="1"');
 if(tableName==='requests')content=(id?'':select('vehicle_id','Vehicle',db.vehicles.map(v=>[v.id,vehicleName(v.id)]),'','required')+select('service_id','Service',db.services.map(v=>[v.id,v.name]),'','required'))+textarea('description','Description',row.description,'required maxlength="10000"')+field('preferred_date','Preferred date',row.preferred_date,'date','required')+select('priority','Priority',['Normal','High','Urgent'],row.priority||'Normal')+textarea('notes','Notes',row.notes);
 if(tableName==='items')content=(id?'':select('service_order_id','Order',db.orders.filter(o=>['Approved','Diagnosing','In Progress'].includes(o.status)).map(o=>[o.id,'WO-'+o.id]),'','required')+select('catalog_item','Service or part',[...db.services.map(v=>['service:'+v.id,v.name]),...db.parts.map(v=>['part:'+v.id,v.name+' (part)'])],'','required'))+field('quantity','Quantity',row.quantity||1,'number','required min="1" max="1000000" step="1"');
 if(tableName==='tickets')content=field('subject','Subject',row.subject,'text','required maxlength="200"')+field('category','Category',row.category,'text',required)+select('priority','Priority',['Normal','High','Urgent'],row.priority);
 if(tableName==='messages')content=textarea('message','Message',row.message,'required maxlength="10000"');
 modal(`${id?'Edit':'Add'} ${tableName==='users'?'user':tableName.slice(0,-1)}`,`<form id="entity-form" data-table="${tableName}" data-id="${id||''}" class="form-grid">${content}<div class="full form-actions">${button('Cancel','close')}<button class="btn btn-primary">Save changes</button></div><p class="form-error full" role="alert"></p></form>`);
}
function requestDetails(id){
 const r=visibleRequests().find(r=>r.id===Number(id));if(!r)return;
 const order=db.orders.find(o=>o.service_request_id===r.id);
 const steps=requestStatuses.filter(s=>s!=='Cancelled');
 modal(`Service request #SR-${r.id}`,`<h3>${esc(vehicleName(r.vehicle_id))}</h3><p>${esc(serviceName(r.service_id))} · ${esc(r.preferred_date)}</p><p>${esc(r.description)}</p><p>${esc(r.notes)}</p>${badge(r.status)}${(session.role==='admin'||r.status==='Requested')?button('Edit request','edit',`data-table="requests" data-id="${r.id}"`):''}${['Requested','Cancelled'].includes(r.status)&&!order?button('Delete request','delete',`data-table="requests" data-id="${r.id}"`):''}<ol class="timeline">${steps.map((s,i)=>`<li class="${r.status!=='Cancelled'&&i<=steps.indexOf(r.status)?'done':''}">${s}</li>`).join('')}</ol>${session.role==='admin'?`<form id="request-status" data-id="${r.id}">${select('status','Request status',order?orderTransitions[order.status]:r.status==='Requested'?['Requested','Approved','Cancelled']:[r.status,'Cancelled'],r.status)}${select('mechanic_id','Assigned mechanic',[['','Unassigned'],...db.users.filter(u=>u.role==='mechanic').map(u=>[u.id,u.full_name])],order?.mechanic_id||'')}<button class="btn btn-primary">Update request</button><p class="muted">Approve to create a work order, or choose Cancelled to reject.</p></form>`:''}`);
}
function orderDetails(id){
 const o=find('orders',id);if(!o)return;const r=find('requests',o.service_request_id);
 if(session.role==='customer'&&r.requested_by!==session.userId)return;
 const items=db.items.filter(i=>i.service_order_id===o.id);
 modal(`Work order #WO-${o.id}`,`<h3>${esc(vehicleName(r.vehicle_id))}</h3><p>${esc(personName(r.requested_by))} · Mechanic: ${esc(personName(o.mechanic_id))}</p><p>${esc(o.diagnosis)}</p>${table(['Labor / part','Qty','Unit price','Total','Actions'],items.map(i=>[esc(i.service_id?serviceName(i.service_id):find('parts',i.part_id)?.name),i.quantity,money(i.unit_price),money(i.quantity*i.unit_price),session.role!=='customer'&&['Approved','Diagnosing','In Progress'].includes(o.status)?button('Edit','edit',`data-table="items" data-id="${i.id}"`)+(items.length>1?button('Delete','delete',`data-table="items" data-id="${i.id}"`):''):'']))}${session.role==='admin'&&o.status==='Approved'?button('Delete order','delete',`data-table="orders" data-id="${o.id}"`):''}<div class="cost-total"><span>Estimated ${money(o.estimated_cost)}</span><strong>${o.final_cost===null?'Final cost pending':`Final ${money(o.final_cost)}`}</strong></div>${session.role!=='customer'&&!['Completed','Cancelled'].includes(o.status)?`<form id="order-form" data-id="${o.id}">${session.role==='admin'?field('estimated_cost','Estimated cost (BAM)',o.estimated_cost,'number','required min="0" step="0.01"'):''}${textarea('diagnosis','Diagnosis',o.diagnosis,'required maxlength="1000"')}${select('status','Work status',orderTransitions[o.status],o.status)}<button class="btn btn-primary">Update work order</button></form>`:''}`);
}
document.addEventListener('click',async event=>{
 if(event.target.closest('.skip-link')){event.preventDefault();const main=document.querySelector('#main');main?.setAttribute('tabindex','-1');main?.focus();return;}
 const target=event.target.closest('[data-action]');if(!target)return;const {action,id,table:tableName}=target.dataset;
 try{
  if(action==='theme')setTheme(document.documentElement.dataset.theme==='light'?'dark':'light');
  if(action==='close')closeModal();
  if(action==='menu'){const expanded=document.querySelector('.sidebar').classList.toggle('open');target.setAttribute('aria-expanded',String(expanded));}
  if(action==='workspace')navigate(session.user?session.role+'-dashboard':'login'); if(action==='logout'){logout();clearData();navigate('login');}
  if(action==='add'||action==='edit')editor(tableName,id);
  if(action==='delete')modal('Delete this record?',`<p>This deletes the record from the database. Records with linked history cannot be deleted.</p><div class="form-actions">${button('Keep record','close')}${button('Delete record','confirm-delete',`data-table="${tableName}" data-id="${id}"`,'danger')}</div>`);
  if(action==='confirm-delete'){target.disabled=true;try{await remove(tableName,id);closeModal();await render();toast('Record deleted.');}finally{target.disabled=false;}}
  if(action==='request')requestDetails(id);
  if(action==='order')orderDetails(id);
  if(action==='customer'){const u=find('users',id);modal(u.full_name,`<p>${esc(u.email)} · ${esc(u.city)}</p><h3>Vehicles</h3><p>${db.vehicles.filter(v=>v.user_id===u.id).map(v=>esc(vehicleName(v.id))).join(', ')||'No vehicles yet.'}</p>`);}
  if(action==='password'){const input=document.querySelector('[name="password"]');input.type=input.type==='password'?'text':'password';target.textContent=input.type==='password'?'Show password':'Hide password';}
  if(action==='decode'){
   const form=document.querySelector('#entity-form');target.disabled=true;
   try {const result=await decodeVin(form.elements.vin.value.trim());
    for(const key of ['make','model','year'])if(result[key])form.elements[key].value=result[key];
    const fuel={Gasoline:'Petrol',Diesel:'Diesel',Electric:'Electric'}[result.fuel_type];if(fuel)form.elements.fuel_type.value=fuel;
    toast(result.message);
   } finally {target.disabled=false;}
  }
  if(action==='new-ticket')modal('New support ticket',`<form id="new-ticket" class="form-grid">${field('subject','Subject','','text','required maxlength="120"')}${select('category','Category',['General','Service','Pickup','Billing'])}${select('priority','Priority',['Normal','High','Urgent'])}${session.role!=='customer'?select('customer_id','Customer',db.users.filter(u=>u.role==='customer').map(u=>[u.id,u.full_name])):''}${select('service_request_id','Related request (optional)',[['','General inquiry'],...visibleRequests().map(r=>[r.id,`SR-${r.id} · ${vehicleName(r.vehicle_id)}`])])}${textarea('description','How can we help?','','required minlength="5" maxlength="2000"')}<button class="btn btn-primary">Create ticket</button><p class="form-error full" role="alert"></p></form>`);
 }catch(error){toast(error.message);}
});
document.addEventListener('input',e=>{if(e.target.id==='search')filterResults(currentRoute().name);});
document.addEventListener('change',e=>{
 if(['filter','priority'].includes(e.target.id))filterResults(currentRoute().name);

});
document.addEventListener('submit',async e=>{
 const form=e.target;if(!(form instanceof HTMLFormElement))return;e.preventDefault();
 if(!form.reportValidity())return;
 if(form.dataset.saving)return; form.dataset.saving='true'; const submitButtons=[...form.querySelectorAll('button[type=submit],button:not([type])')];submitButtons.forEach(b=>b.disabled=true);
 const values=Object.fromEntries(new FormData(form));Object.keys(values).forEach(k=>{if(!k.includes('password'))values[k]=values[k].trim();});
 const fail=message=>{const error=form.querySelector('.form-error');if(error)error.textContent=message;else toast(message);};
 try{
  if(['login-form','register-form'].includes(form.id)){
   if(form.id==='register-form'&&values.password!==values.confirm_password)return fail('Passwords must match.');
   if(form.id==='register-form'&&!values.full_name)return fail('Enter your full name.');
   const {confirm_password,...credentials}=values; if(form.id==='register-form')await register(credentials);else await login(credentials); form.reset();navigate(session.role+'-dashboard');return;
  }
  if(form.id==='entity-form'){
   const tableName=form.dataset.table,id=Number(form.dataset.id)||undefined;
   for(const k of ['user_id','year','mileage','unit_price','quantity','minimum_stock','standard_price','estimated_duration'])if(k in values)values[k]=Number(values[k]);
   if(Object.entries(values).some(([k,v])=>!['vin','notes'].includes(k)&&typeof v==='string'&&!v))return fail('Please complete all required fields.');
   if(tableName==='vehicles'){values.user_id=session.role==='customer'?session.userId:values.user_id;values.vin=values.vin.toUpperCase();if(id&&find('vehicles',id).user_id!==values.user_id&&db.requests.some(r=>r.vehicle_id===id))return fail('A vehicle with service history cannot be transferred .');if(db.vehicles.some(v=>v.id!==id&&(v.license_plate.toLowerCase()===values.license_plate.toLowerCase()||(values.vin&&v.vin===values.vin))))return fail('That license plate or VIN already exists.');}
   if(tableName==='users'){if(db.users.some(u=>u.id!==id&&u.email.toLowerCase()===values.email.toLowerCase()))return fail('That email is already in use.');}
   if(tableName==='requests'&&!id){values.vehicle_id=Number(values.vehicle_id);values.service_id=Number(values.service_id);values.requested_by=find('vehicles',values.vehicle_id).user_id;}
   if(tableName==='items'&&!id){const [kind,itemId]=values.catalog_item.split(':');delete values.catalog_item;values.service_order_id=Number(values.service_order_id);values[kind+'_id']=Number(itemId);}
   if(tableName==='parts'&&db.parts.some(p=>p.id!==id&&p.sku.toLowerCase()===values.sku.toLowerCase()))return fail('That SKU is already in use.');
   await save(tableName,values,id);closeModal();await render();toast('Changes saved.');
  }
  if(form.id==='request-form'){
   if(values.description.length<10)return fail('Please describe the issue in at least 10 characters.');
   await save('requests',{...values,vehicle_id:Number(values.vehicle_id),service_id:Number(values.service_id),requested_by:session.userId});navigate('my-requests');toast('Request sent to the workshop.');
  }
  if(form.id==='request-status'){await updateRequest(form.dataset.id,values.status,Number(values.mechanic_id)||null);closeModal();await render();toast('Request and work order updated.');}
  if(form.id==='order-form'){if(!values.diagnosis)return fail('Enter a diagnosis.');const o=find('orders',form.dataset.id);await save('orders',values,o.id);closeModal();await render();toast('Work order updated.');}
  if(form.id==='new-ticket'){
   const customerId=session.role==='customer'?session.userId:Number(values.customer_id),requestId=Number(values.service_request_id)||null;
   if(requestId&&find('requests',requestId)?.requested_by!==customerId)return fail('Select a request belonging to this customer.');
   if(!values.subject||!values.description)return fail('Enter a subject and message.');
   const ticket=await save('tickets',{...values,customer_id:customerId,service_request_id:requestId});
closeModal();navigate('support-ticket-details?id='+ticket.id);toast('Ticket created.');
  }
  if(form.id==='reply-form'){if(!values.message)return fail('Write a message first.');await save('messages',{ticket_id:Number(form.dataset.id),message:values.message});await render();toast('Reply sent.');}
  if(form.id==='ticket-status'){await save('tickets',{status:values.status},form.dataset.id);render();toast('Ticket updated.');}
  if(form.id==='profile-form'){if(!values.full_name||!values.city)return fail('Complete your name and city.');if(db.users.some(u=>u.id!==session.userId&&u.email.toLowerCase()===values.email.toLowerCase()))return fail('Email already in use.');await save('users',values,session.userId);await render();toast('Profile saved.');}
 }catch(error){fail(error.message);}finally{delete form.dataset.saving;submitButtons.forEach(b=>b.disabled=false);}
});
window.addEventListener('hashchange',async()=>{if(document.querySelector('#modal').open)closeModal();await render();});
window.addEventListener('session-expired',()=>{logout();clearData();closeModal();navigate('login');toast('Your session has expired. Please log in again.');});
try{await restore();}catch(error){toast(error.message);}
render();
