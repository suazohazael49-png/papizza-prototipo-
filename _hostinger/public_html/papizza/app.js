'use strict';
const $=id=>document.getElementById(id);
const money=n=>`L ${Number(n).toLocaleString('es-HN',{maximumFractionDigits:2})}`;
const safe=t=>String(t).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const branchNames = {picota: 'La Picota', centro: 'Centro'};
const branchCodes = Object.keys(branchNames);
const params = new URLSearchParams(location.search);
const branchesInLink = params.getAll('sucursal');
const tablesInLink = params.getAll('mesa');
const hasTableLink = branchesInLink.length > 0 || tablesInLink.length > 0;
const tableOrder = branchesInLink.length === 1 && tablesInLink.length === 1
 && branchCodes.includes(branchesInLink[0]) && /^[1-5]$/.test(tablesInLink[0])
 ? {branch: branchesInLink[0], number: Number(tablesInLink[0])}
 : null;
const invalidTableLink = hasTableLink && !tableOrder;
const tableLinkError = 'Este enlace de mesa no es válido. Volvé a escanear el QR de tu mesa.';
const cartKey = invalidTableLink ? null
 : tableOrder ? `papizza-cart-v1-${tableOrder.branch}-mesa-${tableOrder.number}` : 'papizza-cart-v1';
