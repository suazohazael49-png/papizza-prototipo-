'use strict';
const $=id=>document.getElementById(id);
const money=n=>`L ${Number(n).toLocaleString('es-HN',{maximumFractionDigits:2})}`;
const pizza=(id,name,desc,prices)=>({id,name,desc,cat:'pizzas',options:Object.entries(prices)});
const side=(id,name,desc,options)=>({id,name,desc,cat:'complementos',options:Object.entries(options)});
const combo=(id,name,desc,price)=>({id,name,desc,cat:'combos',options:[['Combo',price]]});
const products=[
 pizza('pepperoni','Pepperoni','Queso mozzarella y pepperoni.',{'Personal':89,'Mediana':149,'Gigante':299}),
 pizza('deluxe','Pizza Deluxe','Mozzarella, pepperoni, chorizo italiano, jamón, aceitunas negras, champiñones y cebolla.',{'Personal':119,'Mediana':289,'Gigante':389}),
 pizza('papizza','Papizza','Mozzarella, chorizo cervecero, tocino, champiñones y cebolla.',{'Mediana':299,'Gigante':359}),
 pizza('tres-carnes','Tres carnes','Mozzarella, pepperoni, jamón y chorizo italiano.',{'Personal':109,'Mediana':209,'Gigante':349}),
 pizza('hawaiana','Hawaiana','Mozzarella, piña y jamón.',{'Personal':99,'Mediana':189,'Gigante':349}),
 pizza('vegetariana','Vegetariana','Mozzarella, aceitunas negras, cebolla, chile, tomate y champiñones.',{'Mediana':219,'Gigante':359}),
 pizza('full-cheese','Full Cheese','Mozzarella y jamón, según la descripción del menú original.',{'Mediana':299,'Gigante':379}),
 pizza('mega','Mega Pizza','Mozzarella, pecorino y cheddar, según la descripción del menú original.',{'Mediana':299,'Gigante':399}),
 pizza('jalapena','Jalapeña','Jalapeño, jamón, chorizo italiano y pepperoni.',{'Mediana':249,'Gigante':349}),
 pizza('champinones','Champiñones','Mozzarella, pepperoni y champiñones.',{'Mediana':219,'Gigante':359}),
 pizza('mixta','Pizza mixta','Mitad pepperoni y mitad jamón.',{'Mediana':149,'Gigante':299}),
 side('alitas','Alitas','La orden de 6 unidades incluye papas wedge.',{'6 unidades':189,'12 unidades':279}),
 side('pechurricas','Pechurricas','Con papas wedge en la orden de 6 unidades y salsa ranch según el menú.',{'6 unidades':189,'12 unidades':279}),
 side('chicken','Chicken Fingers','Con papas wedge en la orden de 6 unidades y salsa ranch según el menú.',{'6 unidades':189,'12 unidades':279}),
 side('mozzarella','Mozzarella sticks','Palitos de queso acompañados de salsa ranch.',{'6 unidades':119}),
 side('wedge','Papas wedge','Papas en gajo sazonadas con especias.',{'1 orden':89}),
 side('pan','Pan de ajo','Pan de ajo crujiente.',{'3 unidades':59,'6 unidades':99}),
 side('ranch','Salsa ranch','Salsa ranch para acompañar.',{'1 porción':20}),
 combo('combo-personal','Combo personal','1 pizza de pepperoni, 3 panes de ajo y 1 refresco portátil.',159),
 combo('combo-especial-personal','Especial personal','1 pizza personal Deluxe, 3 panes de ajo y 1 refresco portátil.',185),
 combo('combo-clasico-mediano','Clásico mediano','1 pizza mediana de pepperoni o jamón, 3 panes de ajo y 2 refrescos portátiles.',249),
 combo('combo-especial-mediano','Especial mediano','1 mediana Deluxe, 6 alitas y 1 refresco de 2 litros.',509),
 combo('combo-familiar','Familiar clásico','1 pizza de pepperoni, 6 panes de ajo y 1 refresco de 2 litros.',429),
 combo('combo-especial-familiar','Especial familiar','1 gigante Deluxe, 12 pechurricas, 6 panes de ajo y 1 refresco de 2 litros.',739)
];
const categories = {
 pizzas: 'Pizzas',
 complementos: 'Complementos',
 combos: 'Combos',
 bebidas: 'Bebidas',
};
const drinks = [
 {id:'refresco-portatil', name:'Refresco portátil', desc:'Acompaña los combos personales y el clásico mediano.', cat:'bebidas', image:'combo-personal'},
 {id:'refresco-familiar', name:'Refresco de 2 litros', desc:'Acompaña los combos familiares y el especial mediano.', cat:'bebidas', image:'combo-especial-mediano'},
];
const menuItems = [...products, ...drinks];
const combos = products.filter(product => product.cat === 'combos');
const norm = text => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
let filter = 'all';

