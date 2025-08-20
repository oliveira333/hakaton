<?php 
require_once __DIR__ . '/config.php'; 
$nome_digitado = isset($_GET['name']) ? htmlspecialchars($_GET['name']) : 'Usuário';
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <title>Carbono Zero Empresas – Painel Corporativo</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="icon" href="assets/favicon.svg">
  <link rel="stylesheet" href="assets/styles.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
</head>
<body>
  <div class="container">
    <div class="header">
      <div>
        <h1>Carbono Zero - EcoLogic Group</h1>
        <h2 style="color:#22c55e; margin-top:4px;">Olá, <?php echo $nome_digitado; ?>!</h2>
        <div class="sub">Monitoramento da intensidade de carbono a cada hora e cálculo de emissões corporativas por registros.</div>
      </div>
    </div>

    <div class="toolbar">
      <div class="card">
        <label>Zonas de eletricidade</label>
        <select id="zoneSelect" class="input">
          <option value="BR">BR — Brasil</option>
          <option value="US-NY-NYIS">US — New York</option>
        </select>
      </div>

      <div class="card">
        <label>Sites/Unidades</label>
        <select id="siteSelect" class="input"></select>
      </div>

      <div class="card">
        <label>Registrar Consumo (kWh)</label>
        <input id="kwhInput" class="input" type="number" step="0.001" placeholder="Ex.: 1250">
        <label style="margin-top:8px">Registrar data/hora</label>
        <input id="whenInput" class="input" type="datetime-local">
      </div>

      <div class="card" style="display:flex; gap:8px; align-items:end">
        <button class="btn" id="btnRefresh">Atualizar</button>
        <button class="btn" id="btnSave">Registrar Consumo</button>
      </div>
    </div>

    <div class="kpis">
      <div class="card kpi">
        <h3>CI Atual (gCO₂/kWh)</h3>
        <div class="val" id="kpiNow">--</div>
        <div class="small">Intensidade de carbono ao vivo na zona selecionada</div>
      </div>
      <div class="card kpi">
        <h3>Média 24h (gCO₂/kWh)</h3>
        <div class="val" id="kpiMean">--</div>
        <div class="small">Com base nas 24h observadas</div>
      </div>
      <div class="card kpi">
        <h3>Pico 24h</h3>
        <div class="val" id="kpiMax">--</div>
        <div class="small">Maior intensidade nas últimas 24h</div>
      </div>
      <div class="card kpi">
        <h3>Menor 24h</h3>
        <div class="val" id="kpiMin">--</div>
        <div class="small">Menor intensidade observada</div>
      </div>
    </div>

    <div class="grid">
      <div class="card">
        <canvas id="ciChart" height="100"></canvas>
      </div>
      <div class="card">
        <h3 style="margin-top:0">Classificação de Intensidade</h3>
        <table border="1" cellpadding="2" cellspacing="0" style="font-size: 12px; width: 100%; border-collapse: collapse;">
          <thead>
            <tr>
              <th>Intensidade (gCO₂/kWh)</th>
              <th>Classificação</th>
              <th>Comentário</th>
            </tr>
          </thead>
          <tbody>
            <tr><td>&lt; 100</td><td>Muito baixa</td><td>Energia quase limpa</td></tr>
            <tr><td>100 – 300</td><td>Baixa</td><td>Mistura renovável + gás</td></tr>
            <tr><td>300 – 500</td><td>Moderada</td><td>Predominância de gás/carvão</td></tr>
            <tr><td>&gt; 500</td><td>Alta</td><td>Forte uso de carvão/óleo</td></tr>
            <tr><td>&gt; 800</td><td>Muito alta</td><td>Quase só carvão/óleo pesado</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card" style="margin-top:12px">
      <h3 style="margin-top:0">Registros de Consumo & Emissões (kgCO₂e)</h3>
      <table class="table" id="logsTable">
        <thead>
          <tr>
            <th>Quando</th>
            <th>Site</th>
            <th>Zona</th>
            <th class="right">kWh</th>
            <th class="right">CI usado (g/kWh)</th>
            <th class="right">Emissões (kg)</th>
            <th>Obs</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
      <div class="small" style="margin-top:8px">
        Cálculo: <span class="badge">Emissões (kg) = kWh × (gCO₂/kWh) / 1000</span>
      </div>
    </div>

    <div class="footer">
      <div>EcoLogic - Hackathon 2025</div>
    </div>
  </div>

<script>
let chart, lastHistory = [], lastLive = null;
let sitesLoaded = false;


function fmt(n, d=0){ return Number(n).toLocaleString('pt-BR',{maximumFractionDigits:d,minimumFractionDigits:d}); }

async function loadSites(){
  const res = await fetch('api/consumption.php?type=sites');
  const sites = await res.json();
  const sel = document.getElementById('siteSelect');
  sel.innerHTML = '';
  sites.forEach(s => {
    const opt = document.createElement('option');
    opt.value = s.id;
    opt.textContent = `${s.name} — ${s.zone}`;
    sel.appendChild(opt);
  });
  sel.addEventListener('change', () => {
    const z = sel.options[sel.selectedIndex].textContent.split('—').pop().trim();
    document.getElementById('zoneSelect').value = z;
    refresh();
  });
}

