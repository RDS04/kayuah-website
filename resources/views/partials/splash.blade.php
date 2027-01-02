<style>
#splash{position:fixed;inset:0;width:100vw;height:100dvh;background:#fff;z-index:9999;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:opacity .35s ease;overflow:hidden}
#splash.done{opacity:0;pointer-events:none}
#splash canvas{display:block;width:100%;height:100%}
#splash .skip{position:fixed;bottom:max(20px,env(safe-area-inset-bottom,20px));left:0;right:0;text-align:center;color:#6F6A63;font-family:"Segoe UI",system-ui,sans-serif;font-size:.84rem;font-weight:600;pointer-events:none}
</style>
<div id="splash" role="status" aria-label="Animasi loading KAYUAH">
    <canvas></canvas>
    <div class="skip">Ketuk untuk melewati</div>
</div>
<script src="{{ asset('js/splash.js') }}?v={{ @filemtime(public_path('js/splash.js')) ?: 2 }}"></script>