function productCard(product) {
 const {id, name, desc, cat, image, options} = product;
 const art = image
  ? `<div class="drink-packshot ${id}"><img src="assets/${image}.webp" alt="" loading="lazy"></div>`
  : `<img src="assets/${id}.webp" alt="" loading="lazy" width="350" height="230">`;
 const action = options ? `
  <span class="product-price">${options.length > 1 ? 'Desde' : 'Precio'}<strong>${money(Math.min(...options.map(option => option[1])))}</strong></span>
  <button type="button" class="add-btn" data-add="${id}" aria-label="Elegir ${name}">Elegir +</button>` : `
  <span class="product-price">Incluido en combos</span>
  <a class="add-btn" href="#combos">Ver combos</a>`;
 return `<article class="product-card">
  <div class="product-art product-art--${cat}">
   ${art}
  </div>
  <div class="product-body">
   <h4>${name}</h4><p>${desc}</p>
   <div class="product-bottom">${action}</div>
  </div>
 </article>`;
}

function renderProducts() {
 const query = norm($('search').value.trim());
 const shown = menuItems.filter(item => (filter === 'all' || item.cat === filter)
  && norm(`${item.name} ${item.desc} ${categories[item.cat]}`).includes(query));
 $('resultCount').textContent = `${shown.length} resultado${shown.length === 1 ? '' : 's'}`;
 const sections = Object.entries(categories).map(([category, title]) => {
  const items = shown.filter(item => item.cat === category);
  if (!items.length) return '';
  return `<section class="menu-category" aria-labelledby="menu-${category}">
   <h3 class="menu-category-title" id="menu-${category}">${title}</h3>
   <div class="product-grid">${items.map(item => productCard(item)).join('')}</div>
  </section>`;
 });
 $('productGrid').innerHTML = shown.length
  ? sections.join('')
  : '<p class="empty-result">No encontramos productos. Probá con otra búsqueda.</p>';
}

function chooseProduct(event) {
 const button = event.target.closest('[data-add]');
 if (button) openProduct(button.dataset.add);
}

$('filters').addEventListener('click', event => {
 const button = event.target.closest('[data-filter]');
 if (!button) return;
 filter = button.dataset.filter;
 $('filters').querySelectorAll('[data-filter]').forEach(item => {
  item.classList.toggle('active', item === button);
  item.setAttribute('aria-pressed', String(item === button));
 });
 renderProducts();
});
$('search').addEventListener('input', renderProducts);
$('productGrid').addEventListener('click', chooseProduct);
renderProducts();

const coverVideo = $('introVideo');
const videoControl = $('videoControl');
const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');

function showVideoState(playing) {
 videoControl.classList.toggle('is-playing', playing);
 $('videoLabel').textContent = playing ? 'Pausar video' : 'Reproducir video';
}

function playCoverVideo() {
 if (!coverVideo.getAttribute('src')) coverVideo.src = coverVideo.dataset.src;
 coverVideo.play().catch(() => showVideoState(false));
}

