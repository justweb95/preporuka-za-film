<dialog class="trailer-modal" id="trailer-modal">
  <div class="modal-content">
    <span class="close" id="closeModalBtn">
      <svg xmlns="http://www.w3.org/2000/svg" x="0px" y="0px" width="50px" height="50px" viewBox="0,0,256,256">
        <g fill="none" fill-rule="nonzero" stroke="none" stroke-width="none" stroke-linecap="none" stroke-linejoin="none" stroke-miterlimit="10" stroke-dasharray="" stroke-dashoffset="0" font-family="none" font-weight="none" font-size="none" text-anchor="none" style="mix-blend-mode: normal"><g transform="scale(5.33333,5.33333)"><path d="M44,17l-5,-5c-0.8,-0.8 -2,-0.8 -2.8,0l-8.2,8.2l-8.2,-8.2c-0.8,-0.8 -2,-0.8 -2.8,0l-5,5c-0.8,0.8 -0.8,2 0,2.8l8.2,8.2l-8.2,8.2c-0.8,0.8 -0.8,2 0,2.8l5,5c0.8,0.8 2,0.8 2.8,0l8.2,-8.2l8.2,8.2c0.8,0.8 2,0.8 2.8,0l5,-5c0.8,-0.8 0.8,-2 0,-2.8l-8.2,-8.2l8.2,-8.2c0.8,-0.8 0.8,-2 0,-2.8z" fill="#18bf7c" stroke="none" stroke-width="1" stroke-linecap="butt" stroke-linejoin="miter"></path><path d="M11.7,28.5l-3.7,3.7c-0.8,0.8 -0.8,2 0,2.8l5,5c0.8,0.8 2,0.8 2.8,0l8.2,-8.2l8.2,8.2c0.8,0.8 2,0.8 2.8,0l5,-5c0.8,-0.8 0.8,-2 0,-2.8l-8.2,-8.2l8.2,-8.2c0.8,-0.8 0.8,-2 0,-2.8l-2.6,-2.6" fill="none" stroke="#06131e" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"></path><path d="M33.1,7.1l-9.1,9.1l-8.2,-8.2c-0.8,-0.8 -2,-0.8 -2.8,0l-5,5c-0.8,0.8 -0.8,2 0,2.8l8.2,8.2" fill="none" stroke="#06131e" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"></path></g></g>
      </svg>
    </span>
    {{-- B2: iframe se ne učitava dok se popup ne otvori (data-src) - YouTube više ne opterećuje svaku stranicu filma. --}}
    <iframe @if(!empty($video_url)) data-src="https://www.youtube-nocookie.com/embed/{{ $video_url }}?autoplay=1" @endif id="youtube-player" title="Video" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
  </div>
</dialog>