let products = [];
let catalogReady = false;
let catalogRequest = 0;
let activeBranch = tableOrder?.branch || 'picota';
let sending = false;
let pendingRequest;
const categories={pizzas:'Pizzas',complementos:'Complementos',combos:'Combos'};
const hero=$('inicio'),video=$('introVideo'),final=$('heroFinal');
let introDone=false;let fallbackTimer;
function finishIntro(){if(introDone)return;introDone=true;clearTimeout(fallbackTimer);video.pause();hero.classList.add('complete');final.inert=false;$('introBrand').setAttribute('aria-hidden','true');$('replayIntro').hidden=false;}
function playIntro(){clearTimeout(fallbackTimer);introDone=false;hero.classList.remove('complete');final.inert=true;$('introBrand').removeAttribute('aria-hidden');$('replayIntro').hidden=true;video.currentTime=0;video.muted=true;video.play().catch(finishIntro);fallbackTimer=setTimeout(finishIntro,25000);}
video.addEventListener('ended',finishIntro);video.addEventListener('error',finishIntro);video.addEventListener('timeupdate',()=>{if(video.duration)$('filmProgress').style.width=`${100*video.currentTime/video.duration}%`;});
$('skipIntro').addEventListener('click',finishIntro);$('replayIntro').addEventListener('click',playIntro);document.querySelectorAll('a[href^="#"]').forEach(a=>a.addEventListener('click',()=>{if(a.getAttribute('href')!=='#inicio')finishIntro();}));
if(hasTableLink || matchMedia('(prefers-reduced-motion: reduce)').matches)finishIntro();else {video.muted=true;video.play().catch(finishIntro);fallbackTimer=setTimeout(finishIntro,25000);}
let filter='all';const norm=t=>t.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
function renderProducts() {
 const query = norm($('search').value.trim());
 const shown = products.filter(p => (filter === 'all' || p.cat === filter) && norm(`${p.name} ${p.desc}`).includes(query));
 $('resultCount').textContent = catalogReady ? `${shown.length} producto${shown.length === 1 ? '' : 's'}` : '';
 $('productGrid').innerHTML = shown.map(p => `
  <article class="product-card${p.available ? '' : ' unavailable'}">
   <div class="product-art"><span class="product-category">${categories[p.cat]}</span><img src="${safe(p.image)}" alt="${safe(p.name)}" loading="lazy" width="350" height="230"></div>
   <div class="product-body"><h3>${safe(p.name)}</h3><p>${safe(p.desc)}</p><div class="product-bottom">
    <span class="product-price">${p.options.length > 1 ? 'Desde' : 'Precio'}<strong>${money(Math.min(...p.options.map(o => o[1])))}</strong></span>
    <button class="add-btn" data-add="${safe(p.id)}" ${p.available ? `aria-label="Elegir ${safe(p.name)}"` : 'disabled'}>${p.available ? 'Elegir +' : 'No disponible'}</button>
   </div></div>
  </article>`).join('');
 if (catalogReady && !shown.length) $('productGrid').innerHTML = '<div class="empty-result">No encontramos productos. Probá con otra búsqueda.</div>';
 const combo = products.find(p => p.id === 'combo-personal');
 $('featureCombo').disabled = !combo?.available;
 $('featurePrice').textContent = combo ? money(combo.options[0][1]) : '…';
}
$('filters').addEventListener('click',e=>{const b=e.target.closest('[data-filter]');if(!b)return;filter=b.dataset.filter;document.querySelectorAll('[data-filter]').forEach(x=>{x.classList.toggle('active',x===b);x.setAttribute('aria-pressed',String(x===b));});renderProducts();});$('search').addEventListener('input',renderProducts);$('productGrid').addEventListener('click',e=>{const b=e.target.closest('[data-add]');if(b)openProduct(b.dataset.add);});$('featureCombo').addEventListener('click',()=>openProduct('combo-personal'));
let current=null,qty=1,selected=0,toastTimer;
function showDialog(d){if(!d.open){d.showModal();document.body.style.overflow='hidden';}}
function closeDialog(d){if(d.open)d.close();}
for(const d of document.querySelectorAll('dialog')){d.addEventListener('close',()=>{document.body.style.overflow='';});d.addEventListener('click',e=>{if(e.target===d){const r=d.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)closeDialog(d);}});}
document.querySelectorAll('[data-close]').forEach(b=>b.addEventListener('click',()=>closeDialog($(b.dataset.close))));
function openProduct(id) {
 current = products.find(p => p.id === id && p.available);
 if (!current) return;
 qty = 1;
 selected = 0;
 $('detailImage').src = current.image;
 $('detailImage').alt = current.name;
 $('detailName').textContent = current.name;
 $('detailDescription').textContent = current.desc;
 $('sizeOptions').innerHTML = current.options.map(([label, price], i) => `<label class="option"><input type="radio" name="size" value="${i}" ${i === 0 ? 'checked' : ''}><span>${safe(label)}</span><strong>${money(price)}</strong></label>`).join('');
 $('extraCheese').checked = false;
 $('extraTopping').checked = false;
 $('toppingNote').value = '';
 updateDetail();
 showDialog($('productDialog'));
}
function extraFor(cat, option) {
 if (cat !== 'pizzas') return 0;
 if (option === 'Mediana') return 50;
 return option === 'Gigante' ? 100 : 0;
}
function extraCost() { return extraFor(current.cat, current.options[selected][0]); }
function updateDetail(){let extra=extraCost();$('extraOptions').hidden=!extra;if(!extra){$('extraCheese').checked=false;$('extraTopping').checked=false;} $('extraPrice').textContent=`+ ${money(extra)}`;$('toppingPrice').textContent=`+ ${money(extra)}`;$('toppingNote').hidden=!$('extraTopping').checked;$('qtyValue').textContent=qty;$('minusQty').disabled=qty<=1;$('plusQty').disabled=qty>=50;$('detailTotal').textContent=money((current.options[selected][1]+extra*(Number($('extraCheese').checked)+Number($('extraTopping').checked)))*qty);}
$('sizeOptions').addEventListener('change',e=>{if(e.target.name==='size'){selected=Number(e.target.value);updateDetail();}});$('extraCheese').addEventListener('change',updateDetail);$('extraTopping').addEventListener('change',updateDetail);$('minusQty').addEventListener('click',()=>{qty=Math.max(1,qty-1);updateDetail();});$('plusQty').addEventListener('click',()=>{qty=Math.min(50,qty+1);updateDetail();});
let cart = [];
try {
 const saved = JSON.parse((cartKey && localStorage.getItem(cartKey)) || '[]');
 if (Array.isArray(saved)) cart = saved.filter(x => x && typeof x.id === 'string' && typeof x.option === 'string'
  && Number.isInteger(x.qty) && x.qty >= 1 && x.qty <= 99 && Number.isFinite(x.unit)).slice(0, 60);
} catch {}
function saveCart() {
 try { if (cartKey) localStorage.setItem(cartKey, JSON.stringify(cart)); } catch {}
 renderCart();
}
function reconcileCart() {
 for (const item of cart) {
  const product = products.find(p => p.id === item.id);
  const option = product?.options.find(o => o[0] === item.option);
  const extra = product ? extraFor(product.cat, item.option) : 0;
  item.canOrder = Boolean(product?.available && option && (extra || !(item.cheese || item.topping)));
  if (!product) continue;
  item.name = product.name;
  item.image = product.image;
  if (option) item.unit = (Math.round(option[1] * 100) + extra * 100 * (Number(Boolean(item.cheese)) + Number(Boolean(item.topping)))) / 100;
 }
 saveCart();
}
async function loadCatalog(branch) {
 const request = ++catalogRequest;
 activeBranch = branch;
 catalogReady = false;
 $('catalogStatus').textContent = 'Cargando el menú de la sucursal…';
 $('catalogStatus').hidden = false;
 renderCart();
 try {
  const response = await fetch(`api/menu.php?branch=${encodeURIComponent(branch)}`, {cache:'no-store'});
  const data = await response.json();
  if (!response.ok || !Array.isArray(data.products)) throw new Error(data.error || 'No pudimos cargar el menú.');
  if (request !== catalogRequest) return;
  products = data.products;
  catalogReady = true;
  $('catalogStatus').hidden = true;
  renderProducts();
  reconcileCart();
 } catch {
  if (request !== catalogRequest) return;
  products = [];
  $('catalogStatus').textContent = tableOrder
   ? 'No pudimos cargar el menú. Recargá la página para volver a intentar.'
   : 'No pudimos cargar el menú. Podés cambiar de sucursal o recargar la página.';
  renderProducts();
  renderCart();
 }
}
function selectBranch(branch) {
 if (tableOrder || !branchCodes.includes(branch)) return;
 $('branch').value = branch;
 $('menuBranch').value = branch;
 products = [];
 catalogReady = false;
 renderProducts();
 loadCatalog(branch);
}
function notify(text){$('toast').textContent=text;$('toast').classList.add('show');clearTimeout(toastTimer);toastTimer=setTimeout(()=>$('toast').classList.remove('show'),2600);}
$('productForm').addEventListener('submit',e=>{e.preventDefault();if(!current)return;const [option,price]=current.options[selected],extra=extraCost(),cheese=$('extraCheese').checked,topping=$('extraTopping').checked,note=topping?$('toppingNote').value.trim():'';const unit=price+extra*(Number(cheese)+Number(topping));const key=JSON.stringify([current.id,option,cheese,topping,note]);const item=cart.find(x=>x.key===key);if(item)item.qty=Math.min(99,item.qty+qty);else if(cart.length<60)cart.push({key,id:current.id,name:current.name,image:current.image,option,cheese,topping,note,unit,qty,canOrder:true});else{notify('El carrito admite hasta 60 selecciones.');return;}saveCart();closeDialog($('productDialog'));notify(`${current.name} · agregado al pedido`);});
const subtotal=()=>cart.reduce((sum,x)=>sum+x.unit*x.qty,0);
const DELIVERY_ESTIMATE=35;
const currentFulfillment=()=>tableOrder ? 'dine_in' : document.querySelector("input[name='fulfillment']:checked")?.value || 'pickup';
const isDelivery=()=>currentFulfillment()==='delivery';
const shipping=()=>isDelivery()&&cart.length?DELIVERY_ESTIMATE:0;
function updateTotals(){
 const delivery=isDelivery();
 $('productsSubtotal').textContent=money(subtotal());
 $('deliveryLabel').textContent=delivery?'Envío estimado':'Envío (recogida)';
 $('deliveryCost').textContent=money(shipping());
 $('cartTotal').textContent=money(subtotal()+shipping());
 if (tableOrder) return;
 $('checkoutHint').textContent=delivery?'Tarifa de envío estimada: L 35. Puede variar según la dirección. Confirmá el total con la sucursal antes de pagar.':'Recogida en sucursal sin costo de envío. Confirmá el precio y disponibilidad con la sucursal antes de pagar.';
}
function updateFulfillment(){
 const delivery=isDelivery(),address=$('deliveryAddress');
 $('deliveryFields').hidden=!delivery;
 address.disabled=!delivery;
 address.required=delivery;
 address.setCustomValidity('');
 updateTotals();
}
document.querySelectorAll("input[name='fulfillment']").forEach(el=>el.addEventListener('change',updateFulfillment));
$('deliveryAddress').addEventListener('input',()=> $('deliveryAddress').setCustomValidity(''));
$('customerPhone').addEventListener('input',()=> $('customerPhone').setCustomValidity(''));