videoControl.hidden = false;
coverVideo.addEventListener('playing', () => {
 coverVideo.classList.add('has-frame');
 showVideoState(true);
});
coverVideo.addEventListener('pause', () => showVideoState(false));
coverVideo.addEventListener('error', () => {
 coverVideo.classList.remove('has-frame');
 coverVideo.removeAttribute('src');
 showVideoState(false);
});
videoControl.addEventListener('click', () => {
 if (coverVideo.paused) playCoverVideo();
 else coverVideo.pause();
});
reducedMotion.addEventListener('change', event => {
 if (event.matches) coverVideo.pause();
});
if (!reducedMotion.matches && !navigator.connection?.saveData) playCoverVideo();
const comboSection = $('combos');
const comboImage = $('comboImage');
const comboInfo = $('comboInfo');
const featureCombo = $('featureCombo');
const comboToggle = $('comboToggle');
let comboIndex = 0;
let autoRotate = !reducedMotion.matches;
let carouselVisible = false;
let rotationTimer;

function showCombo(index, announce = false) {
 comboIndex = (index + combos.length) % combos.length;
 const combo = combos[comboIndex];
 const price = money(combo.options[0][1]);
 $('comboName').textContent = combo.name;
 $('comboDescription').textContent = combo.desc;
 $('comboPrice').textContent = price;
 comboImage.src = `assets/${combo.id}.webp`;
 featureCombo.setAttribute('aria-label', `Ver ${combo.name}`);
 $('comboPosition').textContent = `${comboIndex + 1} / ${combos.length}`;
 if (announce) $('comboStatus').textContent = `${combo.name}, ${price}. Combo ${comboIndex + 1} de ${combos.length}.`;
 if (!reducedMotion.matches && comboInfo.animate) {
  const fade = [{opacity: .35, transform: 'translateY(5px)'}, {opacity: 1, transform: 'none'}];
  comboInfo.animate(fade, {duration: 230, easing: 'ease-out'});
  comboImage.animate(fade, {duration: 310, easing: 'ease-out'});
 }
 const nextImage = new Image();
 nextImage.src = `assets/${combos[(comboIndex + 1) % combos.length].id}.webp`;
}

function setCarouselPlayback(playing) {
 autoRotate = playing;
 comboToggle.textContent = playing ? 'Pausar carrusel' : 'Reproducir carrusel';
 resetRotation();
}

function resetRotation() {
 window.clearInterval(rotationTimer);
 if (!autoRotate || !carouselVisible) return;
 rotationTimer = window.setInterval(() => {
  const pointerOnCarousel = matchMedia('(hover: hover)').matches && comboSection.matches(':hover');
  const focusInCarousel = comboSection.contains(document.activeElement) && document.activeElement !== comboToggle;
  if (!document.hidden && !pointerOnCarousel && !focusInCarousel && !document.querySelector('dialog[open]')) {
   showCombo(comboIndex + 1);
  }
 }, 5400);
}

function stepCombo(step) {
 showCombo(comboIndex + step, true);
 resetRotation();
}

featureCombo.addEventListener('click', () => openProduct(combos[comboIndex].id));
$('previousCombo').addEventListener('click', () => stepCombo(-1));
$('nextCombo').addEventListener('click', () => stepCombo(1));
comboToggle.addEventListener('click', () => setCarouselPlayback(!autoRotate));
reducedMotion.addEventListener('change', event => {
 if (event.matches) setCarouselPlayback(false);
});
$('comboControls').hidden = false;
setCarouselPlayback(autoRotate);
const carouselObserver = new IntersectionObserver(([entry]) => {
 carouselVisible = entry.isIntersecting;
 resetRotation();
}, {threshold: .28});
carouselObserver.observe(comboSection);

