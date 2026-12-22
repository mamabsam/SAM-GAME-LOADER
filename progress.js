
"use strict";

window.SAMProgress=(()=>{

const percent=document.getElementById("percent");
const bar=document.getElementById("bar");

function set(value){

const n=Math.max(0,Math.min(100,Number(value)||0));

percent.textContent=
Math.round(n).toLocaleString("fa-IR")+"٪";

bar.style.width=n+"%";

}

function reset(){
set(0);
}

return {
set,
reset
};

})();