async function fetchHistory(z){ const r=await fetch(`api/electricity.php?action=history&zone=${encodeURIComponent(z)}`); return r.json(); }
async function fetchLive(z){ const r=await fetch(`api/electricity.php?action=live&zone=${encodeURIComponent(z)}`); return r.json(); }
async function fetchMix(z){ const r=await fetch(`api/electricity.php?action=mix&zone=${encodeURIComponent(z)}`); return r.json(); }

function updateKPIs(s,l){ if(!s||!s.history||!s.history.length)return;
  const arr=s.history.map(p=>p.carbonIntensity); const mean=arr.reduce((a,b)=>a+b,0)/arr.length;
  document.getElementById('kpiMean').textContent=fmt(mean,0);
  document.getElementById('kpiMax').textContent=fmt(Math.max(...arr),0);
  document.getElementById('kpiMin').textContent=fmt(Math.min(...arr),0);
  document.getElementById('kpiNow').textContent=l?.carbonIntensity?fmt(l.carbonIntensity,0):'--'; }

function renderChart(s){ const ctx=document.getElementById('ciChart').getContext('2d');
  const labels=(s.history||[]).map(p=>new Date(p.datetime).toLocaleString('pt-BR',{hour:'2-digit',minute:'2-digit',day:'2-digit',month:'2-digit'}));
  const data=(s.history||[]).map(p=>p.carbonIntensity);
  if(chart)chart.destroy(); chart=new Chart(ctx,{type:'line',data:{labels,datasets:[{label:'Intensidade (gCO₂/kWh)',data,tension:.35}]}}); }

function renderMix(m){ const box=document.getElementById('mixBox'); if(!box)return; box.textContent=''; }

async function refresh(){ const z=document.getElementById('zoneSelect').value;
  const [h,l,m]=await Promise.all([fetchHistory(z),fetchLive(z),fetchMix(z)]);
  lastHistory=h; lastLive=l; updateKPIs(h,l); renderChart(h); await loadLogs(); }

async function loadLogs(){
  const siteId=document.getElementById('siteSelect').value||''; 
  const url=siteId?`api/consumption.php?site_id=${siteId}`:`api/consumption.php`;
  const res=await fetch(url); const rows=await res.json(); 
  const tb=document.querySelector('#logsTable tbody'); tb.innerHTML='';
  rows.forEach(r=>{
    const tr=document.createElement('tr');
    tr.innerHTML=`
      <td>${new Date(r.occurred_at).toLocaleString('pt-BR')}</td>
      <td>${r.site_name}</td>
      <td><span class="badge">${r.zone}</span></td>
      <td class="right">${fmt(r.kwh,3)}</td>
      <td class="right">${fmt(r.ci_g_per_kwh,0)}</td>
      <td class="right">${fmt(r.emissions_kg,3)}</td>
      <td>${r.note||''}</td>
      <td><button class="btn-del" data-id="${r.id}">🗑️</button></td>`;
    tb.appendChild(tr);
    tr.querySelector('.btn-del').addEventListener('click',()=>deleteLog(r.id));
  });
}

async function saveLog(){
  const siteId=document.getElementById('siteSelect').value; const kwh=parseFloat(document.getElementById('kwhInput').value||'0'); const when=document.getElementById('whenInput').value;
  if(!siteId||!kwh||!when){alert('Preencha todos os campos');return;}
  if(!lastLive||!lastLive.carbonIntensity){alert('Sem dado ao vivo, clique em Atualizar.');return;}
  const ci=Math.round(lastLive.carbonIntensity);
  const res=await fetch('api/consumption.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({site_id:parseInt(siteId),occurred_at:when.replace('T',' ')+':00',kwh,ci_g_per_kwh:ci,note:`Registro automático (CI zona ${document.getElementById('zoneSelect').value})`})});
  const out=await res.json(); if(out.ok){await loadLogs(); alert('Registro criado.');}
}

async function deleteLog(id){
  if(!confirm('Excluir este registro?'))return;
  const res=await fetch('api/consumption.php',{method:'DELETE',headers:{'Content-Type':'application/json'},body:JSON.stringify({id})});
  const out=await res.json(); if(out.ok){await loadLogs();} else {alert('Erro: '+(out.error||''));}
}

window.addEventListener('load',async()=>{
  document.getElementById('zoneSelect').addEventListener('change',refresh);
  document.getElementById('btnRefresh').addEventListener('click',refresh);
  document.getElementById('btnSave').addEventListener('click',saveLog);
  document.getElementById('siteSelect').addEventListener('change', () => {
  const sel = document.getElementById('siteSelect');
  const z = sel.options[sel.selectedIndex].textContent.split('—').pop().trim();
  if(z) document.getElementById('zoneSelect').value = z;
  refresh();
});

  let now = new Date();
  now.setHours(now.getHours() - 3); // subtrai 3 horas
  document.getElementById('whenInput').value = now.toISOString().slice(0,16);
  await loadSites(); await refresh();
});
</script>
</body>
</html>
