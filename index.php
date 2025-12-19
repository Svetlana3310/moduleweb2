<?php
declare(strict_types=1);

header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("Referrer-Policy: no-referrer");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:;");
?>
<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Міні-книга контактів</title>

<style>
*{box-sizing:border-box}
html,body{margin:0;padding:0}
body{
  font-family:system-ui,Segoe UI,Arial;
  max-width:1000px;
  margin:0 auto;
  padding:32px 16px;
  min-height:100vh;
  background:linear-gradient(135deg,#eef2ff,#fdf2f8)
}
h1{text-align:center;margin:0 0 8px}
.subtitle{text-align:center;color:#555;margin:0 0 18px}

.hero{margin-bottom:22px}
.heroCard{
  background:#fff;
  border-radius:18px;
  box-shadow:0 10px 28px rgba(0,0,0,.08);
  overflow:hidden
}
.heroImg{
  display:block;
  width:100%;
  height:260px;
  object-fit:cover
}

.card{
  background:#fff;
  border-radius:18px;
  padding:22px;
  margin:20px 0;
  box-shadow:0 10px 28px rgba(0,0,0,.08)
}

label{
  display:block;
  margin:10px 0 6px;
  font-weight:700;
  font-size:14px
}

input{
  width:100%;
  padding:12px 14px;
  border-radius:12px;
  border:1px solid #ddd;
  font-size:15px
}

input:focus{
  outline:none;
  border-color:#6366f1;
  box-shadow:0 0 0 3px rgba(99,102,241,.15)
}

.row{
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:16px
}

.actions{
  margin-top:14px;
  display:flex;
  gap:12px;
  align-items:center;
  flex-wrap:wrap
}

button{
  padding:12px 20px;
  border-radius:14px;
  border:none;
  font-weight:700;
  cursor:pointer;
  color:#fff;
  background:linear-gradient(135deg,#6366f1,#8b5cf6)
}

button.secondary{
  background:#fff;
  color:#4f46e5;
  border:1px solid rgba(99,102,241,.35)
}

.hint{font-size:14px;color:#555}
.hint.ok{color:#117a36}
.hint.err{color:#b42318}

table{
  width:100%;
  border-collapse:collapse;
  margin-top:14px
}
th,td{
  padding:10px 12px;
  border-bottom:1px solid #eee;
  text-align:left;
  font-size:14px
}
thead th{background:#f7f7ff}

pre{
  background:#f6f7fb;
  padding:14px;
  border-radius:14px;
  overflow-x:auto;
  margin-top:10px
}

@media(max-width:720px){
  .row{grid-template-columns:1fr}
}
</style>
</head>
<body>

<h1>Міні-книга контактів</h1>
<div class="subtitle">Додавання контактів у базу даних та пошук з JSON-відповіддю</div>

<div class="hero">
  <div class="heroCard">
    <img
      class="heroImg"
      src="assets/foto1.jpg"
      alt="Контакти та телефонна книга"
      loading="lazy"
      decoding="async">
  </div>
</div>

<div class="card">
<h2>1. Додати контакт</h2>
<form id="addForm">
  <div class="row">
    <div>
      <label>Імʼя</label>
      <input name="name" required>
    </div>
    <div>
      <label>Телефон</label>
      <input name="phone" required>
    </div>
  </div>
  <div>
    <label>Місто</label>
    <input name="city" required>
  </div>
  <div class="actions">
    <button type="submit">Зберегти</button>
    <span id="addMsg" class="hint"></span>
  </div>
</form>
</div>

<div class="card">
<h2>2. Пошук / фільтрація (JSON)</h2>

<div class="row">
  <div>
    <label>Пошук (імʼя або телефон)</label>
    <input id="q">
  </div>
  <div>
    <label>Місто (фільтр)</label>
    <input id="city">
  </div>
</div>

<div class="actions">
  <button id="btnSearch">Шукати</button>
  <button id="btnAll" class="secondary">Показати всіх</button>
  <span id="searchMsg" class="hint"></span>
</div>

<h3>Результати</h3>
<table>
  <thead>
    <tr>
      <th>Імʼя</th>
      <th>Телефон</th>
      <th>Місто</th>
      <th>Дата</th>
    </tr>
  </thead>
  <tbody id="tbl"></tbody>
</table>

<h3>JSON-відповідь</h3>
<pre id="jsonBox">{}</pre>
</div>

<script>
const addForm=document.getElementById('addForm');
const addMsg=document.getElementById('addMsg');
const q=document.getElementById('q');
const city=document.getElementById('city');
const btnSearch=document.getElementById('btnSearch');
const btnAll=document.getElementById('btnAll');
const tbl=document.getElementById('tbl');
const jsonBox=document.getElementById('jsonBox');
const searchMsg=document.getElementById('searchMsg');

function esc(s){
  return String(s)
    .replaceAll('&','&amp;')
    .replaceAll('<','&lt;')
    .replaceAll('>','&gt;')
    .replaceAll('"','&quot;')
    .replaceAll("'","&#039;");
}

async function readJson(r){
  const t=await r.text();
  try{return JSON.parse(t)}catch{return {ok:false,error:t}}
}

addForm.addEventListener('submit',async e=>{
  e.preventDefault();
  addMsg.textContent='Збереження...';

  const r=await fetch('save_contact.php',{method:'POST',body:new FormData(addForm)});
  const d=await readJson(r);

  if(d.ok){
    addMsg.textContent='Збережено';
    addMsg.className='hint ok';
    addForm.reset();
  }else{
    addMsg.textContent=d.error;
    addMsg.className='hint err';
  }
});

async function run(mode){
  if(mode==='search' && !q.value && !city.value){
    searchMsg.textContent='Введіть дані для пошуку';
    searchMsg.className='hint err';
    return;
  }

  const p=new URLSearchParams({
    q:mode==='all'?'':q.value,
    city:mode==='all'?'':city.value
  });

  const r=await fetch('search.php?'+p.toString());
  const d=await readJson(r);

  tbl.innerHTML='';
  jsonBox.textContent=JSON.stringify(d,null,2);

  if(!d.ok){
    searchMsg.textContent='Помилка пошуку';
    searchMsg.className='hint err';
    return;
  }

  d.items.forEach(i=>{
    tbl.innerHTML+=`<tr>
      <td>${esc(i.name)}</td>
      <td>${esc(i.phone)}</td>
      <td>${esc(i.city)}</td>
      <td>${esc(i.created_at)}</td>
    </tr>`;
  });

  searchMsg.textContent=(mode==='all'?'Показано всіх: ':'Знайдено: ')+d.items.length;
  searchMsg.className='hint ok';
}

btnSearch.onclick=()=>run('search');
btnAll.onclick=()=>run('all');
</script>

</body>
</html>