function details(x){return [x.option,x.cheese?'Orilla de queso extra':'',x.topping?`Topping extra${x.note?' ('+x.note+')':''}`:''].filter(Boolean).join(' · ');}
function renderCart() {
 $('cartCount').textContent = cart.reduce((sum, x) => sum + x.qty, 0);
 updateTotals();
 $('sendOrder').disabled = invalidTableLink || sending || !catalogReady || !cart.length || cart.some(x => !x.canOrder);
 $('cartItems').innerHTML = cart.length ? cart.map((x,i) => `
  <article class="cart-line"><img src="${safe(x.image || 'assets/brand-red.png')}" alt=""><div>
   <h3>${safe(x.name || x.id)}</h3><p>${safe(details(x))}</p>
   ${catalogReady && !x.canOrder ? `<p class="line-warning">No disponible en esta sucursal. ${tableOrder ? 'Quitalo para continuar.' : 'Quitalo o elegí otra sucursal.'}</p>` : ''}
   <div class="stepper"><button type="button" data-action="minus" data-index="${i}" aria-label="Reducir cantidad de ${safe(x.name || x.id)}">−</button><span>${x.qty}</span><button type="button" data-action="plus" data-index="${i}" aria-label="Aumentar cantidad de ${safe(x.name || x.id)}">+</button><button type="button" class="remove" data-action="remove" data-index="${i}">Quitar</button></div>
  </div><strong>${money(x.qty*x.unit)}</strong></article>`).join('') : '<p style="color:#bcb4ae;padding:24px 0">Todavía no agregaste productos. Explorá el menú y elegí tus favoritos.</p>';
}
$('cartItems').addEventListener('click',e=>{const b=e.target.closest('[data-action]');if(!b)return;const i=Number(b.dataset.index);if(!cart[i])return;if(b.dataset.action==='remove')cart.splice(i,1);else if(b.dataset.action==='minus'){if(--cart[i].qty<=0)cart.splice(i,1);}else cart[i].qty=Math.min(99,cart[i].qty+1);saveCart();});
$('openCart').addEventListener('click',()=>{finishIntro();renderCart();showDialog($('cartDialog'));});
$('menuBranch').addEventListener('change',event=>selectBranch(event.target.value));
$('branch').addEventListener('change',event=>selectBranch(event.target.value));
function checkoutStatus(text, error = false) {
 $('orderStatus').textContent = text;
 $('orderStatus').dataset.error = String(error);
 $('orderStatus').hidden = !text;
}