let current=null,qty=1,selected=0,toastTimer;
function showDialog(d){if(!d.open){d.showModal();document.body.style.overflow='hidden';}}
function closeDialog(d){if(d.open)d.close();}
for(const d of document.querySelectorAll('dialog')){d.addEventListener('close',()=>{document.body.style.overflow='';});d.addEventListener('click',e=>{if(e.target===d){const r=d.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)closeDialog(d);}});}
document.querySelectorAll('[data-close]').forEach(b=>b.addEventListener('click',()=>closeDialog($(b.dataset.close))));
function openProduct(id){current=products.find(p=>p.id===id);if(!current)return;qty=1;selected=0;$('detailImage').src=`assets/${id}.webp`;$('detailImage').alt=current.name;$('detailName').textContent=current.name;$('detailDescription').textContent=current.desc;$('sizeOptions').innerHTML=current.options.map(([label,price],i)=>`<label class="option"><input type="radio" name="size" value="${i}" ${i===0?'checked':''}><span>${label}</span><strong>${money(price)}</strong></label>`).join('');$('extraCheese').checked=false;$('extraTopping').checked=false;$('toppingNote').value='';updateDetail();showDialog($('productDialog'));}
function extraCost(){return current.cat==='pizzas'?(current.options[selected][0]==='Mediana'?50:current.options[selected][0]==='Gigante'?100:0):0;}
function updateDetail(){let extra=extraCost();$('extraOptions').hidden=!extra;if(!extra){$('extraCheese').checked=false;$('extraTopping').checked=false;} $('extraPrice').textContent=`+ ${money(extra)}`;$('toppingPrice').textContent=`+ ${money(extra)}`;$('toppingNote').hidden=!$('extraTopping').checked;$('qtyValue').textContent=qty;$('minusQty').disabled=qty<=1;$('plusQty').disabled=qty>=50;$('detailTotal').textContent=money((current.options[selected][1]+extra*(Number($('extraCheese').checked)+Number($('extraTopping').checked)))*qty);}
$('sizeOptions').addEventListener('change',e=>{if(e.target.name==='size'){selected=Number(e.target.value);updateDetail();}});$('extraCheese').addEventListener('change',updateDetail);$('extraTopping').addEventListener('change',updateDetail);$('minusQty').addEventListener('click',()=>{qty=Math.max(1,qty-1);updateDetail();});$('plusQty').addEventListener('click',()=>{qty=Math.min(50,qty+1);updateDetail();});
let cart=[];try{const saved=JSON.parse(localStorage.getItem('papizza-cart-v1')||'[]');if(Array.isArray(saved))cart=saved.filter(x=>products.some(p=>p.id===x.id)&&Number.isInteger(x.qty)&&x.qty>0&&Number.isFinite(x.unit));}catch{}
function saveCart(){try{localStorage.setItem('papizza-cart-v1',JSON.stringify(cart));}catch{}renderCart();}
function notify(text){$('toast').textContent=text;$('toast').classList.add('show');clearTimeout(toastTimer);toastTimer=setTimeout(()=>$('toast').classList.remove('show'),2600);}
$('productForm').addEventListener('submit',e=>{e.preventDefault();if(!current)return;const [option,price]=current.options[selected],extra=extraCost(),cheese=$('extraCheese').checked,topping=$('extraTopping').checked,note=topping?$('toppingNote').value.trim():'';const unit=price+extra*(Number(cheese)+Number(topping));const key=JSON.stringify([current.id,option,cheese,topping,note]);const item=cart.find(x=>x.key===key);if(item)item.qty=Math.min(99,item.qty+qty);else cart.push({key,id:current.id,option,cheese,topping,note,unit,qty});saveCart();closeDialog($('productDialog'));notify(`${current.name} · agregado al pedido`);});
const subtotal=()=>cart.reduce((sum,x)=>sum+x.unit*x.qty,0);
const DELIVERY_ESTIMATE=35;
const currentFulfillment=()=>document.querySelector("input[name='fulfillment']:checked")?.value||'pickup';
const isDelivery=()=>currentFulfillment()==='delivery';
const shipping=()=>isDelivery()&&cart.length?DELIVERY_ESTIMATE:0;
function updateTotals(){
 const delivery=isDelivery();
 $('productsSubtotal').textContent=money(subtotal());
 $('deliveryLabel').textContent=delivery?'Envío estimado':'Envío (recogida)';
 $('deliveryCost').textContent=money(shipping());
 $('cartTotal').textContent=money(subtotal()+shipping());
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

const safe=t=>String(t).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function details(x){return [x.option,x.cheese?'Orilla de queso extra':'',x.topping?`Topping extra${x.note?' ('+x.note+')':''}`:''].filter(Boolean).join(' · ');}
function renderCart(){$('cartCount').textContent=cart.reduce((sum,x)=>sum+x.qty,0);updateTotals();$('sendOrder').disabled=!cart.length;$('cartItems').innerHTML=cart.length?cart.map((x,i)=>{const p=products.find(p=>p.id===x.id);return `<article class="cart-line"><img src="assets/${p.id}.webp" alt=""><div><h3>${p.name}</h3><p>${safe(details(x))}</p><div class="stepper"><button type="button" data-action="minus" data-index="${i}" aria-label="Reducir cantidad de ${p.name}">−</button><span>${x.qty}</span><button type="button" data-action="plus" data-index="${i}" aria-label="Aumentar cantidad de ${p.name}">+</button><button type="button" class="remove" data-action="remove" data-index="${i}">Quitar</button></div></div><strong>${money(x.qty*x.unit)}</strong></article>`;}).join(''):'<p class="cart-empty">Todavía no agregaste productos. Explorá el menú y elegí tus favoritos.</p>';}
$('cartItems').addEventListener('click',e=>{const b=e.target.closest('[data-action]');if(!b)return;const i=Number(b.dataset.index);if(!cart[i])return;if(b.dataset.action==='remove')cart.splice(i,1);else if(b.dataset.action==='minus'){if(--cart[i].qty<=0)cart.splice(i,1);}else cart[i].qty=Math.min(99,cart[i].qty+1);saveCart();});
$('openCart').addEventListener('click',()=>{renderCart();showDialog($('cartDialog'));});
$('checkout').addEventListener('submit',e=>{
 e.preventDefault();if(!cart.length)return;
 const branches={picota:['La Picota','50487688118'],centro:['Centro','50498844211']},branch=branches[$('branch').value];if(!branch)return;
 const customer=$('customer').value.trim(),notes=$('orderNotes').value.trim(),phone=$('customerPhone').value.trim(),address=$('deliveryAddress').value.trim(),delivery=isDelivery();
 const digits=phone.replace(/[^0-9]/g,'');
 if(!/^\+?[0-9\s().-]+$/.test(phone)||digits.length<8||digits.length>15){$('customerPhone').setCustomValidity('Ingresá un número de teléfono válido (al menos 8 dígitos).');$('customerPhone').reportValidity();return;}
 if(delivery&&!address){$('deliveryAddress').setCustomValidity('Ingresá la dirección de entrega.');$('deliveryAddress').reportValidity();return;}
 const message=[`¡Hola Papizza ${branch[0]}! Quisiera consultar este pedido:`,customer?`Nombre: ${customer}`:'',`Teléfono: ${phone}`,`Modalidad: ${delivery?'Envío a domicilio':'Recoger en la sucursal'}`,delivery?`Dirección de entrega: ${address}`:'',...cart.map(x=>`${x.qty} × ${products.find(p=>p.id===x.id).name} (${details(x)}) — ${money(x.unit*x.qty)}`),`Subtotal de productos: ${money(subtotal())}`,delivery?`Envío estimado: ${money(shipping())} (puede variar según la dirección).`:'Envío: L 0 (recogida en sucursal).',`Total estimado: ${money(subtotal()+shipping())}`,notes?`Notas: ${notes}`:'',delivery?'¿Me confirman disponibilidad, costo de envío a esta dirección y precio final?':'¿Me confirman disponibilidad, extras y precio de esta sucursal?'].filter(Boolean).join('\n');
 window.open(`https://wa.me/${branch[1]}?text=${encodeURIComponent(message)}`,'_blank','noopener,noreferrer');
});updateFulfillment();renderCart();
const updateNav=()=>{$('nav').classList.toggle('scrolled',scrollY>40);};window.addEventListener('scroll',updateNav,{passive:true});updateNav();
