<?php
// /app/views/layouts/footer_user.php
if (isset($_SESSION['result'])) {
?>
<script>
(function(){
  if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',showFlash);}else{showFlash();}
  function showFlash(){
    var type="<?= addslashes($_SESSION['result']['response'] ?? 'info') ?>";
    var title="<?= addslashes($_SESSION['result']['title'] ?? 'Notifikasi') ?>";
    var msg="<?= addslashes($_SESSION['result']['msg'] ?? '') ?>";
    if(!msg)return;
    var colors={success:'#22c55e',error:'#ef4444',warning:'#d6a72f',info:'#8b6209'};
    var icons={
      success:'<polyline points="20 6 9 17 4 12"/>',
      error:'<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
      warning:'<path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
      info:'<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>'
    };
    var c=colors[type]||colors.info;
    var ic=icons[type]||icons.info;
    var el=document.createElement('div');
    el.style.cssText='position:fixed;top:16px;left:50%;transform:translateX(-50%) translateY(-120px);z-index:99999;max-width:400px;width:calc(100% - 32px);transition:transform .4s cubic-bezier(.22,1,.36,1),opacity .4s;opacity:0;pointer-events:none;';
    el.innerHTML='<div style="background:rgba(255,255,255,0.9);border-radius:22px;box-shadow:0 18px 44px rgba(73,49,6,.16),0 2px 8px rgba(0,0,0,.04);overflow:hidden;border:1.5px solid '+c+'33;backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px);">'
      +'<div style="display:flex;align-items:flex-start;gap:12px;padding:14px 16px;">'
      +'<div style="width:36px;height:36px;border-radius:12px;background:'+c+'18;display:flex;align-items:center;justify-content:center;flex-shrink:0;">'
      +'<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="'+c+'" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">'+ic+'</svg></div>'
      +'<div style="flex:1;padding-top:2px;">'
      +'<div style="font-size:13px;font-weight:900;color:#161109;margin-bottom:2px;font-family:\'Inter\',sans-serif;">'+title+'</div>'
      +'<div style="font-size:12px;color:#817560;font-family:\'Inter\',sans-serif;line-height:1.45;font-weight:600;">'+msg+'</div>'
      +'</div></div>'
      +'<div style="height:3px;background:linear-gradient(90deg,'+c+','+c+'44);animation:fProg 4s linear forwards;"></div></div>';
    document.body.appendChild(el);
    requestAnimationFrame(function(){el.style.transform='translateX(-50%) translateY(0)';el.style.opacity='1';el.style.pointerEvents='auto';});
    setTimeout(function(){el.style.opacity='0';el.style.transform='translateX(-50%) translateY(-20px)';setTimeout(function(){el.remove();},400);},4200);
  }
})();
</script>
<style>@keyframes fProg{from{width:100%}to{width:0%}}</style>
<?php unset($_SESSION['result']); } ?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php if(!isset($bottom_nav_rendered)): $bottom_nav_rendered = true; ?>

<style>
.vnav {
  position: fixed;
  bottom: calc(10px + env(safe-area-inset-bottom, 0px));
  left: 50%;
  transform: translateX(-50%);
  width: calc(100% - 24px);
  max-width: 452px;
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 5px;
  padding: 6px;
  border: 1px solid rgba(255,255,255,0.78);
  border-radius: 28px;
  background: rgba(255,255,255,0.86);
  box-shadow: 0 22px 54px rgba(4,81,168,0.22);
  backdrop-filter: blur(24px);
  -webkit-backdrop-filter: blur(24px);
  z-index: 500;
}
.vnav-tab {
  position: relative;
  min-height: 58px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  padding: 5px 2px;
  border-radius: 22px;
  text-decoration: none;
  font-family: 'Inter', system-ui, sans-serif;
  transition: transform .22s, background .22s;
}
.vnav-tab:active { transform: scale(.96); }
.v-icon {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 14px;
  color: #0668d6;
  background: #eef7ff;
  transition: all .25s;
}
.v-icon svg{width:18px;height:18px}
.vnav-tab span {
  color: #6b7f9c;
  font-size: 9px;
  font-weight: 900;
  letter-spacing: 0;
  transition: color .25s;
}
.vnav-tab.active {
  color: #fff;
  background: linear-gradient(145deg,#26a8ff,#0b7dff 48%,#0451a8);
  box-shadow: 0 12px 24px rgba(11,125,255,.22);
}
.vnav-tab.active .v-icon {
  color: #0b7dff;
  background: #fff;
}
.vnav-tab.active span {
  color: #fff;
}
@media(max-width:370px){
  .vnav{width:calc(100% - 18px);padding:5px;border-radius:24px}
  .vnav-tab span{font-size:8px}
  .v-icon{width:30px;height:30px}
}
</style>

<nav class="vnav">
  <a href="<?= base_url('/') ?>" class="vnav-tab" data-page="home">
    <div class="v-icon"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 11l9-8 9 8"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 10v10h14V10"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 20v-6h6v6"/></svg></div>
    <span>Dompet</span>
  </a>
  <a href="<?= base_url('user/plans') ?>" class="vnav-tab" data-page="plans">
    <div class="v-icon"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/></svg></div>
    <span>Etalase</span>
  </a>
  <a href="<?= base_url('user/agent') ?>" class="vnav-tab" data-page="agent">
    <div class="v-icon"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l3 6 6 .8-4.4 4.2 1 6-5.6-3-5.6 3 1-6L3 9.8 9 9z"/></svg></div>
    <span>Mitra</span>
  </a>
  <a href="<?= base_url('user/product') ?>" class="vnav-tab" data-page="product">
    <div class="v-icon"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M7 16V8M12 16V5M17 16v-6"/></svg></div>
    <span>Porto</span>
  </a>
  <a href="<?= base_url('user/profile') ?>" class="vnav-tab" data-page="profile">
    <div class="v-icon"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 21a8 8 0 10-16 0"/><circle cx="12" cy="7" r="4"/></svg></div>
    <span>Saya</span>
  </a>
</nav>

<script>
(function(){
  var path = window.location.pathname;
  var tabs = document.querySelectorAll('.vnav-tab');
  tabs.forEach(function(t){ t.classList.remove('active'); });
  var hit = false;
  tabs.forEach(function(t){
    if(hit) return;
    var pg = t.dataset.page || '';
    if(pg === 'home'){
      if(path==='/'||path===''||path.endsWith('/index.php')||(!path.includes('/user/')&&!path.includes('/auth/'))){
        t.classList.add('active'); hit = true;
      }
    } else if(pg && path.includes(pg)){ t.classList.add('active'); hit = true; }
  });

  document.querySelectorAll('a[href*="logout"]').forEach(function(el){
    el.addEventListener('click',function(e){
      e.preventDefault(); var href=this.href;
      if(typeof Swal!=='undefined'){
        Swal.fire({
          title:'Keluar?',
          text:'Yakin ingin keluar dari akun?',
          icon:'question',
          showCancelButton:true,
          confirmButtonText:'Keluar',
          cancelButtonText:'Batal',
          reverseButtons:true,
          confirmButtonColor:'#ef4444',
          background:'#fffaf0',
          color:'#161109'
        }).then(function(r){if(r.isConfirmed)window.location.href=href;});
      } else { window.location.href=href; }
    });
  });
})();
</script>

<?php endif; ?>