function remoteOrderFields() {
 const phone = $('customerPhone').value.trim();
 const address = $('deliveryAddress').value.trim();
 const digits = phone.replace(/[^0-9]/g, '');
 if (!/^\+?[0-9\s().-]+$/.test(phone) || digits.length < 8 || digits.length > 15) {
  $('customerPhone').setCustomValidity('Ingresá un número de teléfono válido (al menos 8 dígitos).');
  $('customerPhone').reportValidity();
  return null;
 }
 if (isDelivery() && !address) {
  $('deliveryAddress').setCustomValidity('Ingresá la dirección de entrega.');
  $('deliveryAddress').reportValidity();
  return null;
 }
 return {phone, address, notes: $('orderNotes').value.trim()};
}

function continueRemoteOrder(saved, order, number, lines, productsTotal, shippingTotal, popup) {
 const {customer, phone, address, notes} = order;
 const delivery = order.fulfillment === 'delivery';
 const message = [
  `¡Hola Papizza ${saved.branch.name}! Quisiera consultar este pedido:`,
  `Pedido #${number}`, customer ? `Nombre: ${customer}` : '',
  `Teléfono: ${phone}`, `Modalidad: ${delivery ? 'Envío a domicilio' : 'Recoger en la sucursal'}`,
  delivery ? `Dirección de entrega: ${address}` : '', ...lines,
  `Subtotal de productos: ${money(productsTotal)}`,
  delivery ? `Envío estimado: ${money(shippingTotal)} (puede variar según la dirección).` : 'Envío: L 0 (recogida en sucursal).',
  `Total estimado: ${money(productsTotal + shippingTotal)}`, notes ? `Notas: ${notes}` : '',
  delivery ? '¿Me confirman disponibilidad, costo de envío a esta dirección y precio final?' : '¿Me confirman disponibilidad, extras y precio de esta sucursal?',
 ].filter(Boolean).join('\n');
 const url = `https://wa.me/${saved.branch.whatsapp}?text=${encodeURIComponent(message)}`;
 $('continueWhatsApp').href = url;
 $('continueWhatsApp').hidden = false;
 checkoutStatus(`Pedido #${number} guardado. Enviá el mensaje en WhatsApp para continuar.`);
 if (popup && !popup.closed) popup.location.replace(url);
}

