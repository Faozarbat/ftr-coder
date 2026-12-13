<style>
.cellbox{position:relative}
.cellbox .cell{width:100%}
.pickbtn{position:absolute;top:7px;right:7px;z-index:3;width:36px;height:36px;padding:0;border-radius:50%;border:2px solid #fff;background:rgba(0,0,0,.4);color:#fff;font:700 18px/1 system-ui,sans-serif;display:grid;place-items:center;cursor:pointer}
.pickbtn.on{background:var(--pine-2)}
.pickbar{position:fixed;left:0;right:0;bottom:0;z-index:40;display:flex;justify-content:center;align-items:center;gap:14px;padding:12px 16px calc(12px + env(safe-area-inset-bottom,0px));background:var(--pine);color:#fff;box-shadow:0 -4px 18px rgba(0,0,0,.25)}
.pickbar[hidden]{display:none}
.pickbar .btn{margin:0;background:var(--gold);color:var(--ink)}
body.hasbar{padding-bottom:76px}
.toast{position:fixed;left:50%;bottom:92px;transform:translateX(-50%);z-index:60;background:#17261f;color:#fff;padding:10px 16px;border-radius:999px;font-size:14px;max-width:90vw;text-align:center}
.toast[hidden]{display:none}
.btn.gold{background:var(--gold);color:var(--ink)}
.pbar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:12px 0}
.pbar form{margin:0}
.pbar .btn,.pbar form .btn{margin:0}
</style>
