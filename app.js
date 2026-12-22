
(() => {
"use strict";

const $=id=>document.getElementById(id);

const API=(window.SAM_CONFIG&&window.SAM_CONFIG.apiBase)||"./api.php";

let activeTarget="";

function log(line){
const box=$("log");
box.textContent+=`\n${new Date().toLocaleTimeString("fa-IR")}  ${line}`;
box.scrollTop=box.scrollHeight;
}

function message(text){
$("message").textContent=text;
}

function safeUrl(raw){
try{
const u=new URL(raw);
return ["http:","https:"].includes(u.protocol)?u.href:null;
}catch{return null}
}

function formatBytes(n){
if(n<1024)return n+" بایت";
if(n<1048576)return (n/1024).toFixed(1)+" KB";
return (n/1048576).toFixed(2)+" MB";
}

async function request(action,body){
const r=await fetch(API+"?action="+encodeURIComponent(action),{
method:"POST",
headers:{"Content-Type":"application/json"},
body:JSON.stringify(body)
});

let data;

try{
data=await r.json();
}catch{
throw new Error("پاسخ سرور JSON معتبر نیست؛ آدرس API را بررسی کن.");
}

if(!r.ok||!data.ok)
throw new Error(data.error||("خطای سرور "+r.status));

return data;
}

async function loadSnapshots(){
try{
const data=await request("list",{});
$("snapshots").innerHTML="";

if(!data.items.length){
$("snapshots").textContent="هنوز نسخه‌ای ثبت نشده است.";
return;
}

for(const item of data.items){
const div=document.createElement("div");
div.className="snapshot";

const title=document.createElement("b");
title.textContent=item.title||item.id;

const br=document.createElement("br");

const a=document.createElement("a");
a.href=API+"?action=view&id="+encodeURIComponent(item.id);
a.target="_blank";
a.rel="noopener";
a.textContent="مشاهده snapshot";

div.append(title,br,a);
$("snapshots").append(div);
}

}catch(e){
$("snapshots").textContent="فهرست در دسترس نیست: "+e.message;
}
}

$("scanForm").addEventListener("submit",async e=>{
e.preventDefault();

const url=safeUrl($("target").value.trim());

if(!url){
message("آدرس معتبر HTTP یا HTTPS وارد کن.");
return;
}

activeTarget=url;
$("openOriginal").disabled=false;
$("openSnapshot").disabled=true;
$("log").textContent="شروع بررسی…";

SAMProgress.reset();
$("phase").textContent="بررسی";

message("درخواست به سرور ارسال شد. منابع ثابت هم‌دامنه بررسی می‌شوند.");
log("ارسال آدرس به سرور.");

try{

const started=await request("start",{url});

log("شناسه عملیات: "+started.id);

const id=started.id;
let done=false;

while(!done){

await new Promise(r=>setTimeout(r,900));

const s=await request("status",{id});

SAMProgress.set(s.percent||0);

$("phase").textContent=s.phase||"در حال کار";

$("count").textContent=(s.files||0).toLocaleString("fa-IR");

$("bytes").textContent=formatBytes(s.bytes||0);

if(s.last)log(s.last);

done=!!s.done;

if(s.error)throw new Error(s.error);
}

$("openSnapshot").dataset.id=id;
$("openSnapshot").disabled=false;

message("عملیات پایان یافت؛ کامل بودن snapshot به ساختار بازی وابسته است.");

log("عملیات تمام شد.");

await loadSnapshots();

}catch(err){

message("خطا: "+err.message);
log("خطا: "+err.message);
$("phase").textContent="ناموفق";

}

});

$("openOriginal").addEventListener("click",()=>{
if(activeTarget)
window.open(activeTarget,"_blank","noopener,noreferrer");
});

$("openSnapshot").addEventListener("click",()=>{
const id=$("openSnapshot").dataset.id;
if(id)
window.open(API+"?action=view&id="+encodeURIComponent(id),"_blank","noopener,noreferrer");
});

$("refresh").addEventListener("click",loadSnapshots);

$("net").textContent=navigator.onLine?"● آنلاین":"● آفلاین";

window.addEventListener("online",()=>$("net").textContent="● آنلاین");
window.addEventListener("offline",()=>$("net").textContent="● آفلاین");

loadSnapshots();

})();
