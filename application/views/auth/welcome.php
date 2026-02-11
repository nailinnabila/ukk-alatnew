<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Selamat Datang</title>
  <style>
    html,body{height:100%;margin:0;font-family:Arial,Helvetica,sans-serif}
    body{
      background: linear-gradient(180deg,#071633 0%, #0b2a57 40%, #071732 100%);
      color:#fff;overflow:hidden;position:relative;
      display:flex;align-items:center;justify-content:center;
    }
    canvas#particles{position:fixed;inset:0;z-index:0}
    .welcome-wrap{position:relative;z-index:2;text-align:center;padding:40px 20px}
    .logo{width:110px;height:110px;object-fit:contain;margin:0 auto 20px;display:block;filter:drop-shadow(0 8px 30px rgba(255,215,80,0.18));}
    h2{font-weight:600;margin:8px 0 6px;opacity:.95;font-size:20px}
    h1{margin:6px 0 18px;font-size:44px;line-height:1.05;font-weight:800;text-shadow:0 6px 30px rgba(7,20,55,.6)}
    p.lead{max-width:760px;margin:0 auto 30px;color:rgba(255,255,255,.85)}
    .btn{display:inline-block;padding:14px 34px;border-radius:40px;background:linear-gradient(90deg,#3ea3ff,#1f7bff);color:#fff;text-decoration:none;font-weight:600;box-shadow:0 10px 30px rgba(31,123,255,.18),0 0 30px rgba(255,215,80,.06);transition:transform .18s ease,box-shadow .18s ease}
    .btn:active{transform:translateY(1px)}
    .btn:hover{box-shadow:0 18px 40px rgba(31,123,255,.24),0 0 40px rgba(255,215,80,.12)}
    /* subtle golden glow behind center content */
    .glow{position:absolute;left:50%;top:42%;transform:translate(-50%,-50%);width:720px;height:420px;border-radius:20px;filter:blur(80px);background:radial-gradient(ellipse at center, rgba(255,200,80,.06) 0%, rgba(255,200,80,.02) 30%, transparent 60%);z-index:1}
    @media(max-width:720px){h1{font-size:30px} .logo{width:90px;height:90px}}
  </style>
</head>
<body>
  <canvas id="particles"></canvas>
  <div class="glow" aria-hidden="true"></div>
  <div class="welcome-wrap">
    <img class="logo" src="<?php echo base_url('assets/img/logosmk.png'); ?>" alt="Logo">
    <h2>Selamat Datang di</h2>
    <h1>Aplikasi Peminjaman Alat<br>SMKN 8 JEMBER</h1>
    <p class="lead">Aplikasi ini membantu pengelolaan alat praktik siswa agar lebih tertib, cepat, dan terdata dengan baik.</p>
    <a id="enterBtn" class="btn" href="<?php echo site_url('auth/login'); ?>">Masuk Aplikasi</a>
  </div>

  <script>
     // Golden particle background (centered, connected, mouse-interactive)
    (function(){
      const canvas = document.getElementById('particles');
      const ctx = canvas.getContext('2d');
      let W, H, particles = [], max = 120;
      const mouse = { x: 0, y: 0, active: false };
      let linkDist;

      function resize(){ W = canvas.width = window.innerWidth; H = canvas.height = window.innerHeight; linkDist = Math.min(160, Math.max(90, Math.round(Math.min(W, H) / 6))); }
      window.addEventListener('resize', resize); resize();

      function rand(min,max){return Math.random()*(max-min)+min}

      // spawn particles spread across the whole canvas (less center clustering)
      function create(){
        particles = [];
        for(let i=0;i<max;i++){
          const x = rand(0, W);
          const y = rand(0, H);
          particles.push({
            x: x,
            y: y,
            // keep a light original position so particles don't drift away forever
            ox: x + rand(-Math.min(W,H)*0.05, Math.min(W,H)*0.05),
            oy: y + rand(-Math.min(W,H)*0.05, Math.min(W,H)*0.05),
            r: rand(0.9,3.6),
            vx: rand(-0.35,0.35), vy: rand(-0.35,0.35),
            alpha: rand(0.5,1), life:rand(220,520), ttl:rand(0,200)
          });
        }
      }

      // mouse interaction
      canvas.addEventListener('mousemove', function(e){ const rect = canvas.getBoundingClientRect(); mouse.x = e.clientX - rect.left; mouse.y = e.clientY - rect.top; mouse.active = true; });
      canvas.addEventListener('mouseleave', function(){ mouse.active = false; });

      function draw(){
        ctx.clearRect(0,0,W,H);
        // background vignette
        const g = ctx.createLinearGradient(0,0,0,H);
        g.addColorStop(0,'rgba(5,12,30,0.06)');
        g.addColorStop(1,'rgba(2,6,18,0.28)');
        ctx.fillStyle = g; ctx.fillRect(0,0,W,H);

        const cx = W/2, cy = H/2;

        // update and draw particles
        for (let i = 0; i < particles.length; i++){
          const p = particles[i];

          // very gentle pull back toward nearby original position (prevents runaway)
          p.vx += ( (p.ox - p.x) * 0.00008 );
          p.vy += ( (p.oy - p.y) * 0.00008 );

          // slight wandering
          p.vx += rand(-0.02,0.02);
          p.vy += rand(-0.02,0.02);

          // mouse effect: attract if outside, gently repel if very close
          if (mouse.active){
            const dx = mouse.x - p.x, dy = mouse.y - p.y;
            const dist = Math.sqrt(dx*dx + dy*dy) || 1;
            const mr = Math.min(linkDist*1.2, Math.max(120, Math.min(W,H)/4));
            if (dist < mr){
              const pull = (1 - (dist / mr)) * 0.9; // 0..0.9
              // repel when extremely close
              if (dist < mr * 0.18){
                p.vx -= (dx/dist) * (0.8 + pull*1.2);
                p.vy -= (dy/dist) * (0.8 + pull*1.2);
              } else {
                p.vx += (dx/dist) * (pull * 0.6);
                p.vy += (dy/dist) * (pull * 0.6);
              }
            }
          }

          // integrate velocity
          p.x += p.vx; p.y += p.vy;
          // friction
          p.vx *= 0.985; p.vy *= 0.985;

          // wrap edges softly (bring back to center area)
          if (p.x < -80 || p.x > W+80 || p.y < -80 || p.y > H+80){
            const angle = Math.random()*Math.PI*2; const cr = Math.min(W,H)/8;
            p.x = cx + Math.cos(angle)*cr; p.y = cy + Math.sin(angle)*cr; p.vx = rand(-0.5,0.5); p.vy = rand(-0.5,0.5);
          }

          // bright golden particle gradient
          const grd = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r*10);
          grd.addColorStop(0, 'rgba(255,244,180,'+ (Math.min(1,p.alpha*1.0)) +')');
          grd.addColorStop(0.12, 'rgba(255,210,70,'+ (Math.min(1,p.alpha*0.95)) +')');
          grd.addColorStop(0.3, 'rgba(255,180,30,'+ (Math.min(1,p.alpha*0.6)) +')');
          grd.addColorStop(1, 'rgba(255,150,20,0)');
          ctx.beginPath(); ctx.fillStyle = grd; ctx.arc(p.x,p.y,p.r,0,Math.PI*2); ctx.fill();
        }

        // connecting golden lines
        ctx.save(); ctx.globalCompositeOperation = 'lighter'; ctx.lineWidth = 0.9;
        for (let i = 0; i < particles.length; i++){
          const a = particles[i];
          for (let j = i + 1; j < particles.length; j++){
            const b = particles[j];
            const dx = a.x - b.x, dy = a.y - b.y;
            const dist2 = dx*dx + dy*dy;
            if (dist2 <= linkDist*linkDist){
              const dist = Math.sqrt(dist2);
              const t = 1 - (dist / linkDist);
              const alpha = Math.min(1, (t * 0.9) * a.alpha * b.alpha);
              ctx.strokeStyle = 'rgba(255,200,60,'+ (alpha) +')';
              ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke();
            }
          }
        }
        ctx.restore();
      }

      create();
      (function anim(){ draw(); requestAnimationFrame(anim); })();
    })();
  </script>
</body>
</html>
