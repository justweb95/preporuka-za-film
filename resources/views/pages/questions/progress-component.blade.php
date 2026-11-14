<div class="progress-bar container">
  <svg class="progress-bar-svg" width="720" height="24" viewBox="0 0 720 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    {{-- First Circle --}}
    <rect class="progress-circle step-1-circle" x="1" y="1" width="22" height="22" rx="11" stroke="#314C65" stroke-width="2"/> 
    <path class="progress-checkbox step-1-checkbox" d="M7 10.8L10.6304 14L16.5 8" stroke="white" stroke-width="2.4"/>
    <text class="progress-text step-1-text" x="11" y="16" text-anchor="middle" fill="white" font-size="14" font-family="Arial">1</text>
    
    {{-- First Undone Path --}}
    <path class="progress-path path-1" d="M24 12H139.2" stroke="#314C65" stroke-width="2"/>
    
    {{-- Second Circle --}}
    <rect class="progress-circle step-2-circle" x="140.2" y="1" width="22" height="22" rx="11" stroke="#314C65" stroke-width="2"/> 
    <path class="progress-checkbox step-2-checkbox" d="M147.7 10.8L150.8304 14L156.7 8" stroke="white" stroke-width="2.4"/>
    <text class="progress-text step-2-text" x="151.2" y="16" text-anchor="middle" fill="white" font-size="14" font-family="Arial">2</text>
    
    {{-- Path --}}
    <path class="progress-path path-2" d="M163.2 12H278.4" stroke="#314C65" stroke-width="2"/>
    
    {{-- Third Circle --}}
    <rect class="progress-circle step-3-circle" x="279.4" y="1" width="22" height="22" rx="11" stroke="#314C65" stroke-width="2"/>
    <path class="progress-checkbox step-3-checkbox" d="M286.9 10.8L290.0304 14L295.9 8" stroke="white" stroke-width="2.4"/>
    <text class="progress-text step-3-text" x="290.4" y="16" text-anchor="middle" fill="white" font-size="14" font-family="Arial">3</text>
    
    {{-- Path --}}
    <path class="progress-path path-3" d="M302.4 12H417.6" stroke="#314C65" stroke-width="2"/>
    
    {{-- Fourth Circle --}}
    <rect class="progress-circle step-4-circle" x="418.6" y="1" width="22" height="22" rx="11" stroke="#314C65" stroke-width="2"/>
    <path class="progress-checkbox step-4-checkbox" d="M426.1 10.8L429.2304 14L435.1 8" stroke="white" stroke-width="2.4"/>
    <text class="progress-text step-4-text" x="429.6" y="16" text-anchor="middle" fill="white" font-size="14" font-family="Arial">4</text>
    
    {{-- Path --}}
    <path class="progress-path path-4" d="M441.6 12H556.8" stroke="#314C65" stroke-width="2"/>
    
    {{-- Fifth Circle --}}
    <rect class="progress-circle step-5-circle" x="557.8" y="1" width="22" height="22" rx="11" stroke="#314C65" stroke-width="2"/>
    <path class="progress-checkbox step-5-checkbox" d="M565.3 10.8L568.4304 14L574.3 8" stroke="white" stroke-width="2.4"/>
    <text class="progress-text step-5-text" x="568.8" y="16" text-anchor="middle" fill="white" font-size="14" font-family="Arial">5</text>
    
    {{-- Path --}}
    <path class="progress-path path-5" d="M580.8 12H696" stroke="#314C65" stroke-width="2"/>

    {{-- Sixth Circle --}}      
    <rect class="progress-circle step-6-circle" x="697" y="1" width="22" height="22" rx="11" stroke="#314C65" stroke-width="2"/>
    <path class="progress-checkbox step-6-checkbox" d="M704.5 10.8L707.6304 14L713.5 8" stroke="white" stroke-width="2.4"/>
    <text class="progress-text step-6-text" x="707.6" y="16" text-anchor="middle" fill="white" font-size="14" font-family="Arial">6</text>

    <defs>
      <linearGradient id="gradient1" x1="24" y1="12" x2="139.2" y2="12" gradientUnits="userSpaceOnUse">
        <stop stop-color="#18BF7C"/>
        <stop offset="1" stop-color="#FF8B47"/>
      </linearGradient>
      <linearGradient id="gradient2" x1="163.2" y1="12" x2="278.4" y2="12" gradientUnits="userSpaceOnUse">
        <stop stop-color="#18BF7C"/>
        <stop offset="1" stop-color="#FF8B47"/>
      </linearGradient>
      <linearGradient id="gradient3" x1="302.4" y1="12" x2="417.6" y2="12" gradientUnits="userSpaceOnUse">
        <stop stop-color="#18BF7C"/>
        <stop offset="1" stop-color="#FF8B47"/>
      </linearGradient>
      <linearGradient id="gradient4" x1="441.6" y1="12" x2="556.8" y2="12" gradientUnits="userSpaceOnUse">
        <stop stop-color="#18BF7C"/>
        <stop offset="1" stop-color="#FF8B47"/>
      </linearGradient>
      <linearGradient id="gradient5" x1="580.8" y1="12" x2="696" y2="12" gradientUnits="userSpaceOnUse">
        <stop stop-color="#18BF7C"/>
        <stop offset="1" stop-color="#FF8B47"/>
      </linearGradient>
    </defs>
  </svg>
</div>
{{-- v4.3: tekstualni napredak (osvežava anketa.js) --}}
<p class="pz-progress-label container" id="pz-progress-label" aria-live="polite">Pitanje 1 od 6</p>