$('checkout').addEventListener('submit', async event => {
 event.preventDefault();
 const branch = tableOrder?.branch || $('branch').value;
 if (invalidTableLink || sending || !catalogReady || !cart.length || cart.some(item => !item.canOrder) || branch !== activeBranch) return;
 const fields = tableOrder ? {table_number: tableOrder.number} : remoteOrderFields();
 if (!fields) return;
 const currentCart = JSON.stringify(cart);
 const lines = tableOrder ? [] : cart.map(x => `${x.qty} × ${x.name} (${details(x)}) — ${money(x.qty*x.unit)}`);
 const productsTotal = subtotal(), shippingTotal = shipping();
 const data = {
  branch, customer: $('customer').value.trim(), fulfillment: currentFulfillment(), ...fields,
  items: cart.map(x => ({id:x.id, option:x.option, qty:x.qty, cheese:Boolean(x.cheese), topping:Boolean(x.topping), note:x.note || '', unit_cents:Math.round(x.unit*100)})),
 };
 const signature = JSON.stringify(data);
 if (signature !== pendingRequest?.signature) {
  pendingRequest = {signature, key:crypto.randomUUID()};
 }
 data.request_key = pendingRequest.key;
 sending = true;
 $('continueWhatsApp').hidden = true;
 checkoutStatus('Guardando tu pedido…');
 renderCart();
 const popup = tableOrder ? null : window.open('about:blank', '_blank');
 if (popup) {
  popup.opener = null;
  popup.document.title = 'Papizza · Guardando pedido';
  popup.document.body.textContent = 'Guardando tu pedido de Papizza…';
 }
 try {
  const response = await fetch('api/pedido.php', {
   method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(data),
  });
  const saved = await response.json();
  if (!response.ok) {
   if (response.status === 409) await loadCatalog(activeBranch);
   throw new Error(saved.error || 'No pudimos guardar el pedido.');
  }
  const number = saved.number ?? saved.id;
  pendingRequest = undefined;
  if (JSON.stringify(cart) === currentCart) {
   cart = [];
   saveCart();
  }
  if (tableOrder) {
   checkoutStatus(`Pedido #${number} recibido en ${saved.branch.name} · Mesa ${tableOrder.number}.`);
  } else {
   continueRemoteOrder(saved, data, number, lines, productsTotal, shippingTotal, popup);
  }
 } catch (error) {
  if (popup && !popup.closed) popup.close();
  checkoutStatus(error instanceof SyntaxError || error instanceof TypeError ? 'No pudimos conectar. Revisá la conexión e intentá de nuevo.' : error.message, true);
 } finally {
  sending = false;
  renderCart();
 }
});
if (tableOrder) {
 const tableLabel = `${branchNames[tableOrder.branch]} · Mesa ${tableOrder.number}`;
 $('menuTable').textContent = tableLabel;
 $('menuTable').hidden = false;
 $('menuBranchPicker').hidden = true;
 $('menuBranch').value = tableOrder.branch;
 $('checkoutBranch').hidden = true;
 $('branch').value = tableOrder.branch;
 $('branch').disabled = true;
 $('cartTable').hidden = false;
 $('tableLabel').textContent = tableLabel;
 $('remoteFields').hidden = true;
 $('customerPhone').disabled = true;
 $('productsSubtotalLine').hidden = true;
 $('deliveryLine').hidden = true;
 $('totalLabel').textContent = 'Total';
 $('checkoutHint').hidden = true;
 $('sendOrder').textContent = 'Enviar pedido';
} else if (invalidTableLink) {
 $('menuTable').textContent = tableLinkError;
 $('menuTable').hidden = false;
 checkoutStatus(tableLinkError, true);
}
updateFulfillment();
renderProducts();
renderCart();
loadCatalog(activeBranch);
const updateNav=()=>{$('nav').classList.toggle('scrolled',scrollY>40);};window.addEventListener('scroll',updateNav,{passive:true});updateNav();
