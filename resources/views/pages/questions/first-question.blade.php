<article class="question-holder container qa" id="first-question">
  {{-- v4.3: pitanje i odgovori iz pzfilm_anketa_q1() (isti izvor kao traka "Prvo pitanje") --}}
  @php $pz_q1 = pzfilm_anketa_q1(); @endphp
  <h2 class="questionnaire-header">1. {{ $pz_q1['text'] }}</h2>
  <form id="form-holder-0">
    @foreach($pz_q1['options'] as $pz_key => $pz_opt)
      <label for="{{ $pz_key }}">
        <input type="{{ $pz_q1['multi'] ? 'checkbox' : 'radio' }}" id="{{ $pz_key }}" name="{{ $pz_q1['name'] }}" value="{{ $pz_opt['value'] }}">{{ $pz_opt['label'] }}
      </label>
    @endforeach
  </form>
  <div class="form-control">
    <button onclick="backQuestion()" class="back-btn">
      <svg width="18" height="14" viewBox="0 0 18 14" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M17.5 7L2.5 7M2.5 7L8 12.5M2.5 7L8 1.5" stroke="white" stroke-width="2.4"/>
      </svg>  
    Nazad</button>
    <button class="next-btn" onclick="nextQuestion()">
    Dalje
      <svg width="18" height="14" viewBox="0 0 18 14" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0.5 7L15.5 7M15.5 7L10 1.5M15.5 7L10 12.5" stroke="white" stroke-width="2.4"/>
      </svg>  
    </button>      
  </div>
</article>