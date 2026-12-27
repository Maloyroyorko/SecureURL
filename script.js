"use strict";
(function(){
 const theme=document.getElementById("theme");
 try{const preference=localStorage.getItem("secureurl-theme");if(preference==="dark")document.documentElement.dataset.theme="dark";}catch(_){}
 if(theme)theme.addEventListener("click",()=>{const next=document.documentElement.dataset.theme==="dark"?"light":"dark";document.documentElement.dataset.theme=next;try{localStorage.setItem("secureurl-theme",next);}catch(_){}});
 document.querySelectorAll(".refresh-captcha").forEach(btn=>btn.addEventListener("click",()=>{const image=btn.previousElementSibling;if(image instanceof HTMLImageElement){const src=new URL(image.src,location.href);src.searchParams.set("refresh",String(Date.now()));image.src=src.href;}}));
 const field=document.getElementById("short-url"),copy=document.getElementById("copy"),status=document.getElementById("copy-status"),canvas=document.getElementById("qr"),download=document.getElementById("qr-download");
 if(field&&copy&&status)copy.addEventListener("click",async()=>{try{await navigator.clipboard.writeText(field.value);status.textContent="Copied.";}catch(_){field.focus();field.select();status.textContent="Select and copy the URL manually.";}});
 if(field&&canvas&&download){try{
  const qr=new SecureQR(-1,SecureQRLevel.M);qr.addData(field.value);qr.make();
  const n=qr.getModuleCount(),scale=Math.max(3,Math.floor(320/(n+8))),size=(n+8)*scale;
  canvas.width=canvas.height=size;const ctx=canvas.getContext("2d");ctx.fillStyle="#fff";ctx.fillRect(0,0,size,size);ctx.fillStyle="#000";
  for(let r=0;r<n;r++)for(let c=0;c<n;c++)if(qr.isDark(r,c))ctx.fillRect((c+4)*scale,(r+4)*scale,scale,scale);
  download.addEventListener("click",()=>canvas.toBlob(blob=>{if(!blob)return;const a=document.createElement("a");const url=URL.createObjectURL(blob);a.href=url;a.download="secureurl-qr.png";a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);},"image/png"));
 }catch(_){canvas.hidden=true;download.hidden=true;if(status)status.textContent="QR code unavailable; copy the short URL instead.";}}
})();